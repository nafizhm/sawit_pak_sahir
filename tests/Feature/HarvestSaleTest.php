<?php

namespace Tests\Feature;

use App\Models\FinancialTransaction;
use App\Models\Harvest;
use App\Models\HarvestSale;
use App\Models\SalePayment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HarvestSaleTest extends TestCase
{
    use RefreshDatabase;

    public function test_sales_draw_partial_harvest_stock_and_can_be_edited_and_deleted_before_payment(): void
    {
        $this->owner();
        $harvest = Harvest::factory()->create(['weight_kg' => '1000.00']);
        $this->get(route('harvest-sales.index'))->assertOk()->assertSee('Penjualan Hasil Panen');
        $this->get(route('harvest-sales.create'))->assertRedirect(route('integrated-harvests.create'));
        $this->historicalSale($harvest);
        $sale = HarvestSale::firstOrFail();
        $this->assertSame(1000000, $sale->total_amount);
        $this->assertStringStartsWith('INV-', $sale->invoice_number);
        $this->assertSame('Belum Dibayar', $sale->paymentStatus());
        $this->assertSame(60000, $harvest->availableHundredths());
        $this->get(route('harvest-sales.edit', $sale->id))->assertOk()->assertSee('Edit Penjualan');
        $this->patchJson(route('harvest-sales.update', $sale->id), $this->salePayload($harvest, ['quantity_kg' => '500.00']))->assertOk();
        $this->assertSame(1250000, $sale->fresh()->total_amount);
        $this->assertSame(50000, $harvest->availableHundredths());
        $this->assertSame($sale->invoice_number, $sale->fresh()->invoice_number);
        $this->deleteJson(route('harvest-sales.destroy', $sale->id))->assertOk();
        $this->assertSame(100000, $harvest->availableHundredths());
    }

    public function test_stock_cannot_be_oversold_and_sold_harvest_cannot_be_deleted_or_reduced_below_sales(): void
    {
        $this->owner();
        $harvest = Harvest::factory()->create(['weight_kg' => '1000.00']);
        $this->historicalSale($harvest, ['quantity_kg' => '700.00']);
        $first = HarvestSale::firstOrFail();
        $this->patchJson(route('harvest-sales.update', $first->id), $this->salePayload($harvest, ['quantity_kg' => '1000.01']))->assertUnprocessable()->assertJsonValidationErrors('quantity_kg');
        $this->historicalSale($harvest, ['quantity_kg' => '300.00']);
        $this->patchJson(route('harvest-sales.update', $first->id), $this->salePayload($harvest, ['quantity_kg' => '800.00']))->assertUnprocessable()->assertJsonValidationErrors('quantity_kg');
        $this->assertSame(0, $harvest->availableHundredths());
        $this->deleteJson(route('harvests.destroy', $harvest->id))->assertUnprocessable();
        $this->patchJson(route('harvests.update', $harvest->id), ['assignment_id' => $harvest->assignment_id, 'harvested_on' => today()->toDateString(), 'weight_kg' => '999.99'])->assertUnprocessable()->assertJsonValidationErrors('weight_kg');
    }

    public function test_multiple_installments_update_status_and_create_one_income_record_per_payment(): void
    {
        $this->owner();
        $sale = $this->createSale();
        $this->get(route('sale-payments.create', $sale->id))->assertOk()->assertSee('Tambah Pembayaran / Termin');
        $this->postJson(route('sale-payments.store', $sale->id), $this->paymentPayload(300000))->assertOk();
        $this->assertSame('Dibayar Sebagian', $sale->fresh()->paymentStatus());
        $this->assertSame(700000, $sale->fresh()->balance());
        $this->postJson(route('sale-payments.store', $sale->id), $this->paymentPayload(700000))->assertOk();
        $this->assertSame('Lunas', $sale->fresh()->paymentStatus());
        $this->assertSame(0, $sale->fresh()->balance());
        $this->assertDatabaseCount('sale_payments', 2);
        $this->assertDatabaseCount('financial_transactions', 2);
        $this->assertSame(1000000, (int) FinancialTransaction::sum('amount'));
        $this->get(route('finance.transactions.index'))->assertOk()->assertViewHas('income', 1000000);
        $this->get(route('harvest-sales.show', $sale->id))->assertOk()->assertSee('Lunas')->assertSee('300.000')->assertSee('700.000');
        $this->postJson(route('sale-payments.store', $sale->id), $this->paymentPayload(1))->assertUnprocessable()->assertJsonValidationErrors('amount');
    }

    public function test_payment_corrections_and_deletion_update_the_ledger_and_reopen_outstanding_balance(): void
    {
        $this->owner();
        $sale = $this->createSale();
        $this->postJson(route('sale-payments.store', $sale->id), $this->paymentPayload(1000000))->assertOk();
        $payment = SalePayment::firstOrFail();
        $this->get(route('sale-payments.edit', [$sale->id, $payment->id]))->assertOk();
        $this->patchJson(route('sale-payments.update', [$sale->id, $payment->id]), $this->paymentPayload(400000))->assertOk();
        $this->assertDatabaseHas('financial_transactions', ['id' => $payment->financial_transaction_id, 'amount' => 400000]);
        $this->assertSame(600000, $sale->fresh()->balance());
        $this->deleteJson(route('harvest-sales.destroy', $sale->id))->assertUnprocessable();
        $this->deleteJson(route('sale-payments.destroy', [$sale->id, $payment->id]))->assertOk();
        $this->assertDatabaseMissing('financial_transactions', ['id' => $payment->financial_transaction_id]);
        $this->assertDatabaseMissing('sale_payments', ['id' => $payment->id]);
        $this->assertSame('Belum Dibayar', $sale->fresh()->paymentStatus());
    }

    public function test_overpayments_and_reducing_invoice_below_received_payments_are_rejected(): void
    {
        $this->owner();
        $sale = $this->createSale();
        $this->postJson(route('sale-payments.store', $sale->id), $this->paymentPayload(600000))->assertOk();
        $this->postJson(route('sale-payments.store', $sale->id), $this->paymentPayload(400001))->assertUnprocessable()->assertJsonValidationErrors('amount');
        $this->patchJson(route('harvest-sales.update', $sale->id), $this->salePayload($sale->harvest, ['quantity_kg' => '100.00']))->assertUnprocessable()->assertJsonValidationErrors('unit_price');
        $this->assertSame(1000000, $sale->fresh()->total_amount);
        $this->assertDatabaseCount('sale_payments', 1);
    }

    public function test_payment_ledger_entries_cannot_be_edited_or_deleted_from_general_finance(): void
    {
        $this->owner();
        $sale = $this->createSale();
        $this->postJson(route('sale-payments.store', $sale->id), $this->paymentPayload(400000))->assertOk();
        $payment = SalePayment::firstOrFail();
        $ledger = $payment->transaction;
        $this->deleteJson(route('finance.transactions.destroy', $ledger))->assertUnprocessable();
        $this->patchJson(route('finance.transactions.update', $ledger), ['transaction_type' => 'income', 'transaction_category_id' => $ledger->transaction_category_id, 'transaction_date' => today()->toDateString(), 'amount' => 1, 'description' => 'Tamper'])->assertUnprocessable();
        $this->assertSame(400000, $ledger->fresh()->amount);
        $this->assertSame(600000, $sale->fresh()->balance());
    }

    public function test_invoice_print_view_contains_source_goods_installments_and_escaped_buyer_details(): void
    {
        $this->owner();
        $sale = $this->createSale(['buyer_name' => '<script>alert(1)</script>', 'notes' => '<b>Catatan</b>']);
        $this->postJson(route('sale-payments.store', $sale->id), $this->paymentPayload(200000))->assertOk();
        $this->get(route('harvest-sales.invoice', $sale->id))->assertOk()->assertSee($sale->invoice_number)->assertSee('Cetak / Simpan PDF')
            ->assertSee($sale->harvest->plot->name)->assertSee('Dibayar Sebagian')->assertSee('800.000')->assertSee('Riwayat Pembayaran / Termin')
            ->assertSee($sale->buyer_name)->assertDontSee($sale->buyer_name, false)->assertDontSee($sale->notes, false);
    }

    public function test_supervisors_cannot_access_other_supervisors_sales_invoices_or_payments(): void
    {
        $own = Harvest::factory()->create();
        $foreign = HarvestSale::factory()->create();
        $account = User::factory()->create(['user_type' => 'pengawas', 'supervisor_id' => $own->supervisor_id, 'permissions' => $this->permissions()]);
        $this->actingAs($account);
        $this->historicalSale($own);
        $sale = HarvestSale::whereHarvestId($own->id)->firstOrFail();
        $this->get(route('harvest-sales.index'))->assertOk()->assertSee($sale->invoice_number)->assertDontSee($foreign->invoice_number);
        $this->get(route('harvest-sales.invoice', $foreign->id))->assertNotFound();
        $this->get(route('harvest-sales.show', $foreign->id))->assertNotFound();
        $this->patchJson(route('harvest-sales.update', $foreign->id), $this->salePayload($own))->assertNotFound();
        $this->postJson(route('sale-payments.store', $foreign->id), $this->paymentPayload(1))->assertNotFound();
        $this->postJson(route('harvest-sales.store'), $this->salePayload($foreign->harvest))->assertUnprocessable()->assertJsonValidationErrors('sale');
        $this->get(route('sale-payments.create', $sale->id))->assertOk();
    }

    public function test_payment_permissions_are_separate_from_sales_and_read_only_users_cannot_write(): void
    {
        $sale = HarvestSale::factory()->create();
        $this->get(route('harvest-sales.index'))->assertRedirect(route('login'));
        $account = User::factory()->create(['user_type' => 'admin', 'permissions' => ['harvest_sales' => ['read' => true]]]);
        $this->actingAs($account)->get(route('harvest-sales.show', $sale->id))->assertOk()->assertDontSee('Tambah Pembayaran');
        $this->get(route('harvest-sales.create'))->assertForbidden();
        $this->postJson(route('harvest-sales.store'), $this->salePayload($sale->harvest))->assertForbidden();
        $this->patchJson(route('harvest-sales.update', $sale->id), $this->salePayload($sale->harvest))->assertForbidden();
        $this->deleteJson(route('harvest-sales.destroy', $sale->id))->assertForbidden();
        $this->postJson(route('sale-payments.store', $sale->id), $this->paymentPayload(1))->assertForbidden();
        $payment = SalePayment::factory()->create(['harvest_sale_id' => $sale->id]);
        $this->patchJson(route('sale-payments.update', [$sale->id, $payment->id]), $this->paymentPayload(1))->assertForbidden();
        $this->deleteJson(route('sale-payments.destroy', [$sale->id, $payment->id]))->assertForbidden();
    }

    public function test_invalid_dates_weights_prices_and_payment_dates_are_rejected_and_rounding_is_exact(): void
    {
        $this->owner();
        $harvest = Harvest::factory()->create();
        $sale = $this->historicalSale($harvest);
        foreach ([['quantity_kg' => 0], ['quantity_kg' => '1.234'], ['unit_price' => 0], ['sale_date' => today()->subDay()->toDateString()], ['pickup_date' => today()->subDay()->toDateString()]] as $overrides) {
            $this->patchJson(route('harvest-sales.update', $sale->id), $this->salePayload($harvest, $overrides))->assertUnprocessable();
        }
        $this->patchJson(route('harvest-sales.update', $sale->id), $this->salePayload($harvest, ['quantity_kg' => '12.34', 'unit_price' => 1234]))->assertOk();
        $sale->refresh();
        $this->assertSame(15228, $sale->total_amount);
        $this->postJson(route('sale-payments.store', $sale->id), $this->paymentPayload(0))->assertUnprocessable()->assertJsonValidationErrors('amount');
        $this->postJson(route('sale-payments.store', $sale->id), array_replace($this->paymentPayload(1), ['paid_on' => today()->subDay()->toDateString()]))->assertUnprocessable()->assertJsonValidationErrors('paid_on');
        $this->postJson(route('sale-payments.store', $sale->id), array_replace($this->paymentPayload(1), ['paid_on' => today()->addDay()->toDateString()]))->assertUnprocessable()->assertJsonValidationErrors('paid_on');
    }

    public function test_payment_id_must_belong_to_the_requested_invoice(): void
    {
        $this->owner();
        $sale = $this->createSale();
        $foreign = SalePayment::factory()->create();
        $this->get(route('sale-payments.edit', [$sale->id, $foreign->id]))->assertNotFound();
        $this->patchJson(route('sale-payments.update', [$sale->id, $foreign->id]), $this->paymentPayload(1))->assertNotFound();
        $this->deleteJson(route('sale-payments.destroy', [$sale->id, $foreign->id]))->assertNotFound();
    }

    private function owner(): void
    {
        $this->actingAs(User::factory()->create(['is_super_admin' => true]));
    }

    private function createSale(array $overrides = []): HarvestSale
    {
        $harvest = Harvest::factory()->create();

        return $this->historicalSale($harvest, $overrides);
    }

    /** @param array<string, mixed> $overrides */
    private function historicalSale(Harvest $harvest, array $overrides = []): HarvestSale
    {
        $data = $this->salePayload($harvest, $overrides);

        return HarvestSale::factory()->create($data + ['total_amount' => HarvestSale::calculateTotal($data['quantity_kg'], $data['unit_price'])]);
    }

    /** @return array<string, mixed> */
    private function salePayload(Harvest $harvest, array $overrides = []): array
    {
        return array_replace(['harvest_id' => $harvest->id, 'buyer_name' => 'Pabrik Sawit', 'sale_date' => today()->toDateString(), 'pickup_date' => today()->toDateString(), 'quantity_kg' => '400.00', 'unit_price' => 2500], $overrides);
    }

    /** @return array<string, mixed> */
    private function paymentPayload(int $amount): array
    {
        return ['paid_on' => today()->toDateString(), 'amount' => $amount, 'method' => 'transfer', 'reference' => 'TRANSFER-001'];
    }

    /** @return array<string, array<string, bool>> */
    private function permissions(): array
    {
        $actions = ['read' => true, 'create' => true, 'update' => true, 'delete' => true];

        return ['harvest_sales' => $actions, 'sale_payments' => $actions];
    }
}
