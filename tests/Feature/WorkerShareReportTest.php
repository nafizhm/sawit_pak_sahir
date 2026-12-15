<?php

namespace Tests\Feature;

use App\Models\SalePayment;
use App\Models\Supervisor;
use App\Models\User;
use App\Models\WorkerSharePayment;
use App\Models\WorkerShareSlip;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

class WorkerShareReportTest extends TestCase
{
    use RefreshDatabase;

    public function test_payouts_are_separate_from_buyer_payments_and_support_partial_reversible_receipts(): void
    {
        $this->actingAs(User::factory()->create(['is_super_admin' => true]));
        $slip = WorkerShareSlip::factory()->create();
        $payload = ['paid_on' => today()->toDateString(), 'amount' => 40000, 'method' => 'cash', 'request_token' => (string) Str::uuid()];

        $this->post(route('worker-shares.pay', $slip), $payload)->assertSessionHasNoErrors();
        $this->post(route('worker-shares.pay', $slip), $payload)->assertSessionHasNoErrors();
        $this->postJson(route('worker-shares.pay', $slip), array_replace($payload, ['amount' => 72501, 'request_token' => (string) Str::uuid()]))->assertUnprocessable()->assertJsonValidationErrors('amount');
        $this->postJson(route('worker-shares.cancel', $slip), ['reason' => 'Koreksi'])->assertUnprocessable()->assertJsonValidationErrors('slip');
        SalePayment::factory()->create(['harvest_sale_id' => $slip->harvest_sale_id, 'amount' => 250000]);
        $this->assertSame('Dibayar Sebagian', $slip->fresh()->status());
        $this->assertSame(72500, $slip->fresh()->balance());
        $this->assertDatabaseCount('worker_share_payments', 1);
        $payment = WorkerSharePayment::firstOrFail();
        $this->post(route('worker-shares.cancel-payment', $payment), ['reason' => 'Salah transfer'])->assertSessionHasNoErrors();
        $this->assertSame(112500, $slip->fresh()->balance());
        $this->assertSame('Belum Dibayar', $slip->fresh()->status());
    }

    public function test_report_is_chronological_and_filters_worker_dates_and_status(): void
    {
        $this->travelTo(now()->setDate(2026, 12, 13)->midDay());
        $this->actingAs(User::factory()->create(['is_super_admin' => true]));
        $later = WorkerShareSlip::factory()->create(['sale_date' => '2026-12-12']);
        $earlier = WorkerShareSlip::factory()->create(['sale_date' => '2026-12-01']);
        WorkerSharePayment::factory()->create(['worker_share_slip_id' => $earlier->id, 'amount' => 112500]);
        $this->get(route('worker-shares.index'))->assertOk()->assertViewHas('allSlips', fn ($rows) => $rows->pluck('id')->all() === [$earlier->id, $later->id]);

        $this->get(route('worker-shares.index', ['worker_id' => $earlier->worker_id, 'status' => 'paid']))->assertOk()->assertViewHas('allSlips', fn ($rows) => $rows->pluck('id')->all() === [$earlier->id]);
        $this->get(route('worker-shares.index', ['from' => '2026-12-10', 'to' => '2026-12-13', 'status' => 'unpaid']))->assertOk()->assertViewHas('allSlips', fn ($rows) => $rows->pluck('id')->all() === [$later->id]);
        $this->getJson(route('worker-shares.index', ['from' => '2026-12-12', 'to' => '2026-12-01']))->assertUnprocessable()->assertJsonValidationErrors('to');
    }

    public function test_print_and_pdf_use_snapshot_and_have_signature_fields(): void
    {
        $this->actingAs(User::factory()->create(['is_super_admin' => true]));
        $slip = WorkerShareSlip::factory()->create(['worker_name' => 'Nama Saat Slip Terbit']);
        $slip->sale->harvest->worker->update(['name' => 'Nama Berubah']);

        $this->get(route('worker-shares.print', $slip))->assertOk()->assertSee('Nama Saat Slip Terbit')->assertDontSee('Nama Berubah')->assertSee('Tanda Tangan Pekerja')->assertSee('112.500');
        $response = $this->get(route('worker-shares.pdf', $slip))->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-', $response->streamedContent());
        $this->get(route('worker-shares.show', $slip))->assertOk()->assertSee('Unduh PDF')->assertSee('Catat Pencairan')
            ->assertSee('kg &times; Rp', false)->assertSee('&minus; Rp', false);
    }

    public function test_excel_is_real_xlsx_and_treats_untrusted_names_as_text(): void
    {
        $this->actingAs(User::factory()->create(['is_super_admin' => true]));
        $slip = WorkerShareSlip::factory()->create(['worker_name' => '=HYPERLINK("https://example.invalid")']);
        $other = WorkerShareSlip::factory()->create(['worker_name' => 'Tidak Dipilih']);

        $response = $this->get(route('worker-shares.export', ['format' => 'xlsx', 'worker_id' => $slip->worker_id]))->assertOk()->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        $content = $response->streamedContent();
        $this->assertStringStartsWith('PK', $content);
        $path = tempnam(sys_get_temp_dir(), 'worker-share-');
        file_put_contents($path, $content);
        try {
            $workbook = IOFactory::load($path);
            $sheet = $workbook->getActiveSheet();
            $this->assertSame($slip->number, $sheet->getCell('B2')->getValue());
            $this->assertSame($slip->worker_name, $sheet->getCell('C2')->getValue());
            $this->assertSame(DataType::TYPE_STRING, $sheet->getCell('C2')->getDataType());
            $this->assertSame(112500, $sheet->getCell('O2')->getValue());
            $this->assertSame('TOTAL AKTIF', $sheet->getCell('A3')->getValue());
            $this->assertSame(3, $sheet->getHighestDataRow());
            $workbook->disconnectWorksheets();
        } finally {
            unlink($path);
        }
    }

    public function test_report_pdf_uses_same_filters_and_cancelled_slips_do_not_inflate_totals(): void
    {
        $this->actingAs(User::factory()->create(['is_super_admin' => true]));
        $active = WorkerShareSlip::factory()->create();
        $cancelled = WorkerShareSlip::factory()->create(['active_sale_id' => null, 'cancelled_at' => now()]);
        $this->get(route('worker-shares.index'))->assertOk()->assertViewHas('allSlips', fn ($rows) => $rows->pluck('id')->all() === [$active->id]);
        $this->get(route('worker-shares.index', ['status' => 'cancelled']))->assertOk()->assertViewHas('allSlips', fn ($rows) => $rows->pluck('id')->all() === [$cancelled->id]);

        $response = $this->get(route('worker-shares.export', ['format' => 'pdf', 'worker_id' => $active->worker_id]))->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-', $response->streamedContent());
    }

    public function test_scope_applies_to_report_print_pdf_excel_and_payouts(): void
    {
        $own = WorkerShareSlip::factory()->create(['worker_name' => 'Slip Sendiri']);
        $other = WorkerShareSlip::factory()->create(['worker_name' => 'Rahasia Pekerja Lain']);
        $account = User::factory()->create(['user_type' => 'pekerja', 'worker_id' => $own->worker_id, 'permissions' => ['worker_shares' => ['read' => true, 'create' => true, 'update' => true]]]);
        $this->actingAs($account)->get(route('worker-shares.index'))->assertOk()->assertSee('Slip Sendiri')->assertDontSee('Rahasia Pekerja Lain');
        foreach (['worker-shares.show', 'worker-shares.print', 'worker-shares.pdf', 'worker-shares.attachment'] as $route) {
            $this->get(route($route, $other))->assertNotFound();
        }
        $this->get(route('worker-shares.export', ['format' => 'xlsx', 'worker_id' => $other->worker_id]))->assertOk();
        $this->postJson(route('worker-shares.pay', $own), [])->assertForbidden();
        $this->postJson(route('worker-shares.cancel', $own), ['reason' => 'Tidak boleh'])->assertForbidden();
        $this->postJson(route('worker-shares.issue', $own->harvest_sale_id), [])->assertForbidden();
        $supervisor = User::factory()->create(['user_type' => 'pengawas', 'supervisor_id' => Supervisor::factory(), 'permissions' => ['worker_shares' => ['read' => true, 'update' => true]]]);
        $this->actingAs($supervisor)->get(route('worker-shares.show', $other))->assertNotFound();
        $this->postJson(route('worker-shares.pay', $other), ['paid_on' => today()->toDateString(), 'amount' => 1, 'method' => 'cash', 'request_token' => (string) Str::uuid()])->assertNotFound();
    }

    public function test_active_slip_protects_sale_and_cancelled_slip_can_be_reissued_with_preview(): void
    {
        $this->actingAs(User::factory()->create(['is_super_admin' => true]));
        $slip = WorkerShareSlip::factory()->create();
        $sale = $slip->sale;
        $payload = ['harvest_id' => $sale->harvest_id, 'buyer_name' => $sale->buyer_name, 'sale_date' => $sale->sale_date->toDateString(), 'pickup_date' => $sale->pickup_date->toDateString(), 'quantity_kg' => $sale->quantity_kg, 'unit_price' => 3000];
        $this->patchJson(route('harvest-sales.update', $sale), $payload)->assertUnprocessable()->assertJsonValidationErrors('sale');
        $this->post(route('worker-shares.cancel', $slip), ['reason' => 'Koreksi harga'])->assertSessionHasNoErrors();
        $this->patchJson(route('harvest-sales.update', $sale), $payload)->assertOk();
        $plan = $this->postJson(route('worker-shares.preview', $sale))->assertOk()->json();

        $this->post(route('worker-shares.issue', $sale), ['request_token' => (string) Str::uuid(), 'preview_token' => $plan['preview_token']])->assertSessionHasNoErrors();

        $replacement = WorkerShareSlip::latest('id')->firstOrFail();
        $this->assertSame(2, $replacement->revision);
        $this->assertSame(300000, $replacement->gross_amount);
        $this->assertSame(250000, $slip->fresh()->gross_amount);
    }

    public function test_report_and_writes_require_authentication_and_explicit_permissions(): void
    {
        $this->get(route('worker-shares.index'))->assertRedirect(route('login'));
        $this->get(route('integrated-harvests.create'))->assertRedirect(route('login'));
        $account = User::factory()->create(['user_type' => 'admin', 'permissions' => []]);
        $this->actingAs($account)->get(route('worker-shares.index'))->assertForbidden();
        $this->get(route('worker-shares.export', 'pdf'))->assertForbidden();
        $this->postJson(route('worker-shares.pay', 1), [])->assertForbidden();
    }
}
