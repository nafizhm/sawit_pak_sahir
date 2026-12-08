<?php

namespace Tests\Feature;

use App\Models\HarvestSale;
use App\Models\SalePayment;
use App\Models\User;
use App\Models\WorkerSharePayout;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WorkerSharePayoutTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_confirm_payment_to_worker_once_and_buyer_payment_does_not_change_status(): void
    {
        $owner = User::factory()->create(['is_super_admin' => true]);
        $sale = HarvestSale::factory()->create(['total_amount' => 250000]);
        $workerId = $sale->harvest->worker_id;
        $this->actingAs($owner);
        $response = $this->get(route('dashboard'))->assertOk()->assertSee('Belum cair');
        $row = $response->viewData('workerShares')->get($workerId);
        $payload = ['paid_on' => today()->toDateString(), 'period_month' => today()->startOfMonth()->toDateString(), 'snapshot_token' => $row['snapshot_token']];

        $this->post(route('dashboard.payouts.confirm', $workerId), $payload)->assertRedirect(route('dashboard'));

        $payout = WorkerSharePayout::firstOrFail();
        $this->assertSame(125000, $payout->amount);
        $this->assertSame($owner->id, $payout->confirmed_by);
        $this->get(route('dashboard'))->assertOk()->assertSee('Sudah cair');
        $this->post(route('dashboard.payouts.confirm', $workerId), $payload)->assertRedirect(route('dashboard'));
        $this->assertDatabaseCount('worker_share_payouts', 1);
        SalePayment::factory()->create(['harvest_sale_id' => $sale->id, 'amount' => 250000]);
        $this->get(route('dashboard'))->assertOk()->assertSee('Sudah cair');
    }

    public function test_changed_calculation_requires_review_and_stale_confirmation_is_rejected(): void
    {
        $this->actingAs(User::factory()->create(['is_super_admin' => true]));
        $sale = HarvestSale::factory()->create(['total_amount' => 250000]);
        $workerId = $sale->harvest->worker_id;
        $row = $this->get(route('dashboard'))->viewData('workerShares')->get($workerId);
        $payload = ['paid_on' => today()->toDateString(), 'period_month' => today()->startOfMonth()->toDateString(), 'snapshot_token' => $row['snapshot_token']];
        $this->post(route('dashboard.payouts.confirm', $workerId), $payload)->assertRedirect();
        $sale->forceFill(['total_amount' => 300000])->save();

        $this->get(route('dashboard'))->assertOk()->assertSee('Perlu diperiksa');
        $this->post(route('dashboard.payouts.confirm', $workerId), $payload)->assertSessionHasErrors('payout');

        $this->assertSame(125000, WorkerSharePayout::firstOrFail()->amount);
    }

    public function test_supervisor_cannot_confirm_worker_payout(): void
    {
        $sale = HarvestSale::factory()->create();
        $supervisor = User::factory()->create(['user_type' => 'pengawas', 'supervisor_id' => $sale->harvest->supervisor_id,
            'permissions' => ['dashboard' => ['read' => true], 'harvests' => ['read' => true], 'harvest_sales' => ['read' => true]]]);

        $this->actingAs($supervisor)->post(route('dashboard.payouts.confirm', $sale->harvest->worker_id), [])->assertForbidden();

        $this->assertDatabaseCount('worker_share_payouts', 0);
        $this->get(route('dashboard'))->assertOk()->assertDontSee('Konfirmasi sudah dibayarkan');
    }

    public function test_zero_share_and_future_payment_date_are_rejected(): void
    {
        $this->actingAs(User::factory()->create(['is_super_admin' => true]));
        $sale = HarvestSale::factory()->create(['total_amount' => 0]);
        $workerId = $sale->harvest->worker_id;
        $row = $this->get(route('dashboard'))->viewData('workerShares')->get($workerId);
        $payload = ['paid_on' => today()->toDateString(), 'period_month' => today()->startOfMonth()->toDateString(), 'snapshot_token' => $row['snapshot_token']];

        $this->post(route('dashboard.payouts.confirm', $workerId), $payload)->assertSessionHasErrors('payout');
        $this->post(route('dashboard.payouts.confirm', $workerId), array_replace($payload, ['paid_on' => today()->addDay()->toDateString()]))->assertSessionHasErrors('paid_on');

        $this->assertDatabaseCount('worker_share_payouts', 0);
    }
}
