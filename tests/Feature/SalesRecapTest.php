<?php

namespace Tests\Feature;

use App\Models\HarvestSale;
use App\Models\User;
use App\Models\WorkerShareSlip;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

class SalesRecapTest extends TestCase
{
    use RefreshDatabase;

    public function test_recap_combines_sales_and_filters_search_period_and_worker_with_full_result_totals(): void
    {
        $owner = User::factory()->create(['is_super_admin' => true]);
        $first = HarvestSale::factory()->create([
            'created_at' => '2026-12-10 08:00:00', 'sale_date' => '2026-12-01', 'buyer_name' => 'PKS Utama',
            'quantity_kg' => '100.00', 'unit_price' => 2000, 'total_amount' => 200000, 'shipping_rate' => 300,
        ]);
        $second = HarvestSale::factory()->create([
            'created_at' => '2026-12-12 08:00:00', 'sale_date' => '2026-11-30', 'buyer_name' => 'Agen Barat',
            'quantity_kg' => '50.00', 'unit_price' => 2500, 'total_amount' => 125000, 'shipping_rate' => 250,
        ]);
        WorkerShareSlip::factory()->create(['harvest_sale_id' => $first->id, 'active_sale_id' => $first->id]);

        $response = $this->actingAs($owner)->get(route('sales-recap.index'))->assertOk()
            ->assertSee('Laporan Rekap Semua Penjualan')->assertSee('PKS Utama')->assertSee('Agen Barat')
            ->assertSee('Detail slip')->assertSee('Slip individual tidak tersedia');
        $this->assertSame([$second->id, $first->id], $response->viewData('sales')->getCollection()->pluck('id')->all());
        $this->assertSame(150.0, $response->viewData('totals')['quantity']);
        $this->assertSame(325000, $response->viewData('totals')['gross']);
        $this->assertSame(42500, $response->viewData('totals')['shipping']);

        $filtered = $this->get(route('sales-recap.index', ['from' => '2026-12-01', 'to' => '2026-12-31', 'search' => 'utama']))
            ->assertOk()->assertSee('PKS Utama')->assertDontSee('Agen Barat');
        $this->assertSame(1, $filtered->viewData('sales')->total());
        $this->assertSame(200000, $filtered->viewData('totals')['gross']);
    }

    public function test_recap_scopes_supervisors_and_requires_sales_read_permission(): void
    {
        $visible = HarvestSale::factory()->create();
        $hidden = HarvestSale::factory()->create();
        $account = User::factory()->create([
            'user_type' => 'pengawas', 'supervisor_id' => $visible->harvest->supervisor_id,
            'permissions' => ['harvest_sales' => ['read' => true]],
        ]);
        $response = $this->actingAs($account)->get(route('sales-recap.index'))->assertOk()
            ->assertSee($visible->invoice_number)->assertDontSee($hidden->invoice_number);
        $this->assertSame([$visible->id], $response->viewData('sales')->getCollection()->pluck('id')->all());

        $reader = User::factory()->create(['user_type' => 'admin', 'permissions' => []]);
        $this->actingAs($reader)->get(route('sales-recap.index'))->assertForbidden();
        $this->get(route('sales-recap.export', 'xlsx'))->assertForbidden();
    }

    public function test_exports_include_recap_totals_and_are_real_pdf_and_xlsx_files(): void
    {
        $this->actingAs(User::factory()->create(['is_super_admin' => true]));
        HarvestSale::factory()->create(['buyer_name' => '=HYPERLINK("https://example.invalid")']);

        $excel = $this->get(route('sales-recap.export', 'xlsx'))->assertOk()
            ->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet')->streamedContent();
        $this->assertStringStartsWith('PK', $excel);
        $path = tempnam(sys_get_temp_dir(), 'sales-recap-');
        file_put_contents($path, $excel);
        try {
            $workbook = IOFactory::load($path);
            $sheet = $workbook->getActiveSheet();
            $this->assertSame('TOTAL', $sheet->getCell('A3')->getValue());
            $this->assertSame('=SUM(F2:F2)', $sheet->getCell('F3')->getValue());
            $this->assertSame('=HYPERLINK("https://example.invalid")', $sheet->getCell('D2')->getValue());
            $this->assertSame('s', $sheet->getCell('D2')->getDataType());
            $this->assertSame('Belum dikirim', $sheet->getCell('K2')->getValue());
            $this->assertSame('Slip individual tidak tersedia', $sheet->getCell('N2')->getValue());
            $workbook->disconnectWorksheets();
        } finally {
            unlink($path);
        }

        $pdf = $this->get(route('sales-recap.export', 'pdf'))->assertOk()
            ->assertHeader('Content-Type', 'application/pdf')->streamedContent();
        $this->assertStringStartsWith('%PDF-', $pdf);
    }

    public function test_invalid_recap_filter_is_rejected(): void
    {
        $this->actingAs(User::factory()->create(['is_super_admin' => true]));

        $this->getJson(route('sales-recap.index', ['from' => '2026-12-20', 'to' => '2026-12-01']))
            ->assertUnprocessable()->assertJsonValidationErrors('to');
    }

    public function test_recap_links_to_transporter_message_for_unshipped_sales_with_a_contact(): void
    {
        $sale = HarvestSale::factory()->create(['transporter_name' => 'Sopir Rekap', 'transporter_phone' => '081234567890']);
        $account = User::factory()->create(['is_super_admin' => true]);

        $this->actingAs($account)->get(route('sales-recap.index'))->assertOk()->assertSee(route('whatsapp.transporter', $sale));
        $this->get(route('whatsapp.transporter', $sale))->assertOk()->assertSee('https://wa.me/6281234567890?text=', false)
            ->assertSee('Sopir Rekap')->assertSee('Belum dikirim');

        $otherSale = HarvestSale::factory()->create();
        $supervisor = User::factory()->create(['user_type' => 'pengawas', 'supervisor_id' => $sale->harvest->supervisor_id, 'permissions' => ['harvest_sales' => ['read' => true], 'whatsapp_sharing' => ['read' => true]]]);
        $this->actingAs($supervisor)->get(route('whatsapp.transporter', $otherSale))->assertNotFound();
    }
}
