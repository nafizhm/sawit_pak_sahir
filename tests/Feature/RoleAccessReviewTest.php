<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Worker;
use App\Models\WorkerDebt;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoleAccessReviewTest extends TestCase
{
    use RefreshDatabase;

    public function test_worker_cannot_gain_general_finance_or_account_management_through_forged_permissions(): void
    {
        $worker = Worker::factory()->create();
        $account = User::factory()->create(['user_type' => 'pekerja', 'worker_id' => $worker->id, 'permissions' => ['finance_transactions' => ['read' => true], 'settings_users' => ['read' => true], 'settings_access' => ['read' => true, 'update' => true]]]);
        $this->actingAs($account)->get(route('finance.transactions.index'))->assertForbidden();
        $this->get(route('settings.users.index'))->assertForbidden();
        $this->get(route('settings.access.index'))->assertForbidden();
        $this->put(route('settings.access.update', $account), [])->assertForbidden();
    }

    public function test_owner_cannot_save_role_incompatible_permissions_and_supervisor_cash_access_is_read_only(): void
    {
        $owner = User::factory()->create(['is_super_admin' => true]);
        $worker = User::factory()->create(['user_type' => 'pekerja', 'worker_id' => Worker::factory()]);
        $this->actingAs($owner)->put(route('settings.access.update', $worker), ['permissions' => ['settings_users' => ['read' => 1]]])->assertSessionHasErrors('permissions');
        $supervisor = User::factory()->create(['user_type' => 'pengawas', 'permissions' => ['finance_transactions' => ['read' => true, 'create' => true]]]);
        $this->actingAs($supervisor)->get(route('finance.transactions.index'))->assertOk();
        $this->postJson(route('finance.transactions.store'), [])->assertForbidden();
    }

    public function test_deleting_a_transaction_author_returns_validation_and_preserves_history(): void
    {
        $this->actingAs(User::factory()->create(['is_super_admin' => true]));
        $author = User::factory()->create();
        $debt = WorkerDebt::factory()->create(['created_by' => $author->id]);

        $this->deleteJson(route('settings.users.destroy', $author))->assertUnprocessable()->assertJsonValidationErrors('user');

        $this->assertModelExists($author);
        $this->assertModelExists($debt);
    }
}
