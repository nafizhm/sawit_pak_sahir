<?php

namespace App;

use App\Models\HarvestSale;
use App\Models\User;
use App\Models\Worker;
use App\Models\WorkerDebt;
use App\Models\WorkerDebtPayment;
use App\Models\WorkerShareSlip;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class WorkerShareAccounting
{
    public const VERSION = 'installment_v1';

    /** @return array{worker_id: int, sale_date: string, quantity_kg: string, unit_price: int, gross_amount: int, shipping_amount: int, worker_share: int, owner_share: int, fertilizer_deduction: int, cash_advance_deduction: int, net_payable: int, deductions: list<array{debt_id: int, kind: string, description: string, amount: int}>, preview_token: string} */
    public function preview(int $workerId, string $saleDate, string $quantity, int $unitPrice, int $shippingRate, bool $lock = false): array
    {
        $gross = HarvestSale::calculateTotal($quantity, $unitPrice);
        $shipping = HarvestSale::calculateTotal($quantity, $shippingRate);
        if ($gross < 1 || $gross > 999999999999 || $shipping > $gross) {
            throw ValidationException::withMessages(['unit_price' => 'Total penjualan harus positif, maksimal Rp999.999.999.999, dan mencukupi biaya angkut.']);
        }
        $workerShare = intdiv($gross - $shipping + 1, 2);
        $remaining = $workerShare;
        $month = Carbon::parse($saleDate)->startOfMonth()->toDateString();
        $query = WorkerDebt::with(['installments', 'payments'])->where('worker_id', $workerId)->whereNull('cancelled_at')->whereDate('issued_on', '<=', $saleDate)->orderBy('id');
        if ($lock) {
            $query->lockForUpdate();
        }
        $debts = $query->get()->sortBy(fn (WorkerDebt $debt) => [$debt->kind === 'fertilizer' ? 0 : 1, $debt->issued_on->toDateString(), $debt->id]);
        $deductions = [];
        $fertilizer = 0;
        $cashAdvance = 0;
        foreach ($debts as $debt) {
            if ($lock) {
                $debt->setRelation('payments', $debt->payments()->lockForUpdate()->get());
                $debt->setRelation('installments', $debt->installments()->lockForUpdate()->get());
            }
            $paid = (int) $debt->payments->whereNull('cancelled_at')->sum('amount');
            $due = $debt->kind === 'fertilizer'
                ? (int) $debt->installments->filter(fn ($installment) => $installment->due_month->toDateString() <= $month)->sum('amount')
                : $debt->principal;
            $amount = min($remaining, max(0, min($debt->principal, $due) - $paid));
            if ($amount === 0) {
                continue;
            }
            $deductions[] = ['debt_id' => $debt->id, 'kind' => $debt->kind, 'description' => $debt->description, 'amount' => $amount];
            if ($debt->kind === 'fertilizer') {
                $fertilizer += $amount;
            } else {
                $cashAdvance += $amount;
            }
            $remaining -= $amount;
        }
        $result = [
            'worker_id' => $workerId, 'sale_date' => $saleDate, 'quantity_kg' => number_format(HarvestSale::hundredths($quantity) / 100, 2, '.', ''),
            'unit_price' => $unitPrice, 'gross_amount' => $gross, 'shipping_amount' => $shipping,
            'worker_share' => $workerShare, 'owner_share' => $gross - $shipping - $workerShare,
            'fertilizer_deduction' => $fertilizer, 'cash_advance_deduction' => $cashAdvance, 'net_payable' => $remaining, 'deductions' => $deductions,
        ];
        $result['preview_token'] = hash_hmac('sha256', json_encode($result, JSON_THROW_ON_ERROR), (string) config('app.key'));

        return $result;
    }

    public function issue(HarvestSale $sale, User $user, string $requestToken, string $previewToken): WorkerShareSlip
    {
        return DB::transaction(function () use ($sale, $user, $requestToken, $previewToken): WorkerShareSlip {
            $workerId = $sale->harvest->worker_id;
            Worker::lockForUpdate()->findOrFail($workerId);
            $sale = HarvestSale::lockForUpdate()->findOrFail($sale->id);
            if ($sale->calculation_version !== self::VERSION) {
                throw ValidationException::withMessages(['sale' => 'Transaksi lama tidak dikonversi menjadi slip skema cicilan.']);
            }
            $duplicate = WorkerShareSlip::where('request_token', $requestToken)->first();
            if ($duplicate) {
                abort_unless($duplicate->harvest_sale_id === $sale->id && $duplicate->created_by === $user->id, 409);

                return $duplicate;
            }
            if (WorkerShareSlip::where('active_sale_id', $sale->id)->exists()) {
                throw ValidationException::withMessages(['sale' => 'Penjualan sudah memiliki slip aktif.']);
            }
            $this->assertChronology($workerId, $sale->sale_date->toDateString());
            $plan = $this->preview($workerId, $sale->sale_date->toDateString(), $sale->quantity_kg, $sale->unit_price, $sale->shippingRate(), true);
            if (! hash_equals($plan['preview_token'], $previewToken)) {
                throw ValidationException::withMessages(['preview_token' => 'Perhitungan berubah. Tampilkan simulasi terbaru sebelum menyimpan.']);
            }
            $sale->load('harvest.worker', 'harvest.plot.estate');
            $revision = (int) WorkerShareSlip::where('harvest_sale_id', $sale->id)->max('revision') + 1;
            $slip = WorkerShareSlip::create([
                'number' => 'BH-'.$sale->id.'-R'.$revision, 'harvest_sale_id' => $sale->id, 'active_sale_id' => $sale->id, 'revision' => $revision,
                'worker_id' => $workerId, 'supervisor_id' => $sale->harvest->supervisor_id, 'plot_id' => $sale->harvest->plot_id,
                'sale_date' => $sale->sale_date->toDateString(), 'calculation_version' => self::VERSION,
                'worker_name' => $sale->harvest->worker->name, 'plot_name' => $sale->harvest->plot->name, 'estate_name' => $sale->harvest->plot->estate->name,
                'buyer_name' => $sale->buyer_name, 'quantity_kg' => $sale->quantity_kg, 'unit_price' => $sale->unit_price,
                'gross_amount' => $plan['gross_amount'], 'shipping_amount' => $plan['shipping_amount'], 'worker_share' => $plan['worker_share'], 'owner_share' => $plan['owner_share'],
                'fertilizer_deduction' => $plan['fertilizer_deduction'], 'cash_advance_deduction' => $plan['cash_advance_deduction'], 'net_payable' => $plan['net_payable'],
                'deductions' => $plan['deductions'], 'request_token' => $requestToken, 'created_by' => $user->id,
            ]);
            foreach ($plan['deductions'] as $deduction) {
                WorkerDebtPayment::create([
                    'worker_debt_id' => $deduction['debt_id'], 'worker_share_slip_id' => $slip->id, 'paid_on' => $sale->sale_date->toDateString(),
                    'amount' => $deduction['amount'], 'method' => 'slip', 'notes' => 'Potongan '.$slip->number,
                    'request_token' => (string) Str::uuid(), 'created_by' => $user->id,
                ]);
            }

            return $slip;
        }, 3);
    }

    public function assertChronology(int $workerId, string $date): void
    {
        if (WorkerShareSlip::where('worker_id', $workerId)->whereNull('cancelled_at')->whereDate('sale_date', '>', $date)->exists()) {
            throw ValidationException::withMessages(['sale_date' => 'Sudah ada slip pekerja bertanggal lebih baru. Batalkan slip terbaru dahulu untuk koreksi mundur.']);
        }
    }

    public function cancel(WorkerShareSlip $slip, User $user, string $reason): void
    {
        DB::transaction(function () use ($slip, $user, $reason): void {
            Worker::lockForUpdate()->findOrFail($slip->worker_id);
            $slip = WorkerShareSlip::lockForUpdate()->findOrFail($slip->id);
            if ($slip->cancelled_at) {
                return;
            }
            if ($slip->payments()->whereNull('cancelled_at')->exists()) {
                throw ValidationException::withMessages(['slip' => 'Batalkan seluruh pencairan aktif terlebih dahulu.']);
            }
            if (WorkerShareSlip::where('worker_id', $slip->worker_id)->whereNull('cancelled_at')->where('id', '>', $slip->id)->exists()) {
                throw ValidationException::withMessages(['slip' => 'Batalkan slip pekerja dari yang paling akhir agar alokasi cicilan tetap konsisten.']);
            }
            $debtIds = $slip->debtPayments()->pluck('worker_debt_id')->sort()->values();
            WorkerDebt::whereIn('id', $debtIds)->orderBy('id')->lockForUpdate()->get();
            $slip->debtPayments()->whereNull('cancelled_at')->update(['cancelled_at' => now(), 'cancelled_by' => $user->id]);
            $slip->update(['active_sale_id' => null, 'cancelled_at' => now(), 'cancelled_by' => $user->id, 'cancellation_reason' => $reason]);
        }, 3);
    }
}
