<?php

namespace Tests\Feature;

use App\Models\HarvestSale;
use App\Models\HarvestShippingLog;
use App\Models\Supervisor;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ShippingInvoiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_invoice_shows_source_factory_price_and_shipping_snapshot(): void
    {
        $this->actingAs(User::factory()->create(['is_super_admin' => true]));
        $sale = HarvestSale::factory()->create(['shipped_at' => now(), 'unit_price' => 2800, 'transporter_name' => 'Kontak Berubah', 'shipping_rate' => 500]);
        $log = HarvestShippingLog::factory()->create([
            'harvest_sale_id' => $sale->id, 'transporter_name' => 'Sopir Saat Dikirim', 'transporter_phone' => '081234567890',
            'quantity_kg' => '123.45', 'shipping_rate' => 400, 'amount' => 49380,
        ]);

        $this->get(route('harvest-sales.shipping-invoice', $log))->assertOk()
            ->assertSee('Invoice Jasa Angkut')->assertSee($sale->invoice_number)
            ->assertSee($sale->harvest->worker->name)->assertSee($sale->harvest->plot->name)
            ->assertSee('Sopir Saat Dikirim')->assertSee('081234567890')->assertDontSee('Kontak Berubah')
            ->assertSee('Rp2.800/kg')->assertSee('123,45 kg')->assertSee('Rp400/kg')->assertSee('Rp49.380')
            ->assertSee('Dikonfirmasi')->assertSee('Mode Screenshot')
            ->assertSee('bukan bukti pembayaran lunas')->assertViewHas('isCurrentShipment', true);
        $this->get(route('harvest-sales.shipping-log'))->assertOk()
            ->assertSee('href="'.route('harvest-sales.shipping-invoice', $log).'#screenshot"', false)
            ->assertSee('Invoice Jasa Angkut')->assertSee($sale->harvest->plot->name);
    }

    public function test_invoice_marks_cancelled_and_superseded_shipments_as_inactive(): void
    {
        $this->actingAs(User::factory()->create(['is_super_admin' => true]));
        $sale = HarvestSale::factory()->create(['shipped_at' => now()]);
        $old = HarvestShippingLog::factory()->create(['harvest_sale_id' => $sale->id]);
        $cancelled = HarvestShippingLog::factory()->create(['harvest_sale_id' => $sale->id, 'action' => 'cancelled']);
        $current = HarvestShippingLog::factory()->create(['harvest_sale_id' => $sale->id]);

        $this->get(route('harvest-sales.shipping-invoice', $old))->assertOk()
            ->assertSee('Riwayat lama')->assertSee('tidak berlaku sebagai tagihan aktif')->assertViewHas('isCurrentShipment', false);
        $this->get(route('harvest-sales.shipping-invoice', $cancelled))->assertOk()
            ->assertSee('Dibatalkan')->assertViewHas('isCurrentShipment', false);
        $this->get(route('harvest-sales.shipping-invoice', $current))->assertOk()->assertViewHas('isCurrentShipment', true);
        $sale->forceFill(['shipped_at' => null])->save();
        $this->get(route('harvest-sales.shipping-invoice', $current))->assertOk()->assertViewHas('isCurrentShipment', false);
    }

    public function test_invoice_handles_missing_transporter_contact(): void
    {
        $this->actingAs(User::factory()->create(['is_super_admin' => true]));
        $log = HarvestShippingLog::factory()->create(['transporter_name' => null, 'transporter_phone' => null]);

        $this->get(route('harvest-sales.shipping-invoice', $log))->assertOk()->assertSee('Belum diisi');
    }

    public function test_invoice_requires_authentication_permission_and_visible_sale(): void
    {
        $log = HarvestShippingLog::factory()->create();
        $this->get(route('harvest-sales.shipping-invoice', $log))->assertRedirect(route('login'));

        $reader = User::factory()->create(['user_type' => 'admin', 'permissions' => []]);
        $this->actingAs($reader)->get(route('harvest-sales.shipping-invoice', $log))->assertForbidden();

        $otherSupervisor = User::factory()->create(['user_type' => 'pengawas', 'supervisor_id' => Supervisor::factory(), 'permissions' => ['harvest_sales' => ['read' => true]]]);
        $this->actingAs($otherSupervisor)->get(route('harvest-sales.shipping-invoice', $log))->assertNotFound();
        $worker = User::factory()->create(['user_type' => 'pekerja', 'worker_id' => $log->sale->harvest->worker_id, 'permissions' => ['harvest_sales' => ['read' => true]]]);
        $this->actingAs($worker)->get(route('harvest-sales.shipping-invoice', $log))->assertOk();
    }
}
