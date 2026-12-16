<?php

namespace Tests\Feature;

use App\Models\Assignment;
use App\Models\Plot;
use App\Models\Supervisor;
use App\Models\User;
use App\Models\Worker;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MasterCrudTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_master_menu_uses_datatables_modal_forms_and_supports_ajax_crud(): void
    {
        $this->actingAs(User::factory()->create(['is_super_admin' => true]));
        $plot = Plot::factory()->create();
        $worker = Worker::factory()->create();
        $cases = [
            'bidang' => [Plot::class, ['code' => 'BD-MODAL', 'name' => 'Bidang Modal', 'area' => '2.75', 'planting_year' => 2020, 'active' => 1]],
            'pekerja' => [Worker::class, ['name' => 'Pekerja Modal', 'phone' => '081234567890', 'active' => 1]],
            'pengawas' => [Supervisor::class, ['name' => 'Pengawas Modal', 'phone' => '081234567891', 'active' => 1]],
            'penugasan' => [Assignment::class, ['plot_id' => $plot->id, 'worker_id' => $worker->id, 'starts_on' => today()->toDateString()]],
        ];
        foreach ($cases as $master => [$model, $payload]) {
            $this->get(route('master.index', $master))->assertOk()->assertSee('master-table', false)->assertSee('data-target="#master-modal"', false);
            $this->get(route('master.create', $master), ['X-Requested-With' => 'XMLHttpRequest'])->assertOk()->assertSee('data-master-form', false)->assertDontSee('<html', false);
            $this->postJson(route('master.store', $master), $payload)->assertOk()->assertJsonPath('message', 'Data berhasil disimpan.');
            $record = $model::latest('id')->firstOrFail();
            $this->get(route('master.edit', [$master, $record->id]), ['X-Requested-With' => 'XMLHttpRequest'])->assertOk()->assertSee('data-master-spinner', false);
            $this->patchJson(route('master.update', [$master, $record->id]), $payload + ['notes' => 'Catatan diperbarui'])->assertOk();
            $this->assertDatabaseHas($record->getTable(), ['id' => $record->id, 'notes' => 'Catatan diperbarui']);
            $this->get(route('master.index', $master), ['X-Requested-With' => 'XMLHttpRequest'])->assertOk()->assertDontSee('<html', false);
            $this->deleteJson(route('master.destroy', [$master, $record->id]))->assertOk()->assertJsonPath('message', 'Data berhasil dihapus.');
            $this->assertDatabaseMissing($record->getTable(), ['id' => $record->id]);
        }
    }

    public function test_referenced_plots_workers_and_worker_accounts_cannot_be_deleted(): void
    {
        $this->actingAs(User::factory()->create(['is_super_admin' => true]));
        $assignment = Assignment::factory()->create();
        $linkedWorker = Worker::factory()->create();
        User::factory()->create(['worker_id' => $linkedWorker->id]);
        foreach (['bidang' => $assignment->plot, 'pekerja' => $assignment->worker] as $master => $record) {
            $this->deleteJson(route('master.destroy', [$master, $record->id]))->assertUnprocessable()->assertJsonValidationErrors('record');
            $this->assertDatabaseHas($record->getTable(), ['id' => $record->id]);
        }
        $this->deleteJson(route('master.destroy', ['pekerja', $linkedWorker->id]))->assertUnprocessable()->assertJsonValidationErrors('record');
        $this->assertDatabaseHas('workers', ['id' => $linkedWorker->id]);
    }

    public function test_read_only_users_cannot_open_write_modals_or_delete_any_master_record(): void
    {
        $assignment = Assignment::factory()->create();
        $records = ['bidang' => $assignment->plot, 'pekerja' => $assignment->worker, 'pengawas' => Supervisor::factory()->create(), 'penugasan' => $assignment];
        $permissions = [];
        foreach (array_keys($records) as $master) {
            $permissions['master_'.$master] = ['read' => true];
        }
        $this->get(route('master.index', 'bidang'))->assertRedirect(route('login'));
        $this->actingAs(User::factory()->create(['user_type' => 'pengawas', 'permissions' => $permissions]));
        foreach ($records as $master => $record) {
            $this->get(route('master.index', $master))->assertOk()->assertDontSee('data-master-delete=', false)->assertDontSee('data-url=', false);
            $this->get(route('master.create', $master), ['X-Requested-With' => 'XMLHttpRequest'])->assertForbidden();
            $this->get(route('master.edit', [$master, $record->id]), ['X-Requested-With' => 'XMLHttpRequest'])->assertForbidden();
            $this->postJson(route('master.store', $master), [])->assertForbidden();
            $this->patchJson(route('master.update', [$master, $record->id]), [])->assertForbidden();
            $this->deleteJson(route('master.destroy', [$master, $record->id]))->assertForbidden();
        }
    }

    public function test_delete_requires_its_own_permission_and_does_not_grant_update(): void
    {
        $plot = Plot::factory()->create();
        $this->actingAs(User::factory()->create(['user_type' => 'admin', 'permissions' => ['master_bidang' => ['read' => true, 'delete' => true]]]));
        $this->patchJson(route('master.update', ['bidang', $plot->id]), [])->assertForbidden();
        $this->deleteJson(route('master.destroy', ['bidang', $plot->id]))->assertOk();
        $this->assertDatabaseMissing('plots', ['id' => $plot->id]);
    }

    public function test_modal_validation_preserves_assignment_rules_and_returns_json_errors(): void
    {
        $this->actingAs(User::factory()->create(['is_super_admin' => true]));
        $this->postJson(route('master.store', 'bidang'), [])->assertUnprocessable()->assertJsonValidationErrors('name');
        $assignment = Assignment::factory()->create();
        $otherWorker = Worker::factory()->create();
        $payload = ['plot_id' => $assignment->plot_id, 'worker_id' => $otherWorker->id, 'starts_on' => today()->toDateString()];
        $this->postJson(route('master.store', 'penugasan'), $payload)->assertUnprocessable()->assertJsonValidationErrors('starts_on');
        $this->patchJson(route('master.update', ['penugasan', $assignment->id]), $payload + ['notes' => 'Tetap pekerja awal'])->assertOk();
        $this->assertDatabaseHas('assignments', ['id' => $assignment->id, 'worker_id' => $assignment->worker_id, 'notes' => 'Tetap pekerja awal']);
    }

    public function test_datatables_receive_all_records_and_escape_user_input(): void
    {
        $this->actingAs(User::factory()->create(['is_super_admin' => true]));
        Plot::factory()->count(15)->create();
        $plot = Plot::factory()->create(['name' => '<script>alert(1)</script>']);
        $this->get(route('master.index', 'bidang'))->assertOk()->assertViewHas('records', fn ($records) => $records->count() === 16)
            ->assertSee($plot->name)->assertDontSee($plot->name, false);
        $this->get(route('master.edit', ['bidang', $plot->id]), ['X-Requested-With' => 'XMLHttpRequest'])->assertOk()->assertSee($plot->name)->assertDontSee($plot->name, false);
        $this->deleteJson(route('master.destroy', ['bidang', 9999]))->assertNotFound();
        $this->deleteJson('/admin/master/tidak-ada/1')->assertNotFound();
    }

    public function test_worker_and_supervisor_lists_no_longer_link_to_detail_pages(): void
    {
        $this->actingAs(User::factory()->create(['is_super_admin' => true]));
        foreach (['pekerja' => Worker::factory()->create(), 'pengawas' => Supervisor::factory()->create()] as $master => $record) {
            $this->get(route('master.index', $master))->assertOk()->assertSee($record->name)
                ->assertDontSee('>Detail</a>', false)->assertDontSee('href="'.route('master.show', [$master, $record->id]).'"', false);
        }
    }

    public function test_assignment_supervisor_can_be_selected_updated_and_is_shown_in_the_list(): void
    {
        $this->actingAs(User::factory()->create(['is_super_admin' => true]));
        $supervisor = Supervisor::factory()->create(['name' => 'Pengawas Utama']);
        $replacement = Supervisor::factory()->create(['name' => 'Pengawas Pengganti']);
        $plot = Plot::factory()->create();
        $worker = Worker::factory()->create();
        $payload = ['plot_id' => $plot->id, 'worker_id' => $worker->id, 'supervisor_id' => $supervisor->id, 'starts_on' => today()->toDateString()];
        $this->get(route('master.create', 'penugasan'), ['X-Requested-With' => 'XMLHttpRequest'])->assertOk()->assertSee('name="supervisor_id"', false)->assertSee('Pengawas Utama');
        $this->postJson(route('master.store', 'penugasan'), $payload)->assertOk();
        $assignment = Assignment::firstOrFail();
        $this->assertDatabaseHas('assignments', ['id' => $assignment->id, 'supervisor_id' => $supervisor->id]);
        $this->get(route('master.index', 'penugasan'))->assertOk()->assertSee('Pengawas Utama');
        $this->get(route('master.edit', ['penugasan', $assignment->id]), ['X-Requested-With' => 'XMLHttpRequest'])->assertOk()->assertSee('<select id="supervisor_id"', false);
        $this->patchJson(route('master.update', ['penugasan', $assignment->id]), array_replace($payload, ['supervisor_id' => $replacement->id]))->assertOk();
        $this->assertDatabaseHas('assignments', ['id' => $assignment->id, 'supervisor_id' => $replacement->id]);
        $this->get(route('master.show', ['penugasan', $assignment->id]))->assertOk()->assertSee('Pengawas Pengganti');
        $this->deleteJson(route('master.destroy', ['pengawas', $replacement->id]))->assertUnprocessable()->assertJsonValidationErrors('record');
    }

    public function test_inactive_or_unknown_supervisor_cannot_be_assigned_but_existing_choice_is_preserved(): void
    {
        $this->actingAs(User::factory()->create(['is_super_admin' => true]));
        $inactive = Supervisor::factory()->create(['active' => false]);
        $plot = Plot::factory()->create();
        $worker = Worker::factory()->create();
        $payload = ['plot_id' => $plot->id, 'worker_id' => $worker->id, 'supervisor_id' => $inactive->id, 'starts_on' => today()->toDateString()];
        $this->postJson(route('master.store', 'penugasan'), $payload)->assertUnprocessable()->assertJsonValidationErrors('supervisor_id');
        $this->postJson(route('master.store', 'penugasan'), array_replace($payload, ['supervisor_id' => 9999]))->assertUnprocessable()->assertJsonValidationErrors('supervisor_id');
        $assignment = Assignment::factory()->create(['plot_id' => $plot->id, 'worker_id' => $worker->id, 'supervisor_id' => $inactive->id]);
        $this->patchJson(route('master.update', ['penugasan', $assignment->id]), $payload)->assertOk();
        $this->assertDatabaseHas('assignments', ['id' => $assignment->id, 'supervisor_id' => $inactive->id]);
        $this->patchJson(route('master.update', ['penugasan', $assignment->id]), array_replace($payload, ['supervisor_id' => null]))->assertOk();
        $this->assertDatabaseHas('assignments', ['id' => $assignment->id, 'supervisor_id' => null]);
    }
}
