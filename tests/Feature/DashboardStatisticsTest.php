<?php

namespace Tests\Feature;

use App\Models\FinancialTransaction;
use App\Models\Harvest;
use App\Models\HarvestSale;
use App\Models\SalePayment;
use App\Models\TransactionCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardStatisticsTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_counts_unshipped_stock_and_unpaid_invoice_balances(): void
    {
        $owner = User::factory()->create(['is_super_admin' => true]);
        $harvest = Harvest::factory()->create(['weight_kg' => '1000.50']);
        $sale = HarvestSale::factory()->create(['harvest_id' => $harvest->id, 'quantity_kg' => '200.25', 'total_amount' => 500000, 'shipped_at' => now()]);
        HarvestSale::factory()->create(['harvest_id' => $harvest->id, 'quantity_kg' => '100.00', 'total_amount' => 250000]);
        SalePayment::factory()->create(['harvest_sale_id' => $sale->id, 'amount' => 200000]);

        $this->actingAs($owner)->get(route('dashboard'))->assertOk()
            ->assertSee('800,25 kg')->assertSee('Rp550.000')
            ->assertSee($harvest->worker->name)->assertSee('Rp750.000')
            ->assertDontSee('Aksi cepat');
    }

    public function test_monthly_table_excludes_harvests_from_previous_month(): void
    {
        $owner = User::factory()->create(['is_super_admin' => true]);
        $previous = Harvest::factory()->create(['harvested_on' => today()->startOfMonth()->subDay()]);

        $this->actingAs($owner)->get(route('dashboard'))->assertOk()
            ->assertDontSee($previous->worker->name)
            ->assertSee('Belum ada panen pada bulan ini.');
    }

    public function test_dashboard_does_not_expose_statistics_without_source_menu_permissions(): void
    {
        $account = User::factory()->create(['user_type' => 'admin', 'permissions' => ['dashboard' => ['read' => true]]]);

        $this->actingAs($account)->get(route('dashboard'))->assertOk()
            ->assertDontSee('Stok belum dikirim')->assertDontSee('Piutang penjualan (belum cair)')
            ->assertDontSee('Rincian Bagi hasil');
    }

    public function test_supervisor_statistics_only_include_their_own_harvests_and_sales(): void
    {
        $own = Harvest::factory()->create(['weight_kg' => '300.00']);
        $foreign = HarvestSale::factory()->create();
        $account = User::factory()->create(['user_type' => 'pengawas', 'supervisor_id' => $own->supervisor_id,
            'permissions' => ['dashboard' => ['read' => true], 'harvests' => ['read' => true], 'harvest_sales' => ['read' => true]]]);

        $this->actingAs($account)->get(route('dashboard'))->assertOk()
            ->assertSee('300,00 kg')->assertSee('Rp0')
            ->assertSee($own->worker->name)->assertDontSee($foreign->harvest->worker->name);
    }

    public function test_worker_share_uses_unpaid_sales_minus_monthly_fertilizer_and_confirmed_shipping(): void
    {
        $owner = User::factory()->create(['is_super_admin' => true]);
        $sale = HarvestSale::factory()->create(['quantity_kg' => '100.00', 'total_amount' => 250000]);
        $category = TransactionCategory::factory()->create(['name' => 'Pembelian Pupuk', 'type' => 'expense']);
        FinancialTransaction::factory()->create(['plot_id' => $sale->harvest->plot_id, 'transaction_category_id' => $category->id, 'amount' => 50000]);
        FinancialTransaction::factory()->create(['plot_id' => $sale->harvest->plot_id, 'transaction_category_id' => $category->id, 'amount' => 90000, 'transaction_date' => today()->startOfMonth()->subDay()]);
        $this->actingAs($owner)->patchJson(route('harvest-sales.shipping', $sale), ['is_shipped' => true])->assertOk();

        $response = $this->get(route('dashboard'));

        $response->assertOk()->assertSee('Biaya pupuk')->assertSee('Rp87.500');
        $row = $response->viewData('workerShares')->first();
        $this->assertSame(50000, $row['fertilizer']);
        $this->assertSame(25000, $row['shipping']);
        $this->assertSame(87500, $row['share']);
        SalePayment::factory()->create(['harvest_sale_id' => $sale->id, 'amount' => 250000]);
        $this->get(route('dashboard'))->assertOk()->assertSee('Rp87.500');
    }

    public function test_fertilizer_is_allocated_once_by_harvest_weight_per_plot(): void
    {
        $owner = User::factory()->create(['is_super_admin' => true]);
        $this->travelTo(now()->day(25));
        $first = Harvest::factory()->create(['weight_kg' => '100.00', 'harvested_on' => today()->startOfMonth()]);
        $second = Harvest::factory()->create(['plot_id' => $first->plot_id, 'weight_kg' => '300.00', 'harvested_on' => today()->startOfMonth()->addDays(20)]);
        $category = TransactionCategory::factory()->create(['name' => 'Pembelian Pupuk', 'type' => 'expense']);
        FinancialTransaction::factory()->create(['plot_id' => $first->plot_id, 'transaction_category_id' => $category->id, 'amount' => 100001]);
        HarvestSale::factory()->create(['harvest_id' => $first->id, 'total_amount' => 200000]);
        HarvestSale::factory()->create(['harvest_id' => $second->id, 'total_amount' => 400000]);

        $response = $this->actingAs($owner)->get(route('dashboard'));

        $response->assertOk();
        $rows = $response->viewData('workerShares');
        $this->assertSame(100001, $rows->sum('fertilizer'));
        $this->assertSame(25000, $rows->get($first->worker_id)['fertilizer']);
        $this->assertSame(75001, $rows->get($second->worker_id)['fertilizer']);
    }

    public function test_fertilizer_from_another_supervisor_is_excluded_and_negative_net_has_zero_share(): void
    {
        $own = Harvest::factory()->create();
        $category = TransactionCategory::factory()->create(['name' => 'Pembelian Pupuk', 'type' => 'expense']);
        FinancialTransaction::factory()->create(['plot_id' => $own->plot_id, 'supervisor_id' => $own->supervisor_id, 'transaction_category_id' => $category->id, 'amount' => 10000]);
        FinancialTransaction::factory()->create(['plot_id' => $own->plot_id, 'supervisor_id' => null, 'transaction_category_id' => $category->id, 'amount' => 90000]);
        $account = User::factory()->create(['user_type' => 'pengawas', 'supervisor_id' => $own->supervisor_id,
            'permissions' => ['dashboard' => ['read' => true], 'harvests' => ['read' => true], 'harvest_sales' => ['read' => true]]]);

        $response = $this->actingAs($account)->get(route('dashboard'));

        $response->assertOk();
        $row = $response->viewData('workerShares')->first();
        $this->assertSame(10000, $row['fertilizer']);
        $this->assertSame(0, $row['share']);
    }

    public function test_dashboard_shows_date_first_plot_names_and_readable_transaction_details_in_modal(): void
    {
        $owner = User::factory()->create(['is_super_admin' => true]);
        $sale = HarvestSale::factory()->create(['notes' => '<script>secretNote()</script>', 'buyer_name' => 'Pembeli Detail']);
        $payment = SalePayment::factory()->create(['harvest_sale_id' => $sale->id, 'amount' => 10000, 'reference' => 'TERMIN-DETAIL']);
        $category = TransactionCategory::factory()->create(['name' => 'Pembelian Pupuk', 'type' => 'expense']);
        FinancialTransaction::factory()->create(['plot_id' => $sale->harvest->plot_id, 'transaction_category_id' => $category->id, 'description' => 'Pupuk rincian bidang', 'amount' => 5000]);

        $response = $this->actingAs($owner)->get(route('dashboard'));

        $response->assertOk()->assertSeeInOrder(['<th>Tgl panen</th>', '<th>Nama / Bidang</th>'], false)
            ->assertSee('data-target="#share-detail-'.$sale->harvest->worker_id.'"', false)
            ->assertSee($sale->harvest->plot->name)->assertSee($sale->harvest->plot->estate->location)
            ->assertSee('Ringkasan perhitungan')->assertSee($sale->invoice_number)->assertSee('Pembeli Detail')
            ->assertSee('TERMIN-DETAIL')->assertSee('Pupuk rincian bidang')
            ->assertSee($sale->notes)->assertDontSee($sale->notes, false);
    }

    public function test_modal_hides_payment_references_and_expense_details_without_related_permissions(): void
    {
        $sale = HarvestSale::factory()->create();
        SalePayment::factory()->create(['harvest_sale_id' => $sale->id, 'reference' => 'PRIVATE-PAYMENT-REFERENCE']);
        $category = TransactionCategory::factory()->create(['name' => 'Pembelian Pupuk', 'type' => 'expense']);
        FinancialTransaction::factory()->create(['plot_id' => $sale->harvest->plot_id, 'transaction_category_id' => $category->id, 'description' => 'PRIVATE-EXPENSE-NOTE']);
        $account = User::factory()->create(['user_type' => 'admin', 'permissions' => [
            'dashboard' => ['read' => true], 'harvests' => ['read' => true], 'harvest_sales' => ['read' => true],
        ]]);

        $this->actingAs($account)->get(route('dashboard'))->assertOk()
            ->assertSee('Ringkasan perhitungan')->assertDontSee('PRIVATE-PAYMENT-REFERENCE')->assertDontSee('PRIVATE-EXPENSE-NOTE');
    }
}
