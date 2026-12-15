<?php

namespace Tests\Feature;

use App\Models\Assignment;
use App\Models\Buyer;
use App\Models\BuyerPrice;
use App\Models\Harvest;
use App\Models\HarvestSale;
use App\Models\Supervisor;
use App\Models\User;
use App\Models\WorkerDebt;
use App\Models\WorkerDebtPayment;
use App\Models\WorkerShareSlip;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class IntegratedHarvestTest extends TestCase
{
    use RefreshDatabase;

    public function test_integrated_form_saves_harvest_sale_slip_and_protected_note_once(): void
    {
        Storage::fake('local');
        $owner = User::factory()->create(['is_super_admin' => true]);
        $this->actingAs($owner);
        $assignment = Assignment::factory()->create(['supervisor_id' => Supervisor::factory()]);
        $buyer = Buyer::factory()->create(['name' => 'PKS Integrasi']);
        BuyerPrice::factory()->create(['buyer_id' => $buyer->id, 'unit_price' => 3000]);
        $payload = $this->payload($assignment, ['buyer_id' => $buyer->id, 'buyer_name' => null, 'unit_price' => null]);
        $this->get(route('integrated-harvests.create'))->assertOk()->assertSee('Tampilkan Simulasi')->assertSee('PKS Integrasi');
        $plan = $this->postJson(route('integrated-harvests.preview'), $payload)->assertOk()->json();
        $payload['preview_token'] = $plan['preview_token'];
        $payload['attachment'] = UploadedFile::fake()->create('nota.pdf', 1, 'application/pdf');

        $this->post(route('integrated-harvests.store'), $payload)->assertSessionHasNoErrors()->assertRedirect();
        $this->post(route('integrated-harvests.store'), $payload)->assertSessionHasNoErrors();

        $slip = WorkerShareSlip::firstOrFail();
        $sale = HarvestSale::firstOrFail();
        $this->assertDatabaseCount('harvests', 1);
        $this->assertDatabaseCount('harvest_sales', 1);
        $this->assertDatabaseCount('worker_share_slips', 1);
        $this->assertSame('installment_v1', $sale->calculation_version);
        $this->assertSame(300000, $sale->total_amount);
        $this->assertSame(137500, $slip->net_payable);
        $this->assertSame($assignment->worker_id, $slip->worker_id);
        Storage::disk('local')->assertExists($sale->attachment_path);
        $this->get(route('worker-shares.attachment', $slip))->assertOk()->assertHeader('Content-Type', 'application/pdf');
    }

    public function test_existing_harvest_can_be_sold_partially_without_creating_another_harvest(): void
    {
        $this->actingAs(User::factory()->create(['is_super_admin' => true]));
        $harvest = Harvest::factory()->create(['weight_kg' => '500.00']);
        $payload = ['harvest_id' => $harvest->id, 'sale_date' => today()->toDateString(), 'pickup_date' => today()->toDateString(), 'quantity_kg' => '100.00', 'buyer_name' => 'Pembeli', 'unit_price' => 2000, 'shipping_rate' => 200, 'request_token' => (string) Str::uuid()];
        $plan = $this->postJson(route('integrated-harvests.preview'), $payload)->assertOk()->json();

        $this->post(route('integrated-harvests.store'), $payload + ['preview_token' => $plan['preview_token']])->assertSessionHasNoErrors();

        $this->assertDatabaseCount('harvests', 1);
        $this->assertSame(40000, $harvest->availableHundredths());
        $this->assertSame(90000, WorkerShareSlip::firstOrFail()->net_payable);
        $this->postJson(route('integrated-harvests.preview'), array_replace($payload, ['quantity_kg' => '401.00']))->assertUnprocessable()->assertJsonValidationErrors('quantity_kg');
    }

    public function test_stale_simulation_rolls_back_new_harvest_sale_and_note(): void
    {
        Storage::fake('local');
        $this->actingAs(User::factory()->create(['is_super_admin' => true]));
        $assignment = Assignment::factory()->create(['supervisor_id' => Supervisor::factory()]);
        $payload = $this->payload($assignment);
        $debt = WorkerDebt::factory()->create(['worker_id' => $assignment->worker_id, 'kind' => 'cash_advance', 'principal' => 20000]);
        $plan = $this->postJson(route('integrated-harvests.preview'), $payload)->assertOk()->json();
        WorkerDebtPayment::factory()->create(['worker_debt_id' => $debt->id, 'amount' => 1000]);
        $payload['attachment'] = UploadedFile::fake()->create('nota.pdf', 1, 'application/pdf');

        $this->post(route('integrated-harvests.store'), $payload + ['preview_token' => $plan['preview_token']], ['Accept' => 'application/json'])->assertUnprocessable()->assertJsonValidationErrors('preview_token');

        $this->assertDatabaseCount('harvests', 0);
        $this->assertDatabaseCount('harvest_sales', 0);
        $this->assertDatabaseCount('worker_share_slips', 0);
        $this->assertSame([], Storage::disk('local')->allFiles());
        $this->assertSame(19000, $debt->balance());
    }

    public function test_invalid_costs_notes_and_assignment_dates_are_refused_without_side_effects(): void
    {
        Storage::fake('local');
        $this->travelTo(now()->setDate(2026, 12, 13)->midDay());
        $this->actingAs(User::factory()->create(['is_super_admin' => true]));
        $assignment = Assignment::factory()->create(['starts_on' => '2026-12-13', 'supervisor_id' => Supervisor::factory()]);
        $payload = $this->payload($assignment);

        $this->postJson(route('integrated-harvests.preview'), array_replace($payload, ['shipping_rate' => 3000]))->assertUnprocessable()->assertJsonValidationErrors('unit_price');
        $this->postJson(route('integrated-harvests.preview'), array_replace($payload, ['harvested_on' => '2026-12-12']))->assertUnprocessable()->assertJsonValidationErrors('assignment_id');
        $this->post(route('integrated-harvests.store'), $payload + ['preview_token' => str_repeat('0', 64), 'attachment' => UploadedFile::fake()->create('bad.html', 1, 'text/html')], ['Accept' => 'application/json'])->assertUnprocessable()->assertJsonValidationErrors('attachment');
        $this->assertDatabaseCount('harvest_sales', 0);
        $this->assertDatabaseCount('harvests', 0);
    }

    public function test_worker_cannot_write_and_supervisor_cannot_select_another_supervisors_harvest(): void
    {
        $assignment = Assignment::factory()->create(['supervisor_id' => Supervisor::factory()]);
        $worker = User::factory()->create(['user_type' => 'pekerja', 'worker_id' => $assignment->worker_id, 'permissions' => ['integrated_harvests' => ['read' => true, 'create' => true]]]);
        $this->actingAs($worker)->get(route('integrated-harvests.create'))->assertForbidden();
        $this->postJson(route('integrated-harvests.preview'), $this->payload($assignment))->assertForbidden();
        $supervisor = User::factory()->create(['user_type' => 'pengawas', 'supervisor_id' => Supervisor::factory(), 'permissions' => ['integrated_harvests' => ['read' => true, 'create' => true]]]);
        $harvest = Harvest::factory()->create();

        $this->actingAs($supervisor)->postJson(route('integrated-harvests.preview'), array_replace($this->payload($assignment), ['harvest_id' => $harvest->id]))->assertNotFound();
        $this->assertDatabaseCount('worker_share_slips', 0);
    }

    public function test_twenty_day_overlap_does_not_leave_sale_or_slip_records(): void
    {
        $this->actingAs(User::factory()->create(['is_super_admin' => true]));
        $harvest = Harvest::factory()->create();
        $payload = $this->payload($harvest->assignment);
        $plan = $this->postJson(route('integrated-harvests.preview'), $payload)->assertOk()->json();

        $this->postJson(route('integrated-harvests.store'), $payload + ['preview_token' => $plan['preview_token']])->assertUnprocessable()->assertJsonValidationErrors('harvested_on');

        $this->assertDatabaseCount('harvests', 1);
        $this->assertDatabaseCount('harvest_sales', 0);
        $this->assertDatabaseCount('worker_share_slips', 0);
    }

    /** @param array<string, mixed> $overrides
     * @return array<string, mixed>
     */
    private function payload(Assignment $assignment, array $overrides = []): array
    {
        return array_replace(['assignment_id' => $assignment->id, 'harvested_on' => today()->toDateString(), 'sale_date' => today()->toDateString(), 'pickup_date' => today()->toDateString(), 'quantity_kg' => '100.00', 'buyer_name' => 'PKS Baru', 'unit_price' => 2500, 'shipping_rate' => 250, 'request_token' => (string) Str::uuid()], $overrides);
    }
}
