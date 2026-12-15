<?php

namespace Tests\Feature;

use App\Models\Assignment;
use App\Models\Estate;
use App\Models\Plot;
use App\Models\User;
use App\Models\Worker;
use Database\Seeders\SuperAdminSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PlantationAdminTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_sign_in_by_username_and_sign_out(): void
    {
        config(['app.owner_username' => 'admin', 'app.owner_password' => '123']);
        $this->seed(SuperAdminSeeder::class);
        $owner = User::whereUsername('admin')->firstOrFail();

        $this->assertTrue(Hash::check('123', $owner->password));
        $this->get(route('dashboard'))->assertRedirect(route('login'));
        $this->get(route('login'))->assertOk()->assertSee('name="username"', false)->assertDontSee('name="email"', false);
        $this->post(route('login.store'), ['username' => $owner->email, 'password' => '123'])->assertSessionHasErrors('username');
        $this->post(route('login.store'), ['username' => 'admin', 'password' => '123'])->assertRedirect(route('plantation-analytics.index'));
        $this->assertAuthenticatedAs($owner);
        $this->get(route('dashboard'))->assertOk()->assertSee('Bidang tanpa pekerja');
        $this->post(route('logout'))->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_only_the_owner_can_access_or_write_master_data(): void
    {
        $user = User::factory()->create(['username' => 'bukan-pemilik', 'password' => '123']);

        $this->post(route('login.store'), ['username' => $user->username, 'password' => '123'])->assertSessionHasErrors('username');
        $this->actingAs($user)->get(route('dashboard'))->assertForbidden();
        $this->post(route('master.store', 'lahan'), ['name' => 'Lahan Ilegal'])->assertForbidden();
    }

    public function test_owner_can_manage_estates_plots_workers_and_supervisors(): void
    {
        $this->signInAsOwner();

        $this->post(route('master.store', 'lahan'), ['code' => 'LH-01', 'name' => 'Kebun Utara', 'location' => 'Samarinda', 'active' => 1])->assertRedirect();
        $estate = Estate::whereCode('LH-01')->firstOrFail();
        $this->post(route('master.store', 'lahan'), ['code' => 'LH-01', 'name' => 'Lahan Duplikat', 'location' => 'Samarinda', 'active' => 1])->assertSessionHasErrors('code');
        $this->post(route('master.store', 'bidang'), ['estate_id' => $estate->id, 'code' => 'B-01', 'name' => 'Bidang Hulu', 'area' => '2.75', 'planting_year' => 2020, 'active' => 1])->assertRedirect();
        $plot = Plot::whereCode('B-01')->firstOrFail();
        $this->post(route('master.store', 'pekerja'), ['name' => 'Budi', 'phone' => '081234567890', 'active' => 1])->assertRedirect();
        $this->post(route('master.store', 'pengawas'), ['name' => 'Rudi', 'phone' => '081234567891', 'active' => 1])->assertRedirect();

        $this->get(route('master.index', ['master' => 'bidang', 'q' => 'Hulu']))->assertOk()->assertSee('Bidang Hulu');
        $this->get(route('master.index', ['master' => 'bidang', 'q' => 'Tidak cocok']))->assertOk()->assertDontSee('Bidang Hulu');
        $this->get(route('master.show', ['bidang', $plot->id]))->assertOk()->assertSee('Kebun Utara')->assertSee('2,75');
        $this->get(route('master.edit', ['bidang', $plot->id]))->assertOk()->assertSee('Bidang Hulu');
        $this->patch(route('master.update', ['bidang', $plot->id]), ['estate_id' => $estate->id, 'code' => 'B-01', 'name' => 'Bidang Hulu', 'area' => '2.75', 'planting_year' => 2020, 'active' => 0])->assertRedirect();
        $this->assertDatabaseHas('plots', ['id' => $plot->id, 'active' => false]);
        $this->assertDatabaseHas('workers', ['name' => 'Budi']);
        $this->assertDatabaseHas('supervisors', ['name' => 'Rudi']);
    }

    public function test_worker_replacement_keeps_history_and_rejects_overlapping_dates(): void
    {
        $this->travelTo(today()->setDate(2026, 12, 4)->midDay());
        $this->signInAsOwner();

        $plot = Plot::factory()->create();
        $original = Worker::factory()->create();
        $replacement = Worker::factory()->create();
        $payload = ['plot_id' => $plot->id, 'worker_id' => $original->id, 'starts_on' => '2026-12-01'];

        $this->post(route('master.store', 'penugasan'), $payload)->assertRedirect();
        $assignment = Assignment::firstOrFail();
        $this->post(route('master.store', 'penugasan'), array_replace($payload, ['worker_id' => $replacement->id, 'starts_on' => '2026-12-04']))->assertSessionHasErrors('starts_on');
        $this->patch(route('assignment.end', $assignment->id), ['ends_on' => '2026-12-03'])->assertRedirect();
        $this->post(route('master.store', 'penugasan'), array_replace($payload, ['worker_id' => $replacement->id, 'starts_on' => '2026-12-03']))->assertSessionHasErrors('starts_on');
        $this->post(route('master.store', 'penugasan'), array_replace($payload, ['worker_id' => $replacement->id, 'starts_on' => '2026-12-04']))->assertRedirect();

        $this->assertDatabaseCount('assignments', 2);
        $this->get(route('master.show', ['pekerja', $original->id]))->assertOk()->assertSee($plot->name)->assertSee('Selesai');
        $this->get(route('master.show', ['pekerja', $replacement->id]))->assertOk()->assertSee('Berjalan');
        $this->get(route('dashboard'))->assertViewHas('unassigned', 0);
        $this->get(route('master.index', ['master' => 'penugasan', 'q' => $replacement->name]))->assertOk()->assertSee($replacement->name);
    }

    public function test_inactive_data_cannot_start_a_new_assignment(): void
    {
        $this->signInAsOwner();
        $plot = Plot::factory()->create();
        $inactiveWorker = Worker::factory()->create(['active' => false]);

        $this->post(route('master.store', 'penugasan'), [
            'plot_id' => $plot->id,
            'worker_id' => $inactiveWorker->id,
            'starts_on' => today()->toDateString(),
        ])->assertSessionHasErrors('worker_id');

        $plot->estate->update(['active' => false]);
        $this->post(route('master.store', 'penugasan'), [
            'plot_id' => $plot->id,
            'worker_id' => Worker::factory()->create()->id,
            'starts_on' => today()->toDateString(),
        ])->assertSessionHasErrors('plot_id');
    }

    private function signInAsOwner(): void
    {
        $this->actingAs(User::factory()->create(['is_super_admin' => true]));
    }
}
