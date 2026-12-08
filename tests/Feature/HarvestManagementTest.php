<?php

namespace Tests\Feature;

use App\Models\Assignment;
use App\Models\Harvest;
use App\Models\Supervisor;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class HarvestManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_record_edit_filter_and_delete_harvests_with_twenty_day_periods(): void
    {
        $this->travelTo(now()->setDate(2026, 12, 8)->midDay());
        $owner = User::factory()->create(['is_super_admin' => true]);
        $assignment = Assignment::factory()->create(['starts_on' => '2026-10-01', 'supervisor_id' => Supervisor::factory()]);
        $this->actingAs($owner)->get(route('harvests.index'))->assertOk()->assertSee('Manajemen Panen');
        $this->get(route('harvests.create'))->assertOk()->assertSee('name="attachment"', false)->assertSee($assignment->worker->name);
        $payload = $this->payload($assignment, ['harvested_on' => '2026-11-01', 'worker_id' => 999, 'supervisor_id' => 999, 'created_by' => 999]);
        $this->postJson(route('harvests.store'), $payload)->assertOk();
        $harvest = Harvest::firstOrFail();
        $this->assertSame('2026-11-20', $harvest->period_end->toDateString());
        $this->assertSame($assignment->worker_id, $harvest->worker_id);
        $this->assertSame($assignment->supervisor_id, $harvest->supervisor_id);
        $this->assertSame($owner->id, $harvest->created_by);
        $this->get(route('harvests.index', ['month' => '2026-11']))->assertOk()->assertViewHas('count', 1)->assertSee('1.250,50 kg')->assertSee('21/11/2026');
        $this->get(route('harvests.index', ['month' => '2026-12']))->assertOk()->assertViewHas('count', 0);
        $this->get(route('harvests.edit', $harvest->id))->assertOk()->assertSee('Edit Panen');
        $this->patchJson(route('harvests.update', $harvest->id), array_replace($payload, ['weight_kg' => '1500.25']))->assertOk();
        $this->assertDatabaseHas('harvests', ['id' => $harvest->id, 'weight_kg' => 1500.25]);
        $this->deleteJson(route('harvests.destroy', $harvest->id))->assertOk();
        $this->assertDatabaseMissing('harvests', ['id' => $harvest->id]);
    }

    public function test_supervisor_only_sees_and_manages_harvests_and_assignments_linked_to_their_account(): void
    {
        $supervisor = Supervisor::factory()->create(['name' => 'Pengawas Saya']);
        $other = Supervisor::factory()->create(['name' => 'Pengawas Lain']);
        $assignment = Assignment::factory()->create(['supervisor_id' => $supervisor->id]);
        $own = Harvest::factory()->create(['assignment_id' => $assignment->id, 'notes' => 'Catatan milik saya']);
        $foreign = Harvest::factory()->create(['assignment_id' => Assignment::factory()->create(['supervisor_id' => $other->id])->id, 'notes' => 'Rahasia pengawas lain']);
        $account = User::factory()->create(['user_type' => 'pengawas', 'supervisor_id' => $supervisor->id, 'permissions' => $this->permissions()]);
        $this->actingAs($account)->get(route('harvests.index'))->assertOk()->assertViewHas('count', 1)->assertSee('Catatan milik saya')->assertDontSee('Rahasia pengawas lain');
        $this->get(route('harvests.create'))->assertOk()->assertSee('Pengawas Saya')->assertDontSee('Pengawas Lain');
        $this->get(route('harvests.edit', $foreign->id))->assertNotFound();
        $this->patchJson(route('harvests.update', $foreign->id), $this->payload($assignment))->assertNotFound();
        $this->deleteJson(route('harvests.destroy', $foreign->id))->assertNotFound();
        $this->get(route('harvests.attachment', $foreign->id))->assertNotFound();
        $this->postJson(route('harvests.store'), $this->payload($foreign->assignment))->assertNotFound();
        $this->patchJson(route('harvests.update', $own->id), $this->payload($assignment, ['weight_kg' => '900.00']))->assertOk();
    }

    public function test_supervisor_can_input_harvest_with_attachment_and_files_remain_private(): void
    {
        Storage::fake('local');
        $supervisor = Supervisor::factory()->create();
        $assignment = Assignment::factory()->create(['supervisor_id' => $supervisor->id]);
        $account = User::factory()->create(['user_type' => 'pengawas', 'supervisor_id' => $supervisor->id, 'permissions' => $this->permissions()]);
        $this->actingAs($account)->post(route('harvests.store'), $this->payload($assignment) + ['attachment' => UploadedFile::fake()->create('panen.pdf', 100, 'application/pdf')], ['Accept' => 'application/json'])->assertOk();
        $harvest = Harvest::firstOrFail();
        $firstPath = $harvest->attachment_path;
        Storage::disk('local')->assertExists($firstPath);
        $this->get(route('harvests.attachment', $harvest->id))->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->patchJson(route('harvests.update', $harvest->id), $this->payload($assignment))->assertOk();
        $this->assertSame($firstPath, $harvest->fresh()->attachment_path);
        $this->post(route('harvests.update', $harvest->id), $this->payload($assignment) + ['_method' => 'PATCH', 'attachment' => UploadedFile::fake()->create('foto.jpg', 100, 'image/jpeg')], ['Accept' => 'application/json'])->assertOk();
        $newPath = $harvest->fresh()->attachment_path;
        Storage::disk('local')->assertMissing($firstPath);
        Storage::disk('local')->assertExists($newPath);
        $this->deleteJson(route('harvests.destroy', $harvest->id))->assertOk();
        Storage::disk('local')->assertMissing($newPath);
        $this->post(route('logout'));
        $this->get(route('harvests.attachment', $harvest->id))->assertRedirect(route('login'));
    }

    public function test_overlapping_twenty_day_periods_are_rejected_and_next_period_is_allowed(): void
    {
        $this->travelTo(now()->setDate(2026, 12, 8)->midDay());
        $this->actingAs(User::factory()->create(['is_super_admin' => true]));
        $assignment = Assignment::factory()->create(['starts_on' => '2026-10-01', 'supervisor_id' => Supervisor::factory()]);
        $this->postJson(route('harvests.store'), $this->payload($assignment, ['harvested_on' => '2026-11-01']))->assertOk();
        foreach (['2026-11-01', '2026-11-15', '2026-10-20'] as $date) {
            $this->postJson(route('harvests.store'), $this->payload($assignment, ['harvested_on' => $date]))->assertUnprocessable()->assertJsonValidationErrors('harvested_on');
        }
        $this->postJson(route('harvests.store'), $this->payload($assignment, ['harvested_on' => '2026-11-21']))->assertOk();
        $this->assertDatabaseCount('harvests', 2);
    }

    public function test_missing_permission_unlinked_or_inactive_supervisors_and_workers_cannot_write(): void
    {
        $assignment = Assignment::factory()->create(['supervisor_id' => Supervisor::factory()]);
        $this->get(route('harvests.index'))->assertRedirect(route('login'));
        $noPermission = User::factory()->create(['user_type' => 'admin']);
        $this->actingAs($noPermission)->get(route('harvests.index'))->assertForbidden();
        $this->postJson(route('harvests.store'), $this->payload($assignment))->assertForbidden();
        $unlinked = User::factory()->create(['user_type' => 'pengawas', 'permissions' => $this->permissions()]);
        $this->actingAs($unlinked)->get(route('harvests.index'))->assertOk()->assertSee('Minta admin menghubungkan akun');
        $this->postJson(route('harvests.store'), $this->payload($assignment))->assertForbidden();
        $inactive = User::factory()->create(['user_type' => 'pengawas', 'supervisor_id' => Supervisor::factory()->create(['active' => false])->id, 'permissions' => $this->permissions()]);
        $this->actingAs($inactive)->get(route('harvests.create'))->assertForbidden();
        $worker = User::factory()->create(['user_type' => 'pekerja', 'worker_id' => $assignment->worker_id, 'permissions' => $this->permissions()]);
        $own = Harvest::factory()->create(['assignment_id' => $assignment->id]);
        Harvest::factory()->create(['notes' => 'Catatan pekerja lain']);
        $this->actingAs($worker)->get(route('harvests.index'))->assertOk()->assertViewHas('count', 1)->assertDontSee('Catatan pekerja lain')->assertDontSee('Tambah Panen');
        $this->patchJson(route('harvests.update', $own->id), $this->payload($assignment))->assertForbidden();
        $this->deleteJson(route('harvests.destroy', $own->id))->assertForbidden();
    }

    public function test_invalid_weights_dates_attachments_and_assignments_are_rejected_without_orphan_files(): void
    {
        Storage::fake('local');
        $this->actingAs(User::factory()->create(['is_super_admin' => true]));
        $assignment = Assignment::factory()->create(['supervisor_id' => Supervisor::factory()]);
        foreach (['0', '-1', '1.234', '10000000000'] as $weight) {
            $this->postJson(route('harvests.store'), $this->payload($assignment, ['weight_kg' => $weight]))->assertUnprocessable()->assertJsonValidationErrors('weight_kg');
        }
        $this->postJson(route('harvests.store'), $this->payload($assignment, ['harvested_on' => today()->addDay()->toDateString()]))->assertUnprocessable()->assertJsonValidationErrors('harvested_on');
        $this->postJson(route('harvests.store'), $this->payload($assignment, ['harvested_on' => today()->subDay()->toDateString()]))->assertUnprocessable()->assertJsonValidationErrors('harvested_on');
        foreach ([UploadedFile::fake()->create('bad.html', 1, 'text/html'), UploadedFile::fake()->create('large.pdf', 5121, 'application/pdf')] as $file) {
            $this->post(route('harvests.store'), $this->payload($assignment) + ['attachment' => $file], ['Accept' => 'application/json'])->assertUnprocessable()->assertJsonValidationErrors('attachment');
        }
        $this->post(route('harvests.store'), $this->payload($assignment, ['harvested_on' => today()->subDay()->toDateString()]) + ['attachment' => UploadedFile::fake()->create('valid.pdf', 1, 'application/pdf')], ['Accept' => 'application/json'])->assertUnprocessable();
        $this->assertSame([], Storage::disk('local')->allFiles());
        $this->assertDatabaseCount('harvests', 0);
    }

    public function test_harvest_history_protects_assignment_dates_deletion_and_supervisor_attribution(): void
    {
        $this->travelTo(now()->setDate(2026, 12, 8)->midDay());
        $this->actingAs(User::factory()->create(['is_super_admin' => true]));
        $assignment = Assignment::factory()->create(['starts_on' => '2026-11-01', 'supervisor_id' => Supervisor::factory()]);
        $harvest = Harvest::factory()->create(['assignment_id' => $assignment->id]);
        $replacement = Supervisor::factory()->create();
        $this->deleteJson(route('master.destroy', ['penugasan', $assignment->id]))->assertUnprocessable();
        $this->patchJson(route('master.update', ['penugasan', $assignment->id]), ['starts_on' => '2026-11-01', 'ends_on' => '2026-12-07'])->assertUnprocessable();
        $this->patch(route('assignment.end', $assignment->id), ['ends_on' => '2026-12-07'])->assertSessionHasErrors('ends_on');
        $this->patchJson(route('master.update', ['penugasan', $assignment->id]), ['starts_on' => '2026-11-01', 'supervisor_id' => $replacement->id])->assertOk();
        $this->assertSame($assignment->supervisor_id, $harvest->fresh()->supervisor_id);
        $this->deleteJson(route('master.destroy', ['pengawas', $assignment->supervisor_id]))->assertUnprocessable();
    }

    public function test_admin_can_link_supervisor_account_and_duplicate_links_are_rejected(): void
    {
        $this->actingAs(User::factory()->create(['is_super_admin' => true]));
        $supervisor = Supervisor::factory()->create();
        $payload = ['name' => 'Akun Pengawas', 'username' => 'pengawas-baru', 'user_type' => 'pengawas', 'supervisor_id' => $supervisor->id, 'active' => 1, 'password' => 'password123', 'password_confirmation' => 'password123'];
        $this->postJson(route('settings.users.store'), $payload)->assertOk();
        $this->assertDatabaseHas('users', ['username' => 'pengawas-baru', 'supervisor_id' => $supervisor->id]);
        $this->postJson(route('settings.users.store'), array_replace($payload, ['username' => 'pengawas-kedua']))->assertUnprocessable()->assertJsonValidationErrors('supervisor_id');
        $this->deleteJson(route('master.destroy', ['pengawas', $supervisor->id]))->assertUnprocessable();
    }

    public function test_month_and_year_can_be_selected_without_typing(): void
    {
        $this->actingAs(User::factory()->create(['is_super_admin' => true]));
        $this->get(route('harvests.index', ['year' => 2026, 'month_number' => 3]))->assertOk()->assertViewHas('month', '2026-03')->assertSee('name="month_number"', false)->assertSee('name="year"', false);
        $this->getJson(route('harvests.index', ['year' => 2026, 'month_number' => 13]))->assertUnprocessable()->assertJsonValidationErrors('month_number');
    }

    public function test_harvest_notes_and_names_are_escaped(): void
    {
        $this->actingAs(User::factory()->create(['is_super_admin' => true]));
        $harvest = Harvest::factory()->create(['notes' => '<script>alert(1)</script>']);
        $this->get(route('harvests.index'))->assertOk()->assertSee($harvest->notes)->assertDontSee($harvest->notes, false);
    }

    /** @return array<string, mixed> */
    private function payload(Assignment $assignment, array $overrides = []): array
    {
        return array_replace(['assignment_id' => $assignment->id, 'harvested_on' => today()->toDateString(), 'weight_kg' => '1250.50', 'bunch_count' => 80, 'notes' => 'Catatan panen'], $overrides);
    }

    /** @return array<string, array<string, bool>> */
    private function permissions(): array
    {
        return ['harvests' => ['read' => true, 'create' => true, 'update' => true, 'delete' => true]];
    }
}
