<?php

namespace App\Http\Controllers;

use App\Models\HarvestSale;
use App\Models\Worker;
use App\SalesRecapExporter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SalesRecapController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('menu-access', ['harvest_sales', 'read']);
        [$query, $filters] = $this->query($request);
        $totals = (clone $query)->reorder()->toBase()->select([])->selectRaw('COALESCE(SUM(quantity_kg), 0) as quantity')
            ->selectRaw('COALESCE(SUM(total_amount), 0) as gross')
            ->selectRaw('COALESCE(SUM(ROUND(quantity_kg * COALESCE(shipping_rate, ?))), 0) as shipping', [HarvestSale::SHIPPING_RATE])->first();
        $totals = ['quantity' => (float) $totals->quantity, 'gross' => (int) $totals->gross, 'shipping' => (int) $totals->shipping];

        return view('admin.sales-recap', [
            'sales' => $query->paginate(25)->withQueryString(),
            'filters' => $filters,
            'totals' => $totals,
            'workers' => Worker::whereIn('id', HarvestSale::visibleTo($request->user())
                ->join('harvests', 'harvest_sales.harvest_id', '=', 'harvests.id')
                ->select('harvests.worker_id')->distinct())->orderBy('name')->get(),
        ]);
    }

    public function export(Request $request, string $format, SalesRecapExporter $exporter): StreamedResponse
    {
        Gate::authorize('menu-access', ['harvest_sales', 'read']);
        [$query, $filters] = $this->query($request);
        if ((clone $query)->count() > 5000) {
            throw ValidationException::withMessages(['period' => 'Batasi hasil ekspor hingga maksimal 5.000 penjualan dengan mengisi periode atau pekerja.']);
        }
        $sales = $query->get();

        return $format === 'xlsx' ? $exporter->excel($sales) : $exporter->pdf($sales, $filters);
    }

    /** @return array{0: Builder<HarvestSale>, 1: array{from: ?string, to: ?string, worker_id: ?int, search: string}} */
    private function query(Request $request): array
    {
        $filters = $request->validate([
            'from' => 'nullable|date_format:Y-m-d',
            'to' => 'nullable|date_format:Y-m-d|after_or_equal:from',
            'worker_id' => 'nullable|integer|exists:workers,id',
            'search' => 'nullable|string|max:100',
        ]);
        if (! empty($filters['from']) && ! empty($filters['to']) && $filters['to'] < $filters['from']) {
            throw ValidationException::withMessages(['to' => 'Tanggal akhir harus pada atau setelah tanggal awal.']);
        }

        $filters = array_merge(['from' => null, 'to' => null, 'worker_id' => null, 'search' => ''], $filters);
        $query = HarvestSale::visibleTo($request->user())
            ->with([
                'harvest.worker', 'harvest.plot.estate', 'activeSlip', 'shippingExpense', 'shippingLogs' => fn ($logs) => $logs->orderByDesc('id'),
            ])
            ->withSum('payments', 'amount')
            ->when($filters['from'], fn (Builder $builder, string $date) => $builder->whereDate('sale_date', '>=', $date))
            ->when($filters['to'], fn (Builder $builder, string $date) => $builder->whereDate('sale_date', '<=', $date))
            ->when($filters['worker_id'], fn (Builder $builder, int $workerId) => $builder->whereHas('harvest', fn (Builder $harvests) => $harvests->where('worker_id', $workerId)))
            ->when($filters['search'] !== '', function (Builder $builder) use ($filters): void {
                $term = '%'.$filters['search'].'%';
                $builder->where(fn (Builder $search) => $search
                    ->where('buyer_name', 'like', $term)
                    ->orWhere('invoice_number', 'like', $term)
                    ->orWhereHas('harvest.worker', fn (Builder $workers) => $workers->where('name', 'like', $term)));
            })
            ->orderByDesc('created_at')->orderByDesc('id');

        return [$query, $filters];
    }
}
