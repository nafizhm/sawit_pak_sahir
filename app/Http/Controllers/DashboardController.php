<?php

namespace App\Http\Controllers;

use App\Models\Estate;
use App\Models\FinancialTransaction;
use App\Models\Harvest;
use App\Models\HarvestSale;
use App\Models\Plot;
use App\Models\Worker;
use App\Models\WorkerSharePayout;
use App\Models\WorkerShareSlip;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function home(Request $request): RedirectResponse|View
    {
        if ($request->user()->hasMenuAccess('plantation_analytics')) {
            return to_route('plantation-analytics.index');
        }

        if ($request->user()->hasMenuAccess('dashboard')) {
            return to_route('dashboard');
        }
        if ($request->user()->hasMenuAccess('harvests')) {
            return to_route('harvests.index');
        }
        if ($request->user()->hasMenuAccess('harvest_sales')) {
            return to_route('harvest-sales.index');
        }
        if ($request->user()->hasMenuAccess('operating_expenses')) {
            return to_route('operating-expenses.index');
        }
        if ($request->user()->hasMenuAccess('integrated_harvests', 'create')) {
            return to_route('integrated-harvests.create');
        }
        foreach (['plantation_analytics' => 'plantation-analytics.index', 'plantation_reminders' => 'plantation-reminders.index', 'finance_transactions' => 'finance.transactions.index', 'finance_categories' => 'finance.categories.index', 'buyer_prices' => 'buyer-prices.index', 'farm_stock' => 'farm-stock.index', 'worker_debts' => 'worker-debts.index', 'worker_shares' => 'worker-shares.index'] as $menu => $route) {
            if ($request->user()->hasMenuAccess($menu)) {
                return to_route($route);
            }
        }
        foreach (array_keys(MasterController::LABELS) as $master) {
            if ($request->user()->hasMenuAccess('master_'.$master)) {
                return to_route('master.index', $master);
            }
        }
        foreach (['settings_users' => 'settings.users.index', 'settings_access' => 'settings.access.index'] as $menu => $route) {
            if ($request->user()->hasMenuAccess($menu)) {
                return to_route($route);
            }
        }

        return view('admin.no-access');
    }

    public function __invoke(Request $request): View
    {
        Gate::authorize('menu-access', ['dashboard', 'read']);
        if ($request->user()->user_type === 'pekerja') {
            return view('admin.worker-dashboard', [
                'worker' => $request->user()->worker,
                'assignments' => $request->user()->worker->assignments()->with('plot.estate')->latest('starts_on')->paginate(10),
            ]);
        }
        $activePlots = Plot::where('active', true)->whereHas('estate', fn (Builder $query) => $query->where('active', true));
        $month = $request->validate(['month' => 'sometimes|required|date_format:Y-m'])['month'] ?? today()->format('Y-m');
        $start = Carbon::parse($month.'-01');
        $harvests = Harvest::query()->when(! $request->user()->is_super_admin && $request->user()->user_type === 'pengawas',
            fn (Builder $query) => $query->where('supervisor_id', $request->user()->supervisor_id ?? 0));
        $stock = null;
        $receivables = null;
        $shippingExpense = null;
        $workerShares = collect();
        $slipWorkerShares = collect();
        if ($request->user()->can('menu-access', ['harvests', 'read'])) {
            $stock = (clone $harvests)->withSum(['sales as shipped_quantity' => fn (Builder $query) => $query->whereNotNull('shipped_at')], 'quantity_kg')
                ->get()->sum(fn (Harvest $harvest) => max(0, HarvestSale::hundredths($harvest->weight_kg) - HarvestSale::hundredths($harvest->shipped_quantity ?? 0))) / 100;
            $monthlyHarvests = (clone $harvests)->where(fn (Builder $query) => $query->whereHas('sales', fn (Builder $query) => $query->where('calculation_version', 'legacy_monthly'))->orWhereDoesntHave('sales'))
                ->with(['worker', 'plot.estate', 'supervisor', 'assignment', 'sales' => fn (HasMany $query) => $query->where('calculation_version', 'legacy_monthly'), 'sales.shippingExpense', 'sales.payments'])
                ->withSum(['sales' => fn (Builder $query) => $query->where('calculation_version', 'legacy_monthly')], 'total_amount')
                ->whereBetween('harvested_on', [$start->toDateString(), $start->copy()->endOfMonth()->toDateString()])->orderBy('id')->get();
            $monthlyExpenses = FinancialTransaction::with(['category', 'creator', 'plot.estate', 'supervisor'])
                ->whereIn('plot_id', $monthlyHarvests->pluck('plot_id')->unique())
                ->whereHas('category', fn (Builder $query) => $query->where('type', 'expense'))
                ->whereBetween('transaction_date', [$start->toDateString(), $start->copy()->endOfMonth()->toDateString()])
                ->when(! $request->user()->is_super_admin && $request->user()->user_type === 'pengawas',
                    fn (Builder $query) => $query->where('supervisor_id', $request->user()->supervisor_id ?? 0))
                ->orderBy('transaction_date')->orderBy('id')->get();
            $fertilizerByPlot = $monthlyExpenses->filter(fn (FinancialTransaction $expense) => in_array($expense->category->name, ['Pembelian Pupuk', 'Pupuk'], true))
                ->groupBy('plot_id')->map->sum('amount');
            $fertilizerByHarvest = [];
            foreach ($monthlyHarvests->groupBy('plot_id') as $plotId => $plotHarvests) {
                $totalWeight = $plotHarvests->sum(fn (Harvest $harvest) => HarvestSale::hundredths($harvest->weight_kg));
                $totalFertilizer = (int) $fertilizerByPlot->get($plotId, 0);
                $cumulativeWeight = 0;
                $allocated = 0;
                foreach ($plotHarvests as $harvest) {
                    $cumulativeWeight += HarvestSale::hundredths($harvest->weight_kg);
                    $cumulativeCost = $totalWeight > 0 ? (int) round($totalFertilizer * ($cumulativeWeight / $totalWeight)) : 0;
                    $fertilizerByHarvest[$harvest->id] = $cumulativeCost - $allocated;
                    $allocated = $cumulativeCost;
                }
            }
            $payouts = WorkerSharePayout::with('confirmedBy')->whereDate('period_month', $start->toDateString())->get()->keyBy('worker_id');
            $workerShares = $monthlyHarvests->groupBy('worker_id')->map(function ($items) use ($fertilizerByHarvest, $monthlyExpenses, $payouts, $request): array {
                $sales = (int) $items->sum('sales_sum_total_amount');
                $shipping = (int) $items->sum(fn (Harvest $harvest) => $harvest->sales->sum(fn (HarvestSale $sale) => $sale->shippingExpense?->amount ?? 0));
                $fertilizer = $items->sum(fn (Harvest $harvest) => $fertilizerByHarvest[$harvest->id] ?? 0);

                $snapshot = $items->mapWithKeys(fn (Harvest $harvest) => [$harvest->id => hash('sha256', json_encode([
                    $harvest->worker_id, $harvest->plot_id, $harvest->harvested_on->toDateString(), $harvest->weight_kg,
                    (int) $harvest->sales_sum_total_amount,
                    (int) $harvest->sales->sum(fn (HarvestSale $sale) => $sale->shippingExpense?->amount ?? 0),
                    $fertilizerByHarvest[$harvest->id] ?? 0,
                ]))])->all();
                $payout = $payouts->get($items->first()->worker_id);
                $matches = $payout !== null;
                foreach ($snapshot as $harvestId => $signature) {
                    if (($payout?->harvest_snapshot[$harvestId] ?? null) !== $signature) {
                        $matches = false;
                    }
                }
                if ($request->user()->user_type !== 'pengawas' || $request->user()->is_super_admin) {
                    $matches = $matches && count($snapshot) === count($payout->harvest_snapshot);
                }

                return [
                    'payout' => $payout,
                    'payout_status' => $matches ? 'Sudah cair' : ($payout ? 'Perlu diperiksa' : 'Belum cair'),
                    'snapshot' => $snapshot,
                    'snapshot_token' => hash('sha256', json_encode($snapshot)),
                    'name' => $items->first()->worker->name,
                    'worker_id' => $items->first()->worker_id,
                    'worker' => $items->first()->worker,
                    'plots' => $items->pluck('plot.name')->unique()->implode(', '),
                    'harvests' => $items,
                    'expenses' => $monthlyExpenses->whereIn('plot_id', $items->pluck('plot_id')->unique()),
                    'fertilizer_allocations' => $fertilizerByHarvest,
                    'harvest_dates' => $items->sortBy('harvested_on')->map(fn (Harvest $harvest) => $harvest->harvested_on->format('d/m/Y'))->unique()->implode(', '),
                    'weight' => $items->sum(fn (Harvest $harvest) => HarvestSale::hundredths($harvest->weight_kg)) / 100,
                    'sales' => $sales,
                    'shipping' => $shipping,
                    'fertilizer' => $fertilizer,
                    'share' => intdiv(max(0, $sales - $shipping - $fertilizer) + 1, 2),
                ];
            })->sortBy('name');
        }
        if ($request->user()->can('menu-access', ['worker_shares', 'read'])) {
            $slips = WorkerShareSlip::visibleTo($request->user())
                ->withSum(['payments as active_paid' => fn (Builder $query) => $query->whereNull('cancelled_at')], 'amount')
                ->whereNull('cancelled_at')
                ->whereBetween('sale_date', [$start->toDateString(), $start->copy()->endOfMonth()->toDateString()])
                ->orderBy('sale_date')->orderBy('id')->get();

            $slipWorkerShares = $slips->groupBy('worker_id')->map(function ($items): array {
                $first = $items->first();
                $paid = (int) $items->sum(fn (WorkerShareSlip $slip) => $slip->active_paid ?? 0);

                return [
                    'worker_id' => $first->worker_id,
                    'name' => $first->worker_name,
                    'plots' => $items->pluck('plot_name')->unique()->implode(', '),
                    'slips' => $items,
                    'gross' => (int) $items->sum('gross_amount'),
                    'shipping' => (int) $items->sum('shipping_amount'),
                    'worker_share' => (int) $items->sum('worker_share'),
                    'owner_share' => (int) $items->sum('owner_share'),
                    'fertilizer_deduction' => (int) $items->sum('fertilizer_deduction'),
                    'cash_advance_deduction' => (int) $items->sum('cash_advance_deduction'),
                    'net_payable' => (int) $items->sum('net_payable'),
                    'paid' => $paid,
                    'balance' => max(0, (int) $items->sum('net_payable') - $paid),
                ];
            })->sortBy('name');
        }
        if ($request->user()->can('menu-access', ['harvest_sales', 'read'])) {
            $shippingExpense = (int) FinancialTransaction::whereHas('shippingSale', fn (Builder $query) => $query->visibleTo($request->user()))
                ->whereBetween('transaction_date', [$start->toDateString(), $start->copy()->endOfMonth()->toDateString()])->sum('amount');
            $receivables = HarvestSale::visibleTo($request->user())->withSum('payments', 'amount')->get()->sum(fn (HarvestSale $sale) => $sale->balance());
        }

        return view('admin.dashboard', [
            'estates' => Estate::where('active', true)->count(),
            'stock' => $stock,
            'receivables' => $receivables,
            'shippingExpense' => $shippingExpense,
            'workerShares' => $workerShares,
            'slipWorkerShares' => $slipWorkerShares,
            'periodMonth' => $start->toDateString(),
            'monthLabel' => $start->locale('id')->translatedFormat('F Y'),
            'plots' => (clone $activePlots)->count(),
            'workers' => Worker::where('active', true)->count(),
            'unassigned' => $activePlots->whereDoesntHave('assignments', fn (Builder $query) => $query->onDate(today()->toDateString()))->count(),
        ]);
    }

    public function confirmPayout(Request $request, int $worker): RedirectResponse
    {
        Gate::authorize('manage-plantation');
        $data = $request->validate([
            'period_month' => 'required|date_format:Y-m-d|in:'.today()->startOfMonth()->toDateString(),
            'paid_on' => 'required|date_format:Y-m-d|before_or_equal:today|after_or_equal:'.today()->startOfMonth()->toDateString(),
            'snapshot_token' => 'required|string|size:64',
        ]);
        DB::transaction(function () use ($request, $worker, $data): void {
            Worker::lockForUpdate()->findOrFail($worker);
            $row = $this->__invoke($request->merge(['month' => today()->format('Y-m')]))->getData()['workerShares']->get($worker);
            abort_if($row === null, 404);
            if (! hash_equals($row['snapshot_token'], $data['snapshot_token'])) {
                throw ValidationException::withMessages(['payout' => 'Perhitungan berubah. Muat ulang dashboard dan periksa kembali jumlah bagi hasil.']);
            }
            if ($row['share'] <= 0) {
                throw ValidationException::withMessages(['payout' => 'Tidak ada nilai bagi hasil yang perlu dibayarkan.']);
            }
            if ($row['payout_status'] === 'Sudah cair') {
                return;
            }
            $payout = WorkerSharePayout::where('worker_id', $worker)->whereDate('period_month', $data['period_month'])->first() ?? new WorkerSharePayout;
            $payout->forceFill([
                'worker_id' => $worker, 'period_month' => $data['period_month'], 'amount' => $row['share'],
                'paid_on' => $data['paid_on'], 'harvest_snapshot' => $row['snapshot'], 'confirmed_by' => $request->user()->id,
            ])->save();
        });

        return to_route('dashboard')->with('success', 'Pembayaran bagi hasil ke pekerja telah dikonfirmasi.');
    }
}
