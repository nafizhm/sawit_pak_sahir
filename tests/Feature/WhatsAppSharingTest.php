<?php

namespace Tests\Feature;

use App\Models\HarvestShippingLog;
use App\Models\User;
use App\Models\WorkerShareSlip;
use App\WhatsAppMessage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WhatsAppSharingTest extends TestCase
{
    use RefreshDatabase;

    public function test_phone_normalization_and_message_encoding_are_safe(): void
    {
        $this->assertSame('6281234567890', WhatsAppMessage::phone('0812-3456-7890'));
        $this->assertSame('6281234567890', WhatsAppMessage::phone('+62 812 3456 7890'));
        $this->assertNull(WhatsAppMessage::phone('invalid'));
        $this->assertSame('https://wa.me/6281234567890?text=Baris%201%0ABaris%202', WhatsAppMessage::link('081234567890', "Baris 1\nBaris 2"));
    }

    public function test_owner_can_prepare_slip_message_and_pdf_without_publicizing_private_downloads(): void
    {
        $this->actingAs(User::factory()->create(['is_super_admin' => true]));
        $slip = WorkerShareSlip::factory()->create(['worker_name' => '<script>nama()</script>']);
        $slip->sale->harvest->worker->update(['phone' => '081234567890']);

        $this->get(route('whatsapp.slip', $slip))->assertOk()->assertSee('https://wa.me/6281234567890?text=', false)
            ->assertSee($slip->worker_name)->assertDontSee($slip->worker_name, false)->assertSee('Bersih pekerja: Rp112.500')
            ->assertSee('Unduh PDF untuk Dilampirkan')->assertSee('PDF tidak dilampirkan otomatis');
        $this->assertStringNotContainsString('http', WhatsAppMessage::slip($slip));
    }

    public function test_shipment_message_uses_contact_and_cost_snapshot(): void
    {
        $this->actingAs(User::factory()->create(['is_super_admin' => true]));
        $log = HarvestShippingLog::factory()->create(['transporter_name' => 'Sopir Saat Kirim', 'transporter_phone' => '081234567890', 'amount' => 25000]);
        $log->sale->update(['transporter_name' => 'Nama Berubah', 'shipping_rate' => 900]);

        $this->get(route('whatsapp.shipment', $log))->assertOk()->assertSee('Sopir Saat Kirim')->assertDontSee('Nama Berubah')->assertSee('Biaya: Rp25.000');
    }

    public function test_sharing_needs_its_own_permission_and_respects_worker_scope(): void
    {
        $own = WorkerShareSlip::factory()->create();
        $other = WorkerShareSlip::factory()->create();
        $account = User::factory()->create(['user_type' => 'pekerja', 'worker_id' => $own->worker_id, 'permissions' => ['worker_shares' => ['read' => true]]]);
        $this->actingAs($account)->get(route('whatsapp.slip', $own))->assertForbidden();
        $account->forceFill(['permissions' => ['worker_shares' => ['read' => true], 'whatsapp_sharing' => ['read' => true]]])->save();
        $this->actingAs($account->fresh())->get(route('whatsapp.slip', $own))->assertOk();
        $this->get(route('whatsapp.slip', $other))->assertNotFound();
    }
}
