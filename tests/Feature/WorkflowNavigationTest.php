<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\WorkerDebt;
use App\Models\WorkerShareSlip;
use App\PlantationAnalytics;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WorkflowNavigationTest extends TestCase
{
    use RefreshDatabase;

    public function test_old_sales_input_redirects_and_cannot_create_legacy_sales(): void
    {
        $this->actingAs(User::factory()->create(['is_super_admin' => true]));
        $this->get(route('harvest-sales.create'))->assertRedirect(route('integrated-harvests.create'));
        $this->postJson(route('harvest-sales.store'), [])->assertUnprocessable()->assertJsonValidationErrors('sale');
        $this->assertDatabaseCount('harvest_sales', 0);
    }

    public function test_sales_permission_does_not_grant_integrated_input_access(): void
    {
        $this->actingAs(User::factory()->create(['user_type' => 'admin', 'permissions' => ['harvest_sales' => ['read' => true, 'create' => true]]]));
        $this->get(route('harvest-sales.create'))->assertForbidden();
        $this->get(route('harvest-sales.index'))->assertOk()->assertDontSee('aria-label="Transaksi Panen Terpadu"', false);
    }

    public function test_sidebar_follows_workflow_and_selects_only_the_shipping_log(): void
    {
        $this->actingAs(User::factory()->create(['is_super_admin' => true]));
        $response = $this->get(route('harvest-sales.shipping-log'))->assertOk();
        $response->assertDontSee('class="nav-header"', false)->assertDontSee('<p>Panen Tersedia</p>', false);
        $response->assertSeeInOrder(['Rekap Semua Penjualan', 'Dasbor Analisa Kebun', 'Laporan Bagi Hasil', 'Kasbon / Cicilan Pekerja', 'Buku Kas Umum', 'Pengingat', 'Master Data', 'Pengaturan']);
        $response->assertDontSee('RINGKASAN')->assertDontSee('user-panel', false)->assertSee('aria-label="Menu profil"', false);
        $response->assertDontSee('Rekap Skema Lama')->assertDontSee('ARSIP')->assertDontSee('<p>Dashboard</p>', false);
        $response->assertSee('class="nav-link active" href="'.route('harvest-sales.shipping-log').'"', false);
        $response->assertDontSee('class="nav-link active" href="'.route('harvest-sales.index').'"', false);
    }

    public function test_login_and_home_open_sales_recap_even_with_an_old_intended_page(): void
    {
        $owner = User::factory()->create(['is_super_admin' => true, 'username' => 'pemilik', 'password' => 'password123']);
        $this->withSession(['url.intended' => route('plantation-analytics.index')])
            ->post(route('login.store'), ['username' => $owner->username, 'password' => 'password123'])
            ->assertRedirect(route('sales-recap.index'));
        $this->get(route('home'))->assertRedirect(route('sales-recap.index'));
        $this->get(route('sales-recap.index'))->assertOk()->assertSee(route('plantation-analytics.index'))
            ->assertSeeInOrder(['Rekap Semua Penjualan', 'Dasbor Analisa Kebun', 'Laporan Bagi Hasil', 'Pengingat', 'Master Data'])
            ->assertSee('<p>Dasbor Analisa Kebun</p>', false);
    }

    public function test_owner_period_result_deducts_cycle_cost_once_and_can_be_negative(): void
    {
        $owner = User::factory()->create(['is_super_admin' => true]);
        $slip = WorkerShareSlip::factory()->create(['owner_share' => 100000]);
        WorkerDebt::factory()->create(['worker_id' => $slip->worker_id, 'kind' => 'fertilizer', 'issued_on' => today(), 'total_cost' => 400000, 'principal' => 200000]);
        $summary = app(PlantationAnalytics::class)->summarize($owner, today()->startOfMonth()->toDateString(), today()->endOfMonth()->toDateString());
        $this->assertSame(-100000, $summary['totals']['owner_after_cycle_cost']);
    }
}
