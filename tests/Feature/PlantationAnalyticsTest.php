<?php

namespace Tests\Feature;

use App\Models\HarvestSale;
use App\Models\User;
use App\Models\WorkerDebt;
use App\Models\WorkerSharePayment;
use App\Models\WorkerShareSlip;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PlantationAnalyticsTest extends TestCase
{
    use RefreshDatabase;

    public function test_summary_uses_active_snapshots_and_current_payout_status_without_legacy_double_counting(): void
    {
        $this->travelTo(now()->setDate(2026, 12, 13)->midDay());
        $this->actingAs(User::factory()->create(['is_super_admin' => true]));
        $first = WorkerShareSlip::factory()->create(['net_payable' => 80000, 'fertilizer_deduction' => 25000, 'cash_advance_deduction' => 7500]);
        WorkerShareSlip::factory()->create(['gross_amount' => 100000, 'shipping_amount' => 10000, 'worker_share' => 45000, 'owner_share' => 45000, 'net_payable' => 45000]);
        WorkerShareSlip::factory()->create(['active_sale_id' => null, 'cancelled_at' => now()]);
        WorkerShareSlip::factory()->create(['sale_date' => '2026-11-15']);
        HarvestSale::factory()->create(['total_amount' => 999999]);
        WorkerSharePayment::factory()->create(['worker_share_slip_id' => $first->id, 'amount' => 20000]);
        WorkerSharePayment::factory()->create(['worker_share_slip_id' => $first->id, 'amount' => 10000, 'cancelled_at' => now()]);
        WorkerDebt::factory()->create(['worker_id' => $first->worker_id, 'total_cost' => 200000, 'principal' => 100000]);

        $response = $this->get(route('plantation-analytics.index', ['month' => '2026-12']))->assertOk()->assertSee('Kontribusi Bersih per Pekerja')->assertSee('Grafik Berat Jual per tanggal');

        $totals = $response->viewData('current')['totals'];
        $this->assertSame(350000, $totals['gross']);
        $this->assertSame(125000, $totals['net']);
        $this->assertSame(20000, $totals['paid']);
        $this->assertSame(105000, $totals['balance']);
        $this->assertSame(2, $totals['count']);
        $this->assertSame(100000, $totals['owner_fertilizer_cost']);
        $this->assertSame(250000, $response->viewData('previous')['totals']['gross']);
        $this->assertSame(1, $response->viewData('legacyCount'));
    }

    public function test_individual_dashboard_filters_worker_and_renders_distribution_and_month_comparison(): void
    {
        $this->travelTo(now()->setDate(2026, 12, 13)->midDay());
        $this->actingAs(User::factory()->create(['is_super_admin' => true]));
        $own = WorkerShareSlip::factory()->create(['worker_name' => 'Pekerja Analisis']);
        WorkerShareSlip::factory()->create(['worker_name' => 'Pekerja Lain']);

        $response = $this->get(route('plantation-analytics.index', ['worker_id' => $own->worker_id]))->assertOk()->assertSee('Metrik Individu')->assertSee('Distribusi Blok')->assertSee('Tujuan Jual')->assertDontSee('Pekerja Lain');

        $this->assertSame(1, $response->viewData('current')['totals']['count']);
        $this->assertSame(100, (int) $response->viewData('current')['totals']['average_weight']);
        $this->assertSame(0, $response->viewData('current')['totals']['shipments']);
    }

    public function test_analytics_enforces_worker_and_supervisor_scope_and_permission(): void
    {
        $own = WorkerShareSlip::factory()->create(['worker_name' => 'Milik Saya']);
        $other = WorkerShareSlip::factory()->create(['worker_name' => 'Data Rahasia']);
        $worker = User::factory()->create(['user_type' => 'pekerja', 'worker_id' => $own->worker_id, 'permissions' => ['plantation_analytics' => ['read' => true]]]);
        $this->actingAs($worker)->get(route('plantation-analytics.index'))->assertOk()->assertSee('Milik Saya')->assertDontSee('Data Rahasia');
        $this->get(route('plantation-analytics.index', ['worker_id' => $other->worker_id]))->assertNotFound();
        $supervisor = User::factory()->create(['user_type' => 'pengawas', 'supervisor_id' => $own->supervisor_id, 'permissions' => ['plantation_analytics' => ['read' => true]]]);
        $this->actingAs($supervisor)->get(route('plantation-analytics.index'))->assertOk()->assertViewHas('current', fn ($data) => $data['totals']['count'] === 1);
        $this->get(route('plantation-analytics.index', ['worker_id' => $other->worker_id]))->assertNotFound();
        $this->actingAs(User::factory()->create(['user_type' => 'admin', 'permissions' => []]))->get(route('plantation-analytics.index'))->assertForbidden();
    }

    public function test_empty_data_and_custom_dates_do_not_divide_by_zero_or_accept_invalid_ranges(): void
    {
        $this->actingAs(User::factory()->create(['is_super_admin' => true]));
        $response = $this->get(route('plantation-analytics.index', ['from' => '2026-12-01', 'to' => '2026-12-07']))->assertOk()->assertSee('Belum ada data tren.');
        $this->assertSame(0, $response->viewData('current')['totals']['shipping_ratio']);
        $this->assertSame('2026-11-24', $response->viewData('previousFrom')->toDateString());
        $this->getJson(route('plantation-analytics.index', ['from' => '2026-12-07', 'to' => '2026-12-01']))->assertUnprocessable()->assertJsonValidationErrors('to');
        $this->getJson(route('plantation-analytics.index', ['from' => '2020-01-01', 'to' => '2026-12-01']))->assertUnprocessable()->assertJsonValidationErrors('to');
    }
}
