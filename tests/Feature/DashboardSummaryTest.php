<?php

namespace Tests\Feature;

use App\Models\HarvestSale;
use App\Models\User;
use App\Models\WorkerSharePayment;
use App\Models\WorkerShareSlip;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardSummaryTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_links_new_analysis_and_preserves_separate_legacy_worker_totals(): void
    {
        $this->actingAs(User::factory()->create(['is_super_admin' => true]));
        $legacy = HarvestSale::factory()->create(['total_amount' => 250000]);
        $new = WorkerShareSlip::factory()->create();

        $response = $this->get(route('dashboard'))->assertOk()->assertSee('Dasbor Analisa Kebun')->assertSee('Pengingat');

        $rows = $response->viewData('workerShares');
        $this->assertSame(125000, $rows->get($legacy->harvest->worker_id)['share']);
        $this->assertFalse($rows->has($new->worker_id));
        $slipRows = $response->viewData('slipWorkerShares');
        $this->assertSame(112500, $slipRows->get($new->worker_id)['worker_share']);
        $this->assertSame(112500, $slipRows->get($new->worker_id)['balance']);
        $this->assertSame(112500, $slipRows->get($new->worker_id)['net_payable']);
        $response->assertSee('Bagi Hasil dari Slip Baru')->assertSee($new->number);
    }

    public function test_dashboard_slip_summary_uses_snapshot_and_excludes_cancelled_slips(): void
    {
        $this->actingAs(User::factory()->create(['is_super_admin' => true]));
        $active = WorkerShareSlip::factory()->create(['worker_name' => 'Nama Snapshot', 'worker_share' => 120000, 'net_payable' => 90000]);
        $cancelled = WorkerShareSlip::factory()->create(['worker_id' => $active->worker_id, 'active_sale_id' => null, 'worker_name' => 'Nama Usang', 'cancelled_at' => now()]);
        WorkerSharePayment::factory()->create(['worker_share_slip_id' => $active->id, 'amount' => 30000]);

        $response = $this->get(route('dashboard'))->assertOk()->assertSee('Nama Snapshot')->assertDontSee($cancelled->number);
        $row = $response->viewData('slipWorkerShares')->get($active->worker_id);
        $this->assertSame('Nama Snapshot', $row['name']);
        $this->assertSame(90000, $row['net_payable']);
        $this->assertSame(30000, $row['paid']);
        $this->assertSame(60000, $row['balance']);
    }
}
