<?php

namespace App;

use App\Models\Harvest;
use App\Models\HarvestSale;
use App\Models\User;
use App\Models\WorkerDebt;
use App\Models\WorkerShareSlip;
use Illuminate\Support\Collection;

class PlantationAnalytics
{
    /** @return array{totals: array<string, int|float>, workers: Collection<int, array<string, mixed>>, trend: Collection<int, array<string, mixed>>, buyers: Collection<int, array<string, mixed>>, plots: Collection<int, array<string, mixed>>, slips: Collection<int, WorkerShareSlip>} */
    public function summarize(User $user, string $from, string $to, ?int $workerId = null): array
    {
        $slips = WorkerShareSlip::visibleTo($user)->whereNull('cancelled_at')->whereDate('sale_date', '>=', $from)->whereDate('sale_date', '<=', $to)
            ->when($workerId, fn ($query) => $query->where('worker_id', $workerId))
            ->withSum(['payments as active_paid' => fn ($query) => $query->whereNull('cancelled_at')], 'amount')->orderBy('sale_date')->orderBy('id')->get();
        $debts = WorkerDebt::visibleTo($user)->whereNull('cancelled_at')->where('kind', 'fertilizer')->whereDate('issued_on', '>=', $from)->whereDate('issued_on', '<=', $to)
            ->when($workerId, fn ($query) => $query->where('worker_id', $workerId))->get();
        $harvests = Harvest::query()->whereDate('harvested_on', '>=', $from)->whereDate('harvested_on', '<=', $to)
            ->when($workerId, fn ($query) => $query->where('worker_id', $workerId))
            ->when(! $user->is_super_admin && $user->user_type === 'pekerja', fn ($query) => $query->where('worker_id', $user->worker_id ?? 0))
            ->when(! $user->is_super_admin && $user->user_type === 'pengawas', fn ($query) => $query->where('supervisor_id', $user->supervisor_id ?? 0))->get();
        $shipments = HarvestSale::visibleTo($user)->whereNotNull('shipped_at')->whereHas('activeSlip')->whereDate('pickup_date', '>=', $from)->whereDate('pickup_date', '<=', $to)
            ->when($workerId, fn ($query) => $query->whereHas('harvest', fn ($query) => $query->where('worker_id', $workerId)))->count();
        $totals = $this->totals($slips);
        $totals += [
            'harvest_weight' => $harvests->sum(fn (Harvest $harvest) => HarvestSale::hundredths($harvest->weight_kg)) / 100,
            'fertilizer_cycle_cost' => (int) $debts->sum('total_cost'),
            'owner_fertilizer_cost' => $debts->sum(fn (WorkerDebt $debt) => $debt->total_cost - $debt->principal),
            'shipments' => $shipments,
            'average_weight' => $slips->count() ? $totals['weight'] / $slips->count() : 0,
            'fertilizer_per_kg' => $totals['weight'] > 0 ? $debts->sum('total_cost') / $totals['weight'] : 0,
            'shipping_ratio' => $totals['gross'] > 0 ? 100 * $totals['shipping'] / $totals['gross'] : 0,
            'fertilizer_deduction_ratio' => $totals['worker_share'] > 0 ? 100 * $totals['fertilizer'] / $totals['worker_share'] : 0,
        ];
        $workers = $slips->groupBy('worker_id')->map(function (Collection $items, int $id): array {
            return ['worker_id' => $id, 'name' => $items->last()->worker_name, 'plots' => $items->pluck('plot_name')->unique()->join(', ')] + $this->totals($items);
        })->sortByDesc('net')->values();
        $totals['owner_after_cycle_cost'] = $totals['owner_share'] - $totals['owner_fertilizer_cost'];
        $saleDays = $slips->groupBy(fn (WorkerShareSlip $slip) => $slip->sale_date->toDateString());
        $harvestDays = $harvests->groupBy(fn (Harvest $harvest) => $harvest->harvested_on->toDateString());
        $trend = $saleDays->keys()->merge($harvestDays->keys())->unique()->sort()->values()->map(function (string $date) use ($saleDays, $harvestDays): array {
            $daily = $this->totals($saleDays->get($date, collect()));

            return ['date' => $date, 'harvest_weight' => $harvestDays->get($date, collect())->sum(fn (Harvest $harvest) => HarvestSale::hundredths($harvest->weight_kg)) / 100] + $daily;
        });
        $buyers = $slips->groupBy('buyer_name')->map(fn (Collection $items, string $name) => ['name' => $name] + $this->totals($items))->sortByDesc('gross')->values();
        $plots = $slips->groupBy('plot_id')->map(fn (Collection $items) => ['name' => $items->last()->plot_name] + $this->totals($items))->sortByDesc('weight')->values();

        return compact('totals', 'workers', 'trend', 'buyers', 'plots', 'slips');
    }

    /** @param Collection<int, WorkerShareSlip> $slips
     * @return array<string, int|float>
     */
    private function totals(Collection $slips): array
    {
        return [
            'count' => $slips->count(), 'weight' => $slips->sum(fn (WorkerShareSlip $slip) => HarvestSale::hundredths($slip->quantity_kg)) / 100,
            'gross' => (int) $slips->sum('gross_amount'), 'shipping' => (int) $slips->sum('shipping_amount'),
            'worker_share' => (int) $slips->sum('worker_share'), 'owner_share' => (int) $slips->sum('owner_share'),
            'fertilizer' => (int) $slips->sum('fertilizer_deduction'), 'cash_advance' => (int) $slips->sum('cash_advance_deduction'), 'net' => (int) $slips->sum('net_payable'),
            'paid' => $slips->sum(fn (WorkerShareSlip $slip) => $slip->paidAmount()), 'balance' => $slips->sum(fn (WorkerShareSlip $slip) => $slip->balance()),
            'paid_count' => $slips->filter(fn (WorkerShareSlip $slip) => $slip->balance() === 0)->count(),
            'partial_count' => $slips->filter(fn (WorkerShareSlip $slip) => $slip->paidAmount() > 0 && $slip->balance() > 0)->count(),
            'unpaid_count' => $slips->filter(fn (WorkerShareSlip $slip) => $slip->paidAmount() === 0 && $slip->balance() > 0)->count(),
        ];
    }
}
