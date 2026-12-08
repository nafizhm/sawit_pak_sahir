<?php

namespace Tests\Feature;

use App\Models\Assignment;
use App\Models\Estate;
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
        $estate = Estate::factory()->create();
        $plot = Plot::factory()->create();
        $worker = Worker::factory()->create();
        $cases = [
            'lahan' => [Estate::class, ['code' => 'LH-MODAL', 'name' => 'Lahan Modal', 'location' => 'Sukabumi', 'active' => 1]],
            'bidang' => [Plot::class, ['estate_id' => $estate->id, 'code' => 'BD-MODAL', 'name' => 'Bidang Modal', 'area' => '2.75', 'planting_year' => 2020, 'active' => 1]],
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

    public function test_referenced_estates_plots_workers_and_worker_accounts_cannot_be_deleted(): void
    {
        $this->actingAs(User::factory()->create(['is_super_admin' => true]));
        $assignment = Assignment::factory()->create();
        $linkedWorker = Worker::factory()->create();
        User::factory()->create(['worker_id' => $linkedWorker->id]);
        foreach (['lahan' => $assignment->plot->estate, 'bidang' => $assignment->plot, 'pekerja' => $assignment->worker] as $master => $record) {
            $this->deleteJson(route('master.destroy', [$master, $record->id]))->assertUnprocessable()->assertJsonValidationErrors('record');
            $this->assertDatabaseHas($record->getTable(), ['id' => $record->id]);
        }
        $this->deleteJson(route('master.destroy', ['pekerja', $linkedWorker->id]))->assertUnprocessable()->assertJsonValidationErrors('record');
        $this->assertDatabaseHas('workers', ['id' => $linkedWorker->id]);
    }

    public function test_read_only_users_cannot_open_write_modals_or_delete_any_master_record(): void
    {
        $assignment = Assignment::factory()->create();
        $records = ['lahan' => $assignment->plot->estate, 'bidang' => $assignment->plot, 'pekerja' => $assignment->worker, 'pengawas' => Supervisor::factory()->create(), 'penugasan' => $assignment];
        $permissions = [];
        foreach (array_keys($records) as $master) {
            $permissions['master_'.$master] = ['read' => true];
        }
        $this->get(route('master.index', 'lahan'))->assertRedirect(route('login'));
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
        $estate = Estate::factory()->create();
        $this->actingAs(User::factory()->create(['user_type' => 'admin', 'permissions' => ['master_lahan' => ['read' => true, 'delete' => true]]]));
        $this->patchJson(route('master.update', ['lahan', $estate->id]), [])->assertForbidden();
        $this->deleteJson(route('master.destroy', ['lahan', $estate->id]))->assertOk();
        $this->assertDatabaseMissing('estates', ['id' => $estate->id]);
    }

    public function test_modal_validation_preserves_assignment_rules_and_returns_json_errors(): void
    {
        $this->actingAs(User::factory()->create(['is_super_admin' => true]));
        $this->postJson(route('master.store', 'lahan'), [])->assertUnprocessable()->assertJsonValidationErrors('name');
        $assignment = Assignment::factory()->create();
        $otherWorker = Worker::factory()->create();
        $payload = ['plot_id' => $assignment->plot_id, 'worker_id' => $otherWorker->id, 'starts_on' => today()->toDateString()];
        $this->postJson(route('master.store', 'penugasan'), $payload)->assertUnprocessable()->assertJsonValidationErrors('starts_on');
        $this->patchJson(route('master.update', ['penugasan', $assignment->id]), $payload + ['notes' => 'Tetap pekerja awal'])->assertOk();
        $this->assertDatabaseHas('assignments', ['id' => $assignment->id, 'worker_id' => $assignment->worker_id, 'notes' => 'Tetap pekerja awal']);
    }

    public function test_estate_uses_one_name_location_input_and_preserves_legacy_location_data(): void
    {
        $this->actingAs(User::factory()->create(['is_super_admin' => true]));
        $this->get(route('master.create', 'lahan'), ['X-Requested-With' => 'XMLHttpRequest'])->assertOk()->assertSee('Nama Lokasi')->assertDontSee('name="location"', false);
        $payload = ['name' => 'Kebun Utara Samarinda', 'code' => 'LH-GABUNG', 'active' => 1];
        $this->postJson(route('master.store', 'lahan'), $payload)->assertOk();
        $estate = Estate::whereCode('LH-GABUNG')->firstOrFail();
        $this->assertSame('Kebun Utara Samarinda', $estate->location);
        $legacy = Estate::factory()->create(['name' => 'Nama Lama', 'location' => 'Lokasi Lama']);
        $this->patchJson(route('master.update', ['lahan', $legacy->id]), ['name' => 'Nama Lokasi Baru', 'code' => $legacy->code, 'active' => 1])->assertOk();
        $this->assertDatabaseHas('estates', ['id' => $legacy->id, 'name' => 'Nama Lokasi Baru', 'location' => 'Lokasi Lama']);
        $this->get(route('master.edit', ['lahan', $legacy->id]), ['X-Requested-With' => 'XMLHttpRequest'])->assertOk()->assertSee('Nama Lokasi Baru')->assertDontSee('name="location"', false);
    }

    public function test_datatables_receive_all_records_and_escape_user_input(): void
    {
        $this->actingAs(User::factory()->create(['is_super_admin' => true]));
        Estate::factory()->count(15)->create();
        $estate = Estate::factory()->create(['name' => '<script>alert(1)</script>']);
        $this->get(route('master.index', 'lahan'))->assertOk()->assertViewHas('records', fn ($records) => $records->count() === 16)
            ->assertSee($estate->name)->assertDontSee($estate->name, false);
        $this->get(route('master.edit', ['lahan', $estate->id]), ['X-Requested-With' => 'XMLHttpRequest'])->assertOk()->assertSee($estate->name)->assertDontSee($estate->name, false);
        $this->deleteJson(route('master.destroy', ['lahan', 9999]))->assertNotFound();
        $this->deleteJson('/admin/master/tidak-ada/1')->assertNotFound();
    }

    public function test_estates_and_plots_can_be_created_and_edited_without_codes(): void
    {
        $this->actingAs(User::factory()->create(['is_super_admin' => true]));
        $this->postJson(route('master.store', 'lahan'), ['name' => 'Lokasi Tanpa Kode', 'active' => 1])->assertOk();
        $estate = Estate::whereName('Lokasi Tanpa Kode')->firstOrFail();
        $this->postJson(route('master.store', 'bidang'), ['name' => 'Bidang Tanpa Kode', 'estate_id' => $estate->id, 'area' => 2, 'planting_year' => 2020, 'active' => 1])->assertOk();
        $plot = Plot::whereName('Bidang Tanpa Kode')->firstOrFail();
        foreach (['lahan' => $estate, 'bidang' => $plot] as $master => $record) {
            $this->assertNotEmpty($record->code);
            $this->get(route('master.create', $master), ['X-Requested-With' => 'XMLHttpRequest'])->assertOk()->assertDontSee('name="code"', false);
            $this->get(route('master.index', $master))->assertOk()->assertDontSee($record->code)->assertDontSee('>Detail</a>', false);
            $payload = ['name' => $record->name.' Baru', 'active' => 1];
            if ($master === 'bidang') {
                $payload += ['estate_id' => $estate->id, 'area' => 3, 'planting_year' => 2020];
            }
            $this->patchJson(route('master.update', [$master, $record->id]), $payload)->assertOk();
            $this->assertDatabaseHas($record->getTable(), ['id' => $record->id, 'name' => $payload['name'], 'code' => $record->code]);
        }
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
