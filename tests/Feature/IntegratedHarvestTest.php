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
        $payload = $this->payload($assignment, ['buyer_id' => $buyer->id, 'buyer_name' => null, 'unit_price' => 3000]);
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

    public function test_existing_harvest_cannot_be_used_as_stock_for_a_new_sale(): void
    {
        $this->actingAs(User::factory()->create(['is_super_admin' => true]));
        $harvest = Harvest::factory()->create(['weight_kg' => '500.00']);
        $payload = $this->payload($harvest->assignment, ['harvest_id' => $harvest->id]);
        $this->postJson(route('integrated-harvests.preview'), $payload)->assertUnprocessable()->assertJsonValidationErrors('harvest_id');
        $this->postJson(route('integrated-harvests.store'), $payload + ['preview_token' => str_repeat('0', 64)])->assertUnprocessable()->assertJsonValidationErrors('harvest_id');
        $this->get(route('integrated-harvests.create'))->assertOk()->assertDontSee('transaction-source')->assertDontSee('name="harvest_id"', false)->assertSee('Berat Timbangan Pembeli');
        $this->assertDatabaseCount('harvest_sales', 0);
        $this->assertSame('500.00', $harvest->fresh()->weight_kg);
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

    public function test_worker_cannot_write_and_supervisor_cannot_select_another_supervisors_assignment(): void
    {
        $assignment = Assignment::factory()->create(['supervisor_id' => Supervisor::factory()]);
        $worker = User::factory()->create(['user_type' => 'pekerja', 'worker_id' => $assignment->worker_id, 'permissions' => ['integrated_harvests' => ['read' => true, 'create' => true]]]);
        $this->actingAs($worker)->get(route('integrated-harvests.create'))->assertForbidden();
        $this->postJson(route('integrated-harvests.preview'), $this->payload($assignment))->assertForbidden();
        $supervisor = User::factory()->create(['user_type' => 'pengawas', 'supervisor_id' => Supervisor::factory(), 'permissions' => ['integrated_harvests' => ['read' => true, 'create' => true]]]);

        $this->actingAs($supervisor)->postJson(route('integrated-harvests.preview'), $this->payload($assignment))->assertNotFound();
        $this->assertDatabaseCount('worker_share_slips', 0);
    }

    public function test_multiple_sales_for_the_same_plot_and_day_use_each_buyers_weighed_quantity(): void
    {
        $this->actingAs(User::factory()->create(['is_super_admin' => true]));
        $existingHarvest = Harvest::factory()->create(['weight_kg' => '1.00']);
        foreach (['125.25', '80.50'] as $quantity) {
            $payload = $this->payload($existingHarvest->assignment, ['quantity_kg' => $quantity]);
            $plan = $this->postJson(route('integrated-harvests.preview'), $payload)->assertOk()->json();
            $this->post(route('integrated-harvests.store'), $payload + ['preview_token' => $plan['preview_token']])->assertSessionHasNoErrors();
        }
        $sales = HarvestSale::orderBy('id')->get();
        $this->assertSame(['125.25', '80.50'], $sales->pluck('quantity_kg')->all());
        $this->assertSame([313125, 201250], $sales->pluck('total_amount')->all());
        foreach ($sales as $sale) {
            $this->assertSame($sale->quantity_kg, $sale->harvest->weight_kg);
            $this->assertSame($sale->harvest->harvested_on->toDateString(), $sale->harvest->period_end->toDateString());
            $this->assertSame($sale->quantity_kg, $sale->activeSlip->quantity_kg);
        }
        $this->assertDatabaseCount('harvests', 3);
        $this->assertDatabaseCount('worker_share_slips', 2);
        $this->assertSame('1.00', $existingHarvest->fresh()->weight_kg);
    }

    public function test_buyer_weight_can_be_corrected_without_a_harvest_stock_limit_after_cancelling_the_slip(): void
    {
        $this->actingAs(User::factory()->create(['is_super_admin' => true]));
        $assignment = Assignment::factory()->create(['supervisor_id' => Supervisor::factory()]);
        $payload = $this->payload($assignment);
        $plan = $this->postJson(route('integrated-harvests.preview'), $payload)->assertOk()->json();
        $this->post(route('integrated-harvests.store'), $payload + ['preview_token' => $plan['preview_token']])->assertSessionHasNoErrors();
        $sale = HarvestSale::firstOrFail();
        $correction = ['harvest_id' => $sale->harvest_id, 'buyer_name' => $sale->buyer_name, 'sale_date' => $payload['sale_date'], 'pickup_date' => $payload['pickup_date'], 'quantity_kg' => '200.50', 'unit_price' => 2500];
        $this->patchJson(route('harvest-sales.update', $sale), $correction)->assertUnprocessable()->assertJsonValidationErrors('sale');
        $this->post(route('worker-shares.cancel', $sale->activeSlip), ['reason' => 'Koreksi timbangan pembeli'])->assertSessionHasNoErrors();
        $this->patchJson(route('harvest-sales.update', $sale), $correction)->assertOk();
        $this->assertSame('200.50', $sale->fresh()->quantity_kg);
        $this->assertSame('200.50', $sale->harvest->fresh()->weight_kg);
        $this->assertSame(501250, $sale->fresh()->total_amount);
        $this->assertDatabaseCount('harvests', 1);
    }

    public function test_manual_price_is_required_and_pickup_date_follows_sale_date(): void
    {
        $this->actingAs(User::factory()->create(['is_super_admin' => true]));
        $assignment = Assignment::factory()->create(['supervisor_id' => Supervisor::factory()]);
        $buyer = Buyer::factory()->create();
        BuyerPrice::factory()->create(['buyer_id' => $buyer->id, 'unit_price' => 9999]);
        $payload = $this->payload($assignment, ['buyer_id' => $buyer->id, 'unit_price' => null]);
        unset($payload['pickup_date']);
        $this->postJson(route('integrated-harvests.preview'), $payload)->assertUnprocessable()->assertJsonValidationErrors('unit_price');
        $payload['unit_price'] = 2500;
        $plan = $this->postJson(route('integrated-harvests.preview'), $payload)->assertOk()->json();
        $this->post(route('integrated-harvests.store'), $payload + ['preview_token' => $plan['preview_token']])->assertSessionHasNoErrors();
        $sale = HarvestSale::firstOrFail();
        $this->assertSame($payload['sale_date'], $sale->pickup_date->toDateString());
        $this->assertSame(2500, $sale->unit_price);
        $this->assertSame(250000, $sale->total_amount);
        $this->get(route('integrated-harvests.create'))->assertOk()->assertDontSee('name="pickup_date"', false)->assertDontSee('data-use-reference', false);
    }

    /** @param array<string, mixed> $overrides
     * @return array<string, mixed>
     */
    private function payload(Assignment $assignment, array $overrides = []): array
    {
        return array_replace(['assignment_id' => $assignment->id, 'harvested_on' => today()->toDateString(), 'sale_date' => today()->toDateString(), 'pickup_date' => today()->toDateString(), 'quantity_kg' => '100.00', 'buyer_name' => 'PKS Baru', 'unit_price' => 2500, 'shipping_rate' => 250, 'request_token' => (string) Str::uuid()], $overrides);
    }
}
