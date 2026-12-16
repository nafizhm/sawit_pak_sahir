<?php

namespace Tests\Feature;

use App\Models\Assignment;
use App\Models\Plot;
use App\Models\User;
use App\Models\Worker;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AccountSettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_create_edit_and_delete_login_accounts_without_deleting_worker_data(): void
    {
        $owner = User::factory()->create(['is_super_admin' => true]);
        $worker = Worker::factory()->create();
        $this->actingAs($owner)->get(route('settings.users.create'))->assertOk();
        $this->post(route('settings.users.store'), $this->payload([
            'user_type' => 'pekerja', 'worker_id' => $worker->id,
            'is_super_admin' => true, 'permissions' => ['settings_access' => ['read' => true]],
        ]))->assertRedirect(route('settings.users.index'));
        $account = User::whereUsername('budi')->firstOrFail();
        $this->assertFalse($account->is_super_admin);
        $this->assertTrue(Hash::check('password123', $account->password));
        $this->assertSame($worker->id, $account->worker_id);
        $this->assertFalse($account->hasMenuAccess('settings_access'));
        $this->assertTrue($account->hasMenuAccess('plantation_analytics'));
        $this->assertFalse($account->hasMenuAccess('dashboard'));
        $this->get(route('settings.users.index'))->assertOk()->assertSee($worker->name);
        $this->get(route('settings.users.edit', $account))->assertOk();
        $oldHash = $account->password;
        $this->patch(route('settings.users.update', $account), $this->payload([
            'name' => 'Budi Baru', 'user_type' => 'pekerja', 'worker_id' => $worker->id,
            'password' => '', 'password_confirmation' => '',
        ]))->assertRedirect(route('settings.users.index'));
        $this->assertSame($oldHash, $account->fresh()->password);
        $this->assertDatabaseHas('users', ['id' => $account->id, 'name' => 'Budi Baru']);
        $this->delete(route('settings.users.destroy', $account))->assertRedirect(route('settings.users.index'));
        $this->assertDatabaseMissing('users', ['id' => $account->id]);
        $this->assertDatabaseHas('workers', ['id' => $worker->id]);
    }

    public function test_all_account_types_can_login_and_workers_only_see_their_own_assignments(): void
    {
        $worker = Worker::factory()->create();
        $ownAssignment = Assignment::factory()->create(['worker_id' => $worker->id]);
        $otherAssignment = Assignment::factory()->create();
        $ownAssignment->plot->update(['name' => 'Bidang Milik Pekerja Ini']);
        $otherAssignment->plot->update(['name' => 'Bidang Khusus Pekerja Lain']);
        foreach (['admin', 'pengawas', 'pekerja'] as $type) {
            $account = User::factory()->create([
                'username' => 'login-'.$type, 'user_type' => $type, 'password' => 'password123',
                'worker_id' => $type === 'pekerja' ? $worker->id : null,
                'permissions' => ['dashboard' => ['read' => true]],
            ]);
            $this->post(route('login.store'), ['username' => $account->username, 'password' => 'password123'])->assertRedirect(route('dashboard'));
            $this->assertAuthenticatedAs($account);
            $response = $this->get(route('dashboard'))->assertOk()->assertDontSee('Pengaturan Pengguna');
            if ($type === 'pekerja') {
                $response->assertSee($ownAssignment->plot->name)->assertDontSee($otherAssignment->plot->name);
            }
            $this->get(route('settings.users.index'))->assertForbidden();
            $this->post(route('logout'))->assertRedirect(route('login'));
        }
    }

    public function test_inactive_accounts_and_inactive_workers_cannot_login_or_use_existing_sessions(): void
    {
        $worker = Worker::factory()->create(['active' => false]);
        $accounts = [
            User::factory()->create(['username' => 'nonaktif', 'user_type' => 'admin', 'active' => false, 'password' => 'password123']),
            User::factory()->create(['username' => 'pekerja-nonaktif', 'user_type' => 'pekerja', 'worker_id' => $worker->id, 'password' => 'password123']),
        ];
        foreach ($accounts as $account) {
            $this->post(route('login.store'), ['username' => $account->username, 'password' => 'password123'])->assertSessionHasErrors('username');
            $this->assertGuest();
        }
        $this->actingAs($accounts[0])->get(route('settings.users.index'))->assertForbidden();
        $this->actingAs($accounts[1])->get(route('dashboard'))->assertForbidden();
    }

    public function test_owner_can_save_and_revoke_permissions_which_enforce_read_create_and_update_separately(): void
    {
        $owner = User::factory()->create(['is_super_admin' => true]);
        $account = User::factory()->create(['user_type' => 'pengawas']);
        $plot = Plot::factory()->create();
        $this->actingAs($owner)->get(route('settings.access.index', ['user_id' => $account->id]))->assertOk()->assertSee('Master Data / Bidang');
        $this->put(route('settings.access.update', $account), ['permissions' => ['master_bidang' => ['read' => 1]]])->assertRedirect();
        $this->actingAs($account->fresh())->get(route('master.index', 'bidang'))->assertOk()->assertDontSee('Tambah Bidang');
        $this->get(route('master.show', ['bidang', $plot->id]))->assertOk();
        $this->get(route('master.create', 'bidang'))->assertForbidden();
        $this->post(route('master.store', 'bidang'), [])->assertForbidden();
        $this->get(route('master.edit', ['bidang', $plot->id]))->assertForbidden();
        $this->patch(route('master.update', ['bidang', $plot->id]), [])->assertForbidden();
        $this->actingAs($owner)->put(route('settings.access.update', $account), ['permissions' => ['master_bidang' => ['read' => 1, 'create' => 1, 'update' => 1]]])->assertRedirect();
        $this->actingAs($account->fresh())->post(route('master.store', 'bidang'), ['code' => 'IZIN-01', 'name' => 'Bidang Berizin', 'area' => 2.5, 'planting_year' => 2020, 'active' => 1])->assertRedirect();
        $this->patch(route('master.update', ['bidang', $plot->id]), ['code' => $plot->code, 'name' => 'Nama Berubah', 'area' => $plot->area, 'planting_year' => $plot->planting_year, 'active' => 1])->assertRedirect();
        $this->assertDatabaseHas('plots', ['id' => $plot->id, 'name' => 'Nama Berubah']);
        $this->actingAs($owner)->put(route('settings.access.update', $account), [])->assertRedirect();
        $this->actingAs($account->fresh())->get(route('master.index', 'bidang'))->assertForbidden();
    }

    public function test_user_settings_and_permission_changes_are_protected_from_unprivileged_requests(): void
    {
        $account = User::factory()->create(['user_type' => 'pengawas']);
        $other = User::factory()->create(['user_type' => 'admin']);
        $this->get(route('settings.users.index'))->assertRedirect(route('login'));
        $this->actingAs($account)->post(route('settings.users.store'), $this->payload())->assertForbidden();
        $this->get(route('settings.users.edit', $other))->assertForbidden();
        $this->patch(route('settings.users.update', $other), $this->payload())->assertForbidden();
        $this->delete(route('settings.users.destroy', $other))->assertForbidden();
        $this->get(route('settings.access.index'))->assertForbidden();
        $this->put(route('settings.access.update', $other), [])->assertForbidden();
    }

    public function test_invalid_permissions_and_write_without_read_are_rejected(): void
    {
        $this->actingAs(User::factory()->create(['is_super_admin' => true]));
        $account = User::factory()->create(['user_type' => 'admin']);
        $this->put(route('settings.access.update', $account), ['permissions' => ['master_bidang' => ['create' => 1]]])->assertSessionHasErrors('permissions');
        $this->put(route('settings.access.update', $account), ['permissions' => ['unknown_menu' => ['read' => 1]]])->assertSessionHasErrors('permissions');
        $this->put(route('settings.access.update', $account), ['permissions' => ['dashboard' => ['delete' => 1]]])->assertSessionHasErrors('permissions.dashboard');
        $this->assertNull($account->fresh()->permissions);
    }

    public function test_owner_and_self_cannot_be_deleted_or_lose_access_through_settings(): void
    {
        $owner = User::factory()->create(['is_super_admin' => true, 'user_type' => 'admin']);
        $this->actingAs($owner)->delete(route('settings.users.destroy', $owner))->assertForbidden();
        $this->put(route('settings.access.update', $owner), [])->assertForbidden();
        $this->patch(route('settings.users.update', $owner), $this->payload(['active' => 0]))->assertSessionHasErrors('active');
        $manager = User::factory()->create(['user_type' => 'admin', 'permissions' => [
            'settings_users' => ['read' => true, 'update' => true, 'delete' => true],
            'settings_access' => ['read' => true, 'update' => true],
        ]]);
        $this->actingAs($manager)->get(route('settings.users.edit', $owner))->assertForbidden();
        $this->patch(route('settings.users.update', $owner), $this->payload())->assertForbidden();
        $this->delete(route('settings.users.destroy', $manager))->assertForbidden();
        $this->put(route('settings.access.update', $manager), [])->assertForbidden();
    }

    public function test_username_password_type_and_worker_link_are_validated(): void
    {
        $this->actingAs(User::factory()->create(['is_super_admin' => true]));
        User::factory()->create(['username' => 'budi']);
        $this->post(route('settings.users.store'), $this->payload())->assertSessionHasErrors('username');
        $this->post(route('settings.users.store'), $this->payload(['username' => 'other', 'user_type' => 'pekerja']))->assertSessionHasErrors('worker_id');
        $this->post(route('settings.users.store'), $this->payload(['username' => 'other', 'password_confirmation' => 'different']))->assertSessionHasErrors('password');
        $this->post(route('settings.users.store'), $this->payload(['username' => 'other', 'user_type' => 'owner']))->assertSessionHasErrors('user_type');
        $worker = Worker::factory()->create();
        User::factory()->create(['worker_id' => $worker->id]);
        $this->post(route('settings.users.store'), $this->payload(['username' => 'other', 'user_type' => 'pekerja', 'worker_id' => $worker->id]))->assertSessionHasErrors('worker_id');
    }

    public function test_every_registered_permission_is_denied_by_default_and_only_granted_explicitly(): void
    {
        $account = User::factory()->create(['user_type' => 'admin']);
        foreach (config('access.menus') as $menu => $definition) {
            foreach ($definition['actions'] as $action) {
                $this->assertFalse(Gate::forUser($account)->allows('menu-access', [$menu, $action]));
                $account->permissions = [$menu => ['read' => true, $action => true]];
                $this->assertTrue(Gate::forUser($account)->allows('menu-access', [$menu, $action]));
                $account->permissions = [];
            }
        }
    }

    public function test_new_revision_menus_are_explicitly_available_for_supported_roles_only(): void
    {
        $worker = User::factory()->create(['user_type' => 'pekerja']);
        $supervisor = User::factory()->create(['user_type' => 'pengawas']);

        foreach (['plantation_analytics', 'plantation_reminders', 'whatsapp_sharing', 'worker_shares'] as $menu) {
            $this->assertTrue($worker->roleAllows($menu, 'read'));
            $this->assertFalse($worker->roleAllows($menu, 'create'));
            $this->assertTrue($supervisor->roleAllows($menu, 'read'), 'Pengawas harus dapat diberi izin baca untuk '.$menu);
        }
        $this->assertFalse($worker->roleAllows('integrated_harvests', 'create'));
        $this->assertFalse($worker->roleAllows('worker_shares', 'update'));
    }

    public function test_user_names_are_escaped_in_settings_pages(): void
    {
        $this->actingAs(User::factory()->create(['is_super_admin' => true]));
        $account = User::factory()->create(['name' => '<script>alert(1)</script>', 'user_type' => 'admin']);
        $this->get(route('settings.users.index'))->assertOk()->assertSee($account->name)->assertDontSee($account->name, false);
        $this->get(route('settings.access.index', ['user_id' => $account->id]))->assertOk()->assertSee($account->name)->assertDontSee($account->name, false);
    }

    public function test_login_without_dashboard_permission_lands_on_an_allowed_page_or_shows_no_access_message(): void
    {
        $account = User::factory()->create(['username' => 'terbatas', 'user_type' => 'admin', 'password' => 'password123', 'permissions' => ['settings_users' => ['read' => true]]]);
        $this->post(route('login.store'), ['username' => 'terbatas', 'password' => 'password123'])->assertRedirect(route('home'));
        $this->get(route('home'))->assertRedirect(route('settings.users.index'));
        $account->forceFill(['permissions' => []])->save();
        $this->actingAs($account->fresh())->get(route('home'))->assertOk()->assertSee('Akun Anda belum memiliki izin menu');
        $this->get(route('dashboard'))->assertForbidden();
    }

    public function test_password_can_be_reset_and_old_password_no_longer_authenticates(): void
    {
        $owner = User::factory()->create(['is_super_admin' => true]);
        $account = User::factory()->create(['username' => 'budi', 'user_type' => 'admin', 'password' => 'oldpassword']);
        $this->actingAs($owner)->patch(route('settings.users.update', $account), $this->payload())->assertRedirect();
        $this->assertTrue(Hash::check('password123', $account->fresh()->password));
        $this->post(route('logout'))->assertRedirect(route('login'));
        $this->post(route('login.store'), ['username' => 'budi', 'password' => 'oldpassword'])->assertSessionHasErrors('username');
        $this->post(route('login.store'), ['username' => 'budi', 'password' => 'password123'])->assertRedirect(route('home'));
        $this->assertAuthenticatedAs($account);
    }

    public function test_user_modal_loads_create_and_edit_forms_with_authorization(): void
    {
        $owner = User::factory()->create(['is_super_admin' => true]);
        $account = User::factory()->create(['user_type' => 'admin']);
        $this->actingAs($owner)->get(route('settings.users.create'), ['X-Requested-With' => 'XMLHttpRequest'])
            ->assertOk()->assertSee('Tambah Pengguna')->assertSee('data-account-form', false)->assertDontSee('<html', false);
        $this->get(route('settings.users.edit', $account), ['X-Requested-With' => 'XMLHttpRequest'])
            ->assertOk()->assertSee($account->name)->assertSee('data-save-spinner', false)->assertDontSee($account->password, false);
        $this->actingAs($account)->get(route('settings.users.create'), ['X-Requested-With' => 'XMLHttpRequest'])->assertForbidden();
        $this->get(route('settings.users.edit', $owner), ['X-Requested-With' => 'XMLHttpRequest'])->assertForbidden();
    }

    public function test_ajax_user_saves_return_updated_table_rows_and_json_validation_errors(): void
    {
        $this->actingAs(User::factory()->create(['is_super_admin' => true]));
        $this->postJson(route('settings.users.store'), $this->payload())
            ->assertOk()->assertJsonPath('message', 'Pengguna berhasil disimpan.')->assertJsonStructure(['id', 'row']);
        $account = User::whereUsername('budi')->firstOrFail();
        $this->patchJson(route('settings.users.update', $account), $this->payload(['name' => 'Nama Diperbarui']))
            ->assertOk()->assertJsonPath('id', $account->id)->assertJsonFragment(['message' => 'Pengguna berhasil disimpan.']);
        $this->assertDatabaseHas('users', ['id' => $account->id, 'name' => 'Nama Diperbarui']);
        $this->postJson(route('settings.users.store'), $this->payload())->assertUnprocessable()->assertJsonValidationErrors('username');
        $this->patchJson(route('settings.users.update', $account), $this->payload(['password_confirmation' => 'different']))
            ->assertUnprocessable()->assertJsonValidationErrors('password');
    }

    public function test_datatable_receives_all_users_beyond_the_previous_page_limit(): void
    {
        $this->actingAs(User::factory()->create(['is_super_admin' => true]));
        User::factory()->count(17)->create();
        $lastAccount = User::factory()->create(['name' => 'Zzz Pengguna Terakhir']);
        $this->get(route('settings.users.index'))->assertOk()->assertSee($lastAccount->name)
            ->assertViewHas('users', fn ($users) => $users->count() === 19)->assertDontSee($lastAccount->password, false);
    }

    /** @return array<string, mixed> */
    private function payload(array $overrides = []): array
    {
        return array_replace([
            'name' => 'Budi', 'username' => 'budi', 'user_type' => 'admin', 'active' => 1,
            'password' => 'password123', 'password_confirmation' => 'password123',
        ], $overrides);
    }
}
