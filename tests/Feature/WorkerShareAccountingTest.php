<?php

namespace Tests\Feature;

use App\Models\Harvest;
use App\Models\HarvestSale;
use App\Models\User;
use App\Models\WorkerDebt;
use App\Models\WorkerDebtInstallment;
use App\Models\WorkerDebtPayment;
use App\Models\WorkerShareSlip;
use App\WorkerShareAccounting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class WorkerShareAccountingTest extends TestCase
{
    use RefreshDatabase;

    public function test_monthly_fertilizer_is_deducted_once_then_cash_advance_with_no_negative_net(): void
    {
        $this->travelTo(now()->setDate(2026, 12, 13)->midDay());
        $owner = User::factory()->create(['is_super_admin' => true]);
        $sale = $this->sale();
        $fertilizer = $this->fertilizer($sale->harvest->worker_id);
        $cash = WorkerDebt::factory()->create(['worker_id' => $sale->harvest->worker_id, 'kind' => 'cash_advance', 'principal' => 100000, 'total_cost' => 100000]);
        $accounting = new WorkerShareAccounting;

        $first = $this->issue($accounting, $sale, $owner);
        $second = $this->issue($accounting, $this->sale($sale->harvest_id), $owner);
        $third = $this->issue($accounting, $this->sale($sale->harvest_id), $owner);

        $this->assertSame(25000, $first->fertilizer_deduction);
        $this->assertSame(20000, $first->cash_advance_deduction);
        $this->assertSame(0, $first->net_payable);
        $this->assertSame(0, $second->fertilizer_deduction);
        $this->assertSame(45000, $second->cash_advance_deduction);
        $this->assertSame(35000, $third->cash_advance_deduction);
        $this->assertSame(10000, $third->net_payable);
        $this->assertSame(75000, $fertilizer->balance());
        $this->assertSame(0, $cash->balance());
        $this->assertDatabaseCount('worker_share_slips', 3);
    }

    public function test_fertilizer_arrears_are_carried_forward_and_future_installments_are_not_collected(): void
    {
        $this->travelTo(now()->setDate(2027, 1, 15)->midDay());
        $owner = User::factory()->create(['is_super_admin' => true]);
        $sale = $this->sale();
        $debt = $this->fertilizer($sale->harvest->worker_id);
        WorkerDebtPayment::factory()->create(['worker_debt_id' => $debt->id, 'amount' => 10000]);
        $accounting = new WorkerShareAccounting;

        $slip = $this->issue($accounting, $sale, $owner);

        $this->assertSame(40000, $slip->fertilizer_deduction);
        $this->assertSame(5000, $slip->net_payable);
        $this->assertSame(50000, $debt->balance());
    }

    public function test_issue_retries_do_not_create_duplicate_slips_or_debt_offsets(): void
    {
        $owner = User::factory()->create(['is_super_admin' => true]);
        $sale = $this->sale();
        $this->fertilizer($sale->harvest->worker_id, today()->startOfMonth()->toDateString());
        $accounting = new WorkerShareAccounting;
        $plan = $accounting->preview($sale->harvest->worker_id, $sale->sale_date->toDateString(), $sale->quantity_kg, $sale->unit_price, $sale->shippingRate());
        $token = (string) Str::uuid();

        $first = $accounting->issue($sale, $owner, $token, $plan['preview_token']);
        $second = $accounting->issue($sale, $owner, $token, $plan['preview_token']);

        $this->assertSame($first->id, $second->id);
        $this->assertDatabaseCount('worker_share_slips', 1);
        $this->assertDatabaseCount('worker_debt_payments', 1);
    }

    public function test_stale_preview_is_rejected_after_manual_debt_payment(): void
    {
        $owner = User::factory()->create(['is_super_admin' => true]);
        $sale = $this->sale();
        $debt = $this->fertilizer($sale->harvest->worker_id, today()->startOfMonth()->toDateString());
        $accounting = new WorkerShareAccounting;
        $plan = $accounting->preview($sale->harvest->worker_id, $sale->sale_date->toDateString(), $sale->quantity_kg, $sale->unit_price, $sale->shippingRate());
        WorkerDebtPayment::factory()->create(['worker_debt_id' => $debt->id, 'amount' => 1000]);

        try {
            $accounting->issue($sale, $owner, (string) Str::uuid(), $plan['preview_token']);
            $this->fail('Expected stale preview to be refused.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('preview_token', $exception->errors());
        }
        $this->assertDatabaseCount('worker_share_slips', 0);
        $this->assertSame(99000, $debt->balance());
    }

    public function test_cancel_restores_debt_and_reissue_keeps_old_snapshot(): void
    {
        $owner = User::factory()->create(['is_super_admin' => true]);
        $sale = $this->sale();
        $debt = $this->fertilizer($sale->harvest->worker_id, today()->startOfMonth()->toDateString());
        $accounting = new WorkerShareAccounting;
        $slip = $this->issue($accounting, $sale, $owner);
        $offset = $slip->debtPayments()->firstOrFail();
        $this->actingAs($owner)->postJson(route('worker-debts.cancel-payment', $offset))->assertUnprocessable()->assertJsonValidationErrors('payment');

        $accounting->cancel($slip, $owner, 'Koreksi nota');
        $this->assertSame(100000, $debt->balance());
        $sale->update(['unit_price' => 1200, 'total_amount' => 120000]);
        $replacement = $this->issue($accounting, $sale, $owner);

        $this->assertSame(2, $replacement->revision);
        $this->assertSame(100000, $slip->fresh()->gross_amount);
        $this->assertSame(120000, $replacement->gross_amount);
        $this->assertNotNull($offset->fresh()->cancelled_at);
        $this->assertSame(75000, $debt->balance());
    }

    public function test_legacy_sales_are_not_converted_and_new_slips_are_not_paid_from_legacy_dashboard(): void
    {
        $owner = User::factory()->create(['is_super_admin' => true]);
        $legacy = HarvestSale::factory()->create();
        $accounting = new WorkerShareAccounting;
        try {
            $this->issue($accounting, $legacy, $owner);
            $this->fail('Expected legacy conversion to be refused.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('sale', $exception->errors());
        }
        $sale = $this->sale();
        $slip = $this->issue($accounting, $sale, $owner);

        $this->actingAs($owner)->get(route('dashboard'))->assertOk()->assertViewHas('workerShares', fn ($rows) => ! $rows->has($slip->worker_id) && $rows->has($legacy->harvest->worker_id));
        $this->assertDatabaseHas('harvest_sales', ['id' => $legacy->id, 'calculation_version' => 'legacy_monthly']);
    }

    public function test_later_slips_must_be_cancelled_before_earlier_slips(): void
    {
        $owner = User::factory()->create(['is_super_admin' => true]);
        $sale = $this->sale();
        $accounting = new WorkerShareAccounting;
        $first = $this->issue($accounting, $sale, $owner);
        $second = $this->issue($accounting, $this->sale($sale->harvest_id), $owner);

        $this->actingAs($owner)->postJson(route('worker-shares.cancel', $first), ['reason' => 'Koreksi'])->assertUnprocessable()->assertJsonValidationErrors('slip');
        $this->post(route('worker-shares.cancel', $second), ['reason' => 'Koreksi terakhir'])->assertSessionHasNoErrors();
        $this->post(route('worker-shares.cancel', $first), ['reason' => 'Koreksi awal'])->assertSessionHasNoErrors();
        $this->assertNull($first->fresh()->active_sale_id);
    }

    public function test_legacy_month_archive_keeps_old_formula_and_cannot_be_paid_as_current_month(): void
    {
        $this->travelTo(now()->setDate(2027, 1, 13)->midDay());
        $owner = User::factory()->create(['is_super_admin' => true]);
        $harvest = Harvest::factory()->create(['harvested_on' => '2026-12-13']);
        $sale = HarvestSale::factory()->create(['harvest_id' => $harvest->id, 'sale_date' => '2026-12-13', 'total_amount' => 250000]);
        $this->actingAs($owner);

        $response = $this->get(route('dashboard', ['month' => '2026-12']))->assertOk()->assertSee('Arsip bulan ini hanya untuk pemeriksaan riwayat');
        $row = $response->viewData('workerShares')->get($harvest->worker_id);
        $this->assertSame(125000, $row['share']);
        $this->postJson(route('dashboard.payouts.confirm', $harvest->worker_id), ['period_month' => '2027-01-01', 'paid_on' => '2027-01-13', 'month' => '2026-12', 'snapshot_token' => $row['snapshot_token']])->assertNotFound();
        $this->assertDatabaseCount('worker_share_payouts', 0);
    }

    private function sale(?int $harvestId = null): HarvestSale
    {
        return HarvestSale::factory()->create(['harvest_id' => $harvestId ?? Harvest::factory()->create()->id, 'unit_price' => 1000, 'quantity_kg' => '100.00', 'total_amount' => 100000, 'shipping_rate' => 100, 'calculation_version' => WorkerShareAccounting::VERSION]);
    }

    private function fertilizer(int $workerId, string $issuedOn = '2026-12-01'): WorkerDebt
    {
        $debt = WorkerDebt::factory()->create(['worker_id' => $workerId, 'issued_on' => $issuedOn, 'total_cost' => 200000, 'principal' => 100000]);
        for ($index = 0; $index < 4; $index++) {
            WorkerDebtInstallment::factory()->create(['worker_debt_id' => $debt->id, 'sequence' => $index + 1, 'due_month' => Carbon::parse($issuedOn)->startOfMonth()->addMonths($index)->toDateString(), 'amount' => 25000]);
        }

        return $debt;
    }

    private function issue(WorkerShareAccounting $accounting, HarvestSale $sale, User $owner): WorkerShareSlip
    {
        $plan = $accounting->preview($sale->harvest->worker_id, $sale->sale_date->toDateString(), $sale->quantity_kg, $sale->unit_price, $sale->shippingRate());

        return $accounting->issue($sale, $owner, (string) Str::uuid(), $plan['preview_token']);
    }
}
