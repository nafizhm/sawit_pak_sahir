<?php

namespace Tests\Feature;

use App\Models\Assignment;
use App\Models\Harvest;
use App\Models\HarvestSale;
use App\Models\Plot;
use App\Models\Supervisor;
use App\Models\User;
use App\Models\Worker;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PlantationRevisionFoundationTest extends TestCase
{
    use RefreshDatabase;

    public function test_plot_records_plant_count_and_displays_unknown_legacy_counts(): void
    {
        $this->actingAs(User::factory()->create(['is_super_admin' => true]));
        $legacy = Plot::factory()->create();
        $payload = ['estate_id' => $legacy->estate_id, 'name' => 'Blok Revisi', 'area' => '2.50', 'planting_year' => 2020, 'plant_count' => 350, 'active' => 1];

        $this->postJson(route('master.store', 'bidang'), $payload)->assertOk();

        $plot = Plot::where('name', 'Blok Revisi')->firstOrFail();
        $this->assertSame(350, $plot->plant_count);
        $this->assertNull($legacy->fresh()->plant_count);
        $this->get(route('master.index', 'bidang'))->assertOk()->assertSee('350')->assertSee('Belum diisi');
        $this->patchJson(route('master.update', ['bidang', $plot->id]), array_replace($payload, ['plant_count' => 0]))->assertOk();
        $this->assertDatabaseHas('plots', ['id' => $plot->id, 'plant_count' => 0]);
        $this->get(route('master.edit', ['bidang', $plot->id]))->assertOk()->assertSee('name="plant_count"', false);
    }

    public function test_invalid_plant_counts_are_rejected_without_changing_the_plot(): void
    {
        $this->actingAs(User::factory()->create(['is_super_admin' => true]));
        $plot = Plot::factory()->create(['plant_count' => 100]);
        $payload = ['estate_id' => $plot->estate_id, 'name' => $plot->name, 'area' => $plot->area, 'planting_year' => $plot->planting_year, 'active' => 1];

        foreach ([-1, '1.5', 10000001] as $count) {
            $this->patchJson(route('master.update', ['bidang', $plot->id]), $payload + ['plant_count' => $count])->assertUnprocessable()->assertJsonValidationErrors('plant_count');
        }

        $this->assertDatabaseHas('plots', ['id' => $plot->id, 'plant_count' => 100]);
    }

    public function test_one_worker_can_manage_multiple_blocks_and_filters_follow_assignment_dates(): void
    {
        $this->travelTo(now()->setDate(2026, 12, 13)->midDay());
        $this->actingAs(User::factory()->create(['is_super_admin' => true]));
        $worker = Worker::factory()->create();
        $first = Assignment::factory()->create(['worker_id' => $worker->id, 'starts_on' => '2026-12-01', 'ends_on' => '2026-12-10']);
        $secondPlot = Plot::factory()->create();
        $replacement = Assignment::factory()->create(['plot_id' => $first->plot_id, 'starts_on' => '2026-12-11']);

        $this->postJson(route('master.store', 'penugasan'), ['plot_id' => $secondPlot->id, 'worker_id' => $worker->id, 'starts_on' => '2026-12-01'])->assertOk();

        $this->get(route('master.index', ['master' => 'bidang', 'worker_id' => $worker->id, 'on_date' => '2026-12-10']))->assertOk()
            ->assertViewHas('records', fn ($records) => $records->pluck('id')->sort()->values()->all() === collect([$first->plot_id, $secondPlot->id])->sort()->values()->all());
        $this->get(route('master.index', ['master' => 'bidang', 'worker_id' => $worker->id, 'on_date' => '2026-12-11']))->assertOk()
            ->assertViewHas('records', fn ($records) => $records->pluck('id')->all() === [$secondPlot->id]);
        $this->get(route('master.index', ['master' => 'penugasan', 'on_date' => '2026-12-11', 'worker_id' => $replacement->worker_id]))->assertOk()
            ->assertViewHas('records', fn ($records) => $records->pluck('id')->all() === [$replacement->id]);
        $this->assertDatabaseHas('assignments', ['plot_id' => $secondPlot->id, 'worker_id' => $worker->id]);
    }

    public function test_master_filters_validate_input_and_require_read_access(): void
    {
        $this->get(route('master.index', 'bidang'))->assertRedirect(route('login'));
        $this->actingAs(User::factory()->create(['user_type' => 'pekerja', 'permissions' => []]));
        $this->getJson(route('master.index', 'bidang'))->assertForbidden();
        $this->actingAs(User::factory()->create(['is_super_admin' => true]));
        $this->getJson(route('master.index', ['master' => 'bidang', 'on_date' => 'invalid']))->assertUnprocessable()->assertJsonValidationErrors('on_date');
        $this->getJson(route('master.index', ['master' => 'penugasan', 'worker_id' => 99999]))->assertUnprocessable()->assertJsonValidationErrors('worker_id');
    }

    public function test_harvest_form_exposes_worker_and_assignment_dates_for_block_selection(): void
    {
        $this->travelTo(now()->setDate(2026, 12, 13)->midDay());
        $this->actingAs(User::factory()->create(['is_super_admin' => true]));
        $assignment = Assignment::factory()->create(['starts_on' => '2026-12-01', 'ends_on' => '2026-12-31', 'supervisor_id' => Supervisor::factory()]);

        $this->get(route('harvests.create'))->assertOk()->assertSee('data-harvest-worker', false)
            ->assertSee('data-worker-id="'.$assignment->worker_id.'"', false)
            ->assertSee('data-starts-on="2026-12-01"', false)->assertSee('data-ends-on="2026-12-31"', false);
    }

    public function test_reassigning_a_plot_preserves_the_original_harvest_worker(): void
    {
        $this->travelTo(now()->setDate(2026, 12, 13)->midDay());
        $this->actingAs(User::factory()->create(['is_super_admin' => true]));
        $old = Assignment::factory()->create(['starts_on' => '2026-11-01', 'ends_on' => '2026-12-10', 'supervisor_id' => Supervisor::factory()]);
        $harvest = Harvest::factory()->create(['assignment_id' => $old->id, 'harvested_on' => '2026-12-01']);
        $worker = Worker::factory()->create();

        $this->postJson(route('master.store', 'penugasan'), ['plot_id' => $old->plot_id, 'worker_id' => $worker->id, 'starts_on' => '2026-12-11'])->assertOk();

        $this->assertDatabaseHas('harvests', ['id' => $harvest->id, 'assignment_id' => $old->id, 'worker_id' => $old->worker_id]);
        $this->get(route('master.index', ['master' => 'bidang', 'on_date' => '2026-12-11']))->assertOk()->assertSee($worker->name);
    }

    public function test_upgrade_marks_existing_sales_as_legacy_without_recalculating_history(): void
    {
        $migration = require database_path('migrations/2026_12_13_093144_add_calculation_version_to_harvest_sales_table.php');
        $migration->down();
        $sale = HarvestSale::factory()->create(['total_amount' => 123456]);
        $before = (array) DB::table('harvest_sales')->find($sale->id);

        $migration->up();

        $after = (array) DB::table('harvest_sales')->find($sale->id);
        $this->assertSame('legacy_monthly', $after['calculation_version']);
        unset($after['calculation_version']);
        $this->assertSame($before, $after);
        $newSale = HarvestSale::factory()->create();
        $this->assertDatabaseHas('harvest_sales', ['id' => $newSale->id, 'calculation_version' => 'legacy_monthly']);
    }
}
