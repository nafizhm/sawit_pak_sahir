<?php

namespace Tests\Feature;

use App\Models\Assignment;
use App\Models\Estate;
use App\Models\HarvestSale;
use App\Models\Plot;
use App\Models\Supervisor;
use App\Models\TransactionCategory;
use App\Models\User;
use App\Models\Worker;
use App\Models\WorkerShareSlip;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class IndependentPlotTest extends TestCase
{
    use RefreshDatabase;

    public function test_plot_can_be_created_and_edited_without_any_estates(): void
    {
        $this->actingAs(User::factory()->create(['is_super_admin' => true]));
        $payload = ['name' => 'Bidang Mandiri', 'area' => 2.5, 'plant_count' => 300, 'planting_year' => 2020, 'active' => 1];
        $this->get(route('master.create', 'bidang'))->assertOk()->assertDontSee('name="estate_id"', false)->assertDontSee('lahan aktif');
        $this->get(route('master.create', 'bidang'), ['X-Requested-With' => 'XMLHttpRequest'])->assertOk()->assertDontSee('name="estate_id"', false);
        $this->postJson(route('master.store', 'bidang'), $payload)->assertOk();
        $plot = Plot::firstOrFail();
        $this->assertNull($plot->estate_id);
        $this->assertNotEmpty($plot->code);
        $this->patchJson(route('master.update', ['bidang', $plot]), array_replace($payload, ['name' => 'Bidang Diperbarui']))->assertOk();
        $this->get(route('master.show', ['bidang', $plot]))->assertOk()->assertSee('Bidang Diperbarui')->assertDontSee('Lahan');
        $this->assertDatabaseCount('estates', 0);
    }

    public function test_assignment_harvest_sale_slip_invoice_and_expense_work_without_estates(): void
    {
        $this->actingAs(User::factory()->create(['is_super_admin' => true]));
        $plot = Plot::factory()->create();
        $worker = Worker::factory()->create();
        $supervisor = Supervisor::factory()->create();
        $this->postJson(route('master.store', 'penugasan'), ['plot_id' => $plot->id, 'worker_id' => $worker->id, 'supervisor_id' => $supervisor->id, 'starts_on' => today()->toDateString()])->assertOk();
        $assignment = Assignment::firstOrFail();
        $this->get(route('integrated-harvests.create'))->assertOk()->assertSee($plot->name);
        $payload = ['assignment_id' => $assignment->id, 'harvested_on' => today()->toDateString(), 'sale_date' => today()->toDateString(), 'pickup_date' => today()->toDateString(), 'quantity_kg' => '100.00', 'buyer_name' => 'Pembeli Mandiri', 'unit_price' => 2500, 'shipping_rate' => 250, 'request_token' => (string) Str::uuid()];
        $preview = $this->postJson(route('integrated-harvests.preview'), $payload)->assertOk()->json();
        $this->post(route('integrated-harvests.store'), $payload + ['preview_token' => $preview['preview_token']])->assertSessionHasNoErrors();
        $slip = WorkerShareSlip::firstOrFail();
        $this->assertSame($plot->name, $slip->plot_name);
        $this->assertSame('', $slip->estate_name);
        $sale = HarvestSale::firstOrFail();
        $this->get(route('harvest-sales.invoice', $sale))->assertOk()->assertSee($plot->name);
        $category = TransactionCategory::factory()->create(['type' => 'expense']);
        $this->postJson(route('operating-expenses.store'), ['plot_id' => $plot->id, 'transaction_category_id' => $category->id, 'transaction_date' => today()->toDateString(), 'amount' => 10000, 'description' => 'Perawatan bidang mandiri'])->assertOk();
        $this->assertDatabaseHas('financial_transactions', ['plot_id' => $plot->id, 'amount' => 10000]);
        $this->get(route('operating-expenses.index'))->assertOk()->assertSee($plot->name);
        $this->get(route('dashboard'))->assertOk();
        $this->assertDatabaseCount('estates', 0);
    }

    public function test_legacy_estate_status_does_not_control_plot_assignments(): void
    {
        $this->actingAs(User::factory()->create(['is_super_admin' => true]));
        $estate = Estate::factory()->create(['active' => false, 'name' => 'Lahan Lama Tersembunyi']);
        $plot = Plot::factory()->create(['estate_id' => $estate->id]);
        $this->postJson(route('master.store', 'penugasan'), ['plot_id' => $plot->id, 'worker_id' => Worker::factory()->create()->id, 'starts_on' => today()->toDateString()])->assertOk();
        $this->get(route('master.index', 'bidang'))->assertOk()->assertSee($plot->name)->assertDontSee($estate->name);
        $this->assertDatabaseHas('plots', ['id' => $plot->id, 'estate_id' => $estate->id]);
        $this->get('/master/lahan')->assertNotFound();
        $this->get(route('settings.access.index'))->assertOk()->assertDontSee('Master Data / Lahan');
    }
}
