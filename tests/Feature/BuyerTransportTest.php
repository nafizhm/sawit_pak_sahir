<?php

namespace Tests\Feature;

use App\Models\Buyer;
use App\Models\BuyerPrice;
use App\Models\FarmInput;
use App\Models\HarvestSale;
use App\Models\Supervisor;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BuyerTransportTest extends TestCase
{
    use RefreshDatabase;

    public function test_buyer_and_input_masters_support_validated_crud(): void
    {
        $this->actingAs(User::factory()->create(['is_super_admin' => true]));
        $this->postJson(route('master.store', 'pembeli'), ['name' => 'PKS Utama', 'phone' => '081234567890', 'address' => 'Jalan Kebun', 'active' => 1])->assertOk();
        $buyer = Buyer::firstOrFail();
        $this->get(route('master.index', 'pembeli'))->assertOk()->assertSee('PKS Utama');
        $this->get(route('master.create', 'pembeli'), ['X-Requested-With' => 'XMLHttpRequest'])->assertOk()->assertDontSee('name="type"', false);
        $legacy = Buyer::factory()->create(['type' => 'agent']);
        $this->patchJson(route('master.update', ['pembeli', $legacy->id]), ['name' => 'Pembeli Lama', 'active' => 1])->assertOk();
        $this->assertSame('agent', $legacy->fresh()->type);
        $this->get(route('master.edit', ['pembeli', $buyer->id]))->assertOk()->assertDontSee('name="type"', false);
        $this->patchJson(route('master.update', ['pembeli', $buyer->id]), ['name' => 'Agen Utama', 'active' => 1])->assertOk();
        $this->assertDatabaseHas('buyers', ['id' => $buyer->id, 'name' => 'Agen Utama', 'type' => null]);
        $this->postJson(route('master.store', 'pupuk'), ['name' => 'NPK', 'type' => 'fertilizer', 'unit' => 'kg', 'reference_price' => 10000, 'active' => 1])->assertOk();
        $this->get(route('master.index', 'pupuk'))->assertOk()->assertSee('NPK');
        $this->postJson(route('master.store', 'pupuk'), ['name' => 'Tidak valid', 'type' => 'invalid', 'unit' => 'kg', 'reference_price' => -1, 'active' => 1])->assertUnprocessable()->assertJsonValidationErrors(['type', 'reference_price']);
        $this->deleteJson(route('master.destroy', ['pupuk', FarmInput::firstOrFail()->id]))->assertOk();
    }

    public function test_price_history_resolves_by_effective_date_and_blocks_duplicates_and_deletion(): void
    {
        $this->travelTo(now()->setDate(2026, 12, 13)->midDay());
        $this->actingAs(User::factory()->create(['is_super_admin' => true]));
        $buyer = Buyer::factory()->create();
        $payload = ['buyer_id' => $buyer->id, 'effective_on' => '2026-12-01', 'unit_price' => 2000];

        $this->post(route('buyer-prices.store'), $payload)->assertSessionHasNoErrors();
        $this->post(route('buyer-prices.store'), array_replace($payload, ['effective_on' => '2026-12-10', 'unit_price' => 2500]))->assertSessionHasNoErrors();
        $this->postJson(route('buyer-prices.store'), $payload)->assertUnprocessable()->assertJsonValidationErrors('effective_on');

        $this->assertNull($buyer->priceOn('2026-11-30'));
        $this->assertSame(2000, $buyer->priceOn('2026-12-09'));
        $this->assertSame(2500, $buyer->priceOn('2026-12-10'));
        $this->get(route('buyer-prices.index', ['buyer_id' => $buyer->id]))->assertOk()->assertSee('2.500');
        $this->deleteJson(route('master.destroy', ['pembeli', $buyer->id]))->assertUnprocessable();
        $this->assertDatabaseCount('buyer_prices', 2);
    }

    public function test_master_buyer_sets_snapshot_and_price_without_mutating_old_sales(): void
    {
        $this->travelTo(now()->setDate(2026, 12, 13)->midDay());
        $this->actingAs(User::factory()->create(['is_super_admin' => true]));
        $buyer = Buyer::factory()->create(['name' => 'PKS Asli']);
        BuyerPrice::factory()->create(['buyer_id' => $buyer->id, 'effective_on' => '2026-12-01', 'unit_price' => 3000]);
        $existing = HarvestSale::factory()->create();
        $payload = $this->salePayload($existing, ['buyer_id' => $buyer->id, 'buyer_name' => null, 'unit_price' => null]);

        $candidate = HarvestSale::factory()->create(['harvest_id' => $existing->harvest_id]);
        $this->patchJson(route('harvest-sales.update', $candidate), $payload)->assertOk();

        $new = HarvestSale::latest('id')->firstOrFail();
        $this->assertSame(3000, $new->unit_price);
        $this->assertSame('PKS Asli', $new->buyer_name);
        $this->assertSame(300000, $new->total_amount);
        $buyer->update(['name' => 'PKS Berubah']);
        BuyerPrice::factory()->create(['buyer_id' => $buyer->id, 'effective_on' => '2026-12-13', 'unit_price' => 4000]);
        $this->assertSame('PKS Asli', $new->fresh()->buyer_name);
        $this->assertSame(300000, $new->fresh()->total_amount);
        $this->assertSame(250000, $existing->fresh()->total_amount);
        $this->get(route('harvest-sales.edit', $new))->assertOk()->assertSee('name="buyer_id"', false)->assertSee('PKS Asli');
    }

    public function test_manual_price_overrides_reference_and_inactive_buyer_is_rejected(): void
    {
        $this->actingAs(User::factory()->create(['is_super_admin' => true]));
        $buyer = Buyer::factory()->create();
        BuyerPrice::factory()->create(['buyer_id' => $buyer->id, 'unit_price' => 3000]);
        $existing = HarvestSale::factory()->create();

        $this->patchJson(route('harvest-sales.update', $existing), $this->salePayload($existing, ['buyer_id' => $buyer->id, 'unit_price' => 2800]))->assertOk();
        $this->assertSame(2800, HarvestSale::latest('id')->firstOrFail()->unit_price);
        $buyer->update(['active' => false]);
        $other = HarvestSale::factory()->create();
        $this->patchJson(route('harvest-sales.update', $other), $this->salePayload($existing, ['buyer_id' => $buyer->id]))->assertUnprocessable()->assertJsonValidationErrors('buyer_id');
    }

    public function test_shipping_uses_transaction_rate_and_preserves_contact_history_across_reship(): void
    {
        $this->actingAs(User::factory()->create(['is_super_admin' => true]));
        $sale = HarvestSale::factory()->create(['quantity_kg' => '123.45', 'shipping_rate' => 400, 'transporter_name' => 'Sopir Pertama', 'transporter_phone' => '081234567890']);

        $this->patchJson(route('harvest-sales.shipping', $sale), ['is_shipped' => true])->assertOk();
        $this->patchJson(route('harvest-sales.shipping', $sale), ['is_shipped' => true])->assertOk();

        $this->assertSame(49380, $sale->shippingExpense()->firstOrFail()->amount);
        $this->assertDatabaseCount('harvest_shipping_logs', 1);
        $this->patchJson(route('harvest-sales.shipping', $sale), ['is_shipped' => false])->assertOk();
        $sale->update(['shipping_rate' => 500, 'transporter_name' => 'Sopir Kedua']);
        $this->patchJson(route('harvest-sales.shipping', $sale), ['is_shipped' => true])->assertOk();
        $this->assertSame(61725, $sale->shippingExpense()->firstOrFail()->amount);
        $this->assertDatabaseCount('harvest_shipping_logs', 3);
        $this->assertDatabaseHas('harvest_shipping_logs', ['action' => 'shipped', 'transporter_name' => 'Sopir Pertama', 'shipping_rate' => 400, 'amount' => 49380]);
        $this->get(route('harvest-sales.shipping-log'))->assertOk()->assertSee('Sopir Pertama')->assertSee('Sopir Kedua');
    }

    public function test_shipped_sale_blocks_rate_and_contact_edits_until_cancelled(): void
    {
        $this->actingAs(User::factory()->create(['is_super_admin' => true]));
        $sale = HarvestSale::factory()->create(['shipping_rate' => 400]);
        $this->patchJson(route('harvest-sales.shipping', $sale), ['is_shipped' => true])->assertOk();

        $this->patchJson(route('harvest-sales.update', $sale), $this->salePayload($sale, ['shipping_rate' => 500]))->assertUnprocessable()->assertJsonValidationErrors('shipping_rate');
        $this->patchJson(route('harvest-sales.update', $sale), $this->salePayload($sale, ['transporter_phone' => '081234567890']))->assertUnprocessable()->assertJsonValidationErrors('shipping_rate');

        $this->assertSame(400, $sale->fresh()->shipping_rate);
        $this->assertSame(40000, $sale->shippingExpense()->firstOrFail()->amount);
        $this->patchJson(route('harvest-sales.shipping', $sale), ['is_shipped' => false])->assertOk();
        $this->patchJson(route('harvest-sales.update', $sale), $this->salePayload($sale, ['shipping_rate' => 500, 'transporter_name' => 'Pengangkut Baru']))->assertOk();
        $this->assertSame(500, $sale->fresh()->shipping_rate);
        $this->deleteJson(route('harvest-sales.destroy', $sale))->assertUnprocessable()->assertJsonValidationErrors('sale');
    }

    public function test_shipping_log_is_scoped_to_supervisor_and_legacy_rate_is_preserved(): void
    {
        $owner = User::factory()->create(['is_super_admin' => true]);
        $sale = HarvestSale::factory()->create();
        $this->actingAs($owner)->patchJson(route('harvest-sales.shipping', $sale), ['is_shipped' => true])->assertOk();
        $this->assertSame(25000, $sale->shippingExpense()->firstOrFail()->amount);
        $account = User::factory()->create(['user_type' => 'pengawas', 'supervisor_id' => Supervisor::factory(), 'permissions' => ['harvest_sales' => ['read' => true]]]);

        $this->actingAs($account)->get(route('harvest-sales.shipping-log'))->assertOk()->assertViewHas('logs', fn ($logs) => $logs->isEmpty());
    }

    /** @param array<string, mixed> $overrides
     * @return array<string, mixed>
     */
    private function salePayload(HarvestSale $sale, array $overrides = []): array
    {
        return array_replace([
            'harvest_id' => $sale->harvest_id, 'buyer_name' => $sale->buyer_name,
            'sale_date' => $sale->sale_date->toDateString(), 'pickup_date' => $sale->pickup_date->toDateString(),
            'quantity_kg' => '100.00', 'unit_price' => 2500,
        ], $overrides);
    }
}
