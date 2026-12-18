<?php

namespace App\Http\Controllers;

use App\Models\FinancialTransaction;
use App\Models\HarvestSale;
use App\Models\TransactionCategory;
use App\Models\User;
use App\Models\Worker;
use App\Models\WorkerSharePayment;
use App\Models\WorkerShareSlip;
use App\Support\AttachmentStorage;
use App\WorkerShareAccounting;
use App\WorkerShareExporter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class WorkerShareSlipController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('menu-access', ['worker_shares', 'read']);
        [$slips, $filters] = $this->report($request);
        $page = max(1, $request->integer('page', 1));
        $workers = Worker::whereIn('id', WorkerShareSlip::visibleTo($request->user())->select('worker_id'))->orderBy('name')->get();
        $legacy = HarvestSale::visibleTo($request->user())->where('calculation_version', 'legacy_monthly')
            ->whereDate('sale_date', '>=', $filters['from'])->whereDate('sale_date', '<=', $filters['to'])
            ->when($filters['worker_id'] ?? null, fn ($query, $id) => $query->whereHas('harvest', fn ($query) => $query->where('worker_id', $id)));

        return view('admin.worker-share-report', [
            'slips' => new LengthAwarePaginator($slips->forPage($page, 20)->values(), $slips->count(), 20, $page, ['path' => $request->url(), 'query' => $request->query()]),
            'allSlips' => $slips, 'workers' => $workers, 'filters' => $filters, 'legacyCount' => $legacy->count(),
        ]);
    }

    public function show(Request $request, int $slip): View
    {
        Gate::authorize('menu-access', ['worker_shares', 'read']);

        return view('admin.worker-share-show', ['slip' => $this->query($request->user())->findOrFail($slip)]);
    }

    public function print(Request $request, int $slip): View
    {
        Gate::authorize('menu-access', ['worker_shares', 'read']);

        return view('admin.worker-share-print', ['slip' => $this->query($request->user())->findOrFail($slip), 'pdf' => false]);
    }

    public function pdf(Request $request, int $slip, WorkerShareExporter $exporter): StreamedResponse
    {
        Gate::authorize('menu-access', ['worker_shares', 'read']);

        return $exporter->slipPdf($this->query($request->user())->findOrFail($slip));
    }

    public function export(Request $request, string $format, WorkerShareExporter $exporter): StreamedResponse
    {
        Gate::authorize('menu-access', ['worker_shares', 'read']);
        [$slips, $filters] = $this->report($request);

        return $format === 'xlsx' ? $exporter->excel($slips) : $exporter->reportPdf($slips, $filters);
    }

    public function attachment(Request $request, int $slip): StreamedResponse
    {
        Gate::authorize('menu-access', ['worker_shares', 'read']);
        $sale = $this->query($request->user())->findOrFail($slip)->sale;
        abort_unless($sale->attachment_path, 404);
        $disk = AttachmentStorage::readableDisk($sale->attachment_path);
        abort_unless($disk->exists($sale->attachment_path), 404);
        $mimeType = $disk->mimeType($sale->attachment_path) ?: $sale->attachment_mime;

        return $disk->response($sale->attachment_path, basename($sale->attachment_path), [
            'Content-Type' => $mimeType,
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ], 'inline');
    }

    public function preview(Request $request, int $sale, WorkerShareAccounting $accounting): JsonResponse
    {
        Gate::authorize('menu-access', ['worker_shares', 'create']);
        $item = HarvestSale::visibleTo($request->user())->with('harvest')->findOrFail($sale);
        if ($item->calculation_version !== WorkerShareAccounting::VERSION) {
            throw ValidationException::withMessages(['sale' => 'Penjualan lama tetap memakai rekap bulanan.']);
        }
        $accounting->assertChronology($item->harvest->worker_id, $item->sale_date->toDateString());

        return response()->json($accounting->preview($item->harvest->worker_id, $item->sale_date->toDateString(), $item->quantity_kg, $item->unit_price, $item->shippingRate()));
    }

    public function issue(Request $request, int $sale, WorkerShareAccounting $accounting): RedirectResponse
    {
        Gate::authorize('menu-access', ['worker_shares', 'create']);
        $data = $request->validate(['request_token' => 'required|uuid', 'preview_token' => 'required|string|size:64']);
        $item = HarvestSale::visibleTo($request->user())->with('harvest')->findOrFail($sale);
        $slip = $accounting->issue($item, $request->user(), $data['request_token'], $data['preview_token']);

        return to_route('worker-shares.show', $slip->id)->with('success', 'Slip revisi diterbitkan.');
    }

    public function pay(Request $request, int $slip): RedirectResponse
    {
        Gate::authorize('menu-access', ['worker_shares', 'update']);
        $data = $request->validate([
            'paid_on' => 'required|date_format:Y-m-d|before_or_equal:today', 'amount' => 'required|integer|min:1|max:999999999999',
            'method' => 'required|in:cash,transfer', 'reference' => 'nullable|string|max:255', 'request_token' => 'required|uuid',
        ]);
        DB::transaction(function () use ($request, $slip, $data): void {
            $item = WorkerShareSlip::visibleTo($request->user())->lockForUpdate()->findOrFail($slip);
            $duplicate = WorkerSharePayment::where('request_token', $data['request_token'])->first();
            if ($duplicate) {
                abort_unless($duplicate->worker_share_slip_id === $item->id && $duplicate->created_by === $request->user()->id, 409);

                return;
            }
            if ($item->cancelled_at || $data['paid_on'] < $item->sale_date->toDateString() || $data['amount'] > $item->balance()) {
                throw ValidationException::withMessages(['amount' => 'Pencairan tidak boleh mendahului tanggal jual, melebihi sisa hak pekerja, atau untuk slip dibatalkan.']);
            }
            $payment = WorkerSharePayment::create($data + ['worker_share_slip_id' => $item->id, 'created_by' => $request->user()->id]);
            $category = TransactionCategory::query()->where('name', TransactionCategory::WORKER_SHARE_PAYOUT)->lockForUpdate()->first();
            if (! $category) {
                $category = TransactionCategory::create(['name' => TransactionCategory::WORKER_SHARE_PAYOUT, 'type' => 'expense', 'active' => true]);
            }
            FinancialTransaction::create([
                'transaction_category_id' => $category->id,
                'transaction_date' => $payment->paid_on->toDateString(),
                'amount' => $payment->amount,
                'description' => 'Pencairan bagi hasil '.$item->number.' - '.$item->worker_name,
                'created_by' => $request->user()->id,
                'worker_share_payment_id' => $payment->id,
            ]);
        }, 3);

        return back()->with('success', 'Pencairan pekerja berhasil dicatat.');
    }

    public function cancelPayment(Request $request, int $payment): RedirectResponse
    {
        Gate::authorize('menu-access', ['worker_shares', 'update']);
        $data = $request->validate(['reason' => 'required|string|max:500']);
        DB::transaction(function () use ($request, $payment, $data): void {
            $item = WorkerSharePayment::findOrFail($payment);
            WorkerShareSlip::visibleTo($request->user())->lockForUpdate()->findOrFail($item->worker_share_slip_id);
            $item = WorkerSharePayment::lockForUpdate()->findOrFail($payment);
            if (! $item->cancelled_at) {
                FinancialTransaction::where('worker_share_payment_id', $item->id)->delete();
                $item->update(['cancelled_at' => now(), 'cancelled_by' => $request->user()->id, 'cancellation_reason' => $data['reason']]);
            }
        }, 3);

        return back()->with('success', 'Pencairan dibatalkan. Sisa hak pekerja dipulihkan.');
    }

    public function cancel(Request $request, int $slip, WorkerShareAccounting $accounting): RedirectResponse
    {
        Gate::authorize('menu-access', ['worker_shares', 'update']);
        $data = $request->validate(['reason' => 'required|string|max:500']);
        $item = WorkerShareSlip::visibleTo($request->user())->findOrFail($slip);
        $accounting->cancel($item, $request->user(), $data['reason']);

        return back()->with('success', 'Slip dibatalkan dan potongan utang dipulihkan.');
    }

    private function query(User $user): Builder
    {
        return WorkerShareSlip::visibleTo($user)->with(['sale', 'payments']);
    }

    /** @return array{0: Collection<int, WorkerShareSlip>, 1: array<string, mixed>} */
    private function report(Request $request): array
    {
        $filters = $request->validate([
            'from' => 'nullable|date_format:Y-m-d', 'to' => 'nullable|date_format:Y-m-d|after_or_equal:from',
            'worker_id' => 'nullable|integer|exists:workers,id', 'status' => 'nullable|in:all,unpaid,partial,paid,cancelled', 'page' => 'nullable|integer|min:1',
        ]);
        $filters['from'] = $filters['from'] ?? today()->startOfMonth()->toDateString();
        $filters['to'] = $filters['to'] ?? today()->toDateString();
        $filters['status'] = $filters['status'] ?? 'all';
        if ($filters['to'] < $filters['from']) {
            throw ValidationException::withMessages(['to' => 'Tanggal akhir harus pada atau setelah tanggal awal.']);
        }
        $query = WorkerShareSlip::visibleTo($request->user())->withSum(['payments as active_paid' => fn ($query) => $query->whereNull('cancelled_at')], 'amount')
            ->whereDate('sale_date', '>=', $filters['from'])->whereDate('sale_date', '<=', $filters['to'])
            ->when($filters['worker_id'] ?? null, fn ($query, $id) => $query->where('worker_id', $id));
        if ($filters['status'] === 'cancelled') {
            $query->whereNotNull('cancelled_at');
        } else {
            $query->whereNull('cancelled_at');
        }
        if ($query->count() > 5000) {
            throw ValidationException::withMessages(['from' => 'Batasi rentang tanggal atau pekerja hingga maksimal 5.000 slip.']);
        }
        $slips = $query->orderByDesc('sale_date')->orderByDesc('id')->get()->filter(fn (WorkerShareSlip $slip) => match ($filters['status']) {
            'unpaid' => $slip->status() === 'Belum Dibayar', 'partial' => $slip->status() === 'Dibayar Sebagian', 'paid' => $slip->status() === 'Lunas', default => true,
        })->values();

        return [$slips, $filters];
    }
}
