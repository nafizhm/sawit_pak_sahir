<?php

namespace Tests\Feature;

use App\Models\Assignment;
use App\Models\FarmInput;
use App\Models\FarmInputMovement;
use App\Models\Supervisor;
use App\Models\User;
use App\Models\Worker;
use App\Models\WorkerDebt;
use App\Models\WorkerDebtPayment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class PlantationOperationsTest extends TestCase
{
    use RefreshDatabase;

    public function test_stock_opening_usage_and_retries_keep_one_auditable_balance(): void
    {
        $this->actingAs(User::factory()->create(['is_super_admin' => true]));
        $input = FarmInput::factory()->create();
        $assignment = Assignment::factory()->create();
        $payload = $this->stockPayload($input);
        $this->post(route('farm-stock.store'), $payload)->assertSessionHasNoErrors()->assertRedirect();
        $this->post(route('farm-stock.store'), $payload)->assertSessionHasNoErrors();
        $this->post(route('farm-stock.store'), $this->stockPayload($input, ['kind' => 'opening']))->assertSessionHasErrors('kind');

        $this->post(route('farm-stock.store'), $this->stockPayload($input, ['kind' => 'usage', 'quantity' => '0.25', 'assignment_id' => $assignment->id]))->assertSessionHasNoErrors();

        $this->assertSame(9975, $input->stockHundredths());
        $this->assertDatabaseCount('farm_input_movements', 2);
        $this->assertDatabaseHas('farm_input_movements', ['kind' => 'usage', 'worker_id' => $assignment->worker_id, 'quantity' => '-0.25']);
        $this->get(route('farm-stock.index'))->assertOk()->assertSee('99,75');
    }

    public function test_usage_cannot_exceed_stock_or_precede_receipt(): void
    {
        $this->travelTo(now()->setDate(2026, 12, 13)->midDay());
        $this->actingAs(User::factory()->create(['is_super_admin' => true]));
        $input = FarmInput::factory()->create();
        FarmInputMovement::factory()->create(['farm_input_id' => $input->id, 'movement_on' => '2026-12-12']);
        $assignment = Assignment::factory()->create(['starts_on' => '2026-12-01']);

        $this->postJson(route('farm-stock.store'), $this->stockPayload($input, ['kind' => 'usage', 'quantity' => '101', 'assignment_id' => $assignment->id]))->assertUnprocessable()->assertJsonValidationErrors('quantity');
        $this->postJson(route('farm-stock.store'), $this->stockPayload($input, ['kind' => 'usage', 'movement_on' => '2026-12-11', 'quantity' => '1', 'assignment_id' => $assignment->id]))->assertUnprocessable()->assertJsonValidationErrors('quantity');

        $this->assertSame(10000, $input->stockHundredths());
        $this->assertDatabaseCount('farm_input_movements', 1);
    }

    public function test_stock_reversal_preserves_original_and_cannot_make_balance_negative(): void
    {
        $this->actingAs(User::factory()->create(['is_super_admin' => true]));
        $input = FarmInput::factory()->create();
        $incoming = FarmInputMovement::factory()->create(['farm_input_id' => $input->id]);
        $assignment = Assignment::factory()->create();
        $this->post(route('farm-stock.store'), $this->stockPayload($input, ['kind' => 'usage', 'quantity' => '20', 'assignment_id' => $assignment->id]))->assertSessionHasNoErrors();
        $usage = FarmInputMovement::where('kind', 'usage')->firstOrFail();

        $this->postJson(route('farm-stock.reverse', $incoming), ['notes' => 'Koreksi', 'request_token' => (string) Str::uuid()])->assertUnprocessable();
        $this->postJson(route('farm-stock.reverse', $usage), ['notes' => 'Token salah', 'request_token' => $incoming->request_token])->assertConflict();
        $reversal = ['notes' => 'Salah pemakaian', 'request_token' => (string) Str::uuid()];
        $this->post(route('farm-stock.reverse', $usage), $reversal)->assertSessionHasNoErrors();
        $this->post(route('farm-stock.reverse', $usage), $reversal)->assertSessionHasNoErrors();

        $this->assertSame(10000, $input->stockHundredths());
        $this->assertDatabaseCount('farm_input_movements', 3);
        $this->assertDatabaseHas('farm_input_movements', ['id' => $usage->id, 'quantity' => '-20.00']);
        $this->assertDatabaseHas('farm_input_movements', ['correction_of' => $usage->id, 'quantity' => '20.00']);
    }

    public function test_master_input_unit_and_history_cannot_be_destroyed_after_stock_movement(): void
    {
        $this->actingAs(User::factory()->create(['is_super_admin' => true]));
        $input = FarmInput::factory()->create();
        FarmInputMovement::factory()->create(['farm_input_id' => $input->id]);

        $this->patchJson(route('master.update', ['pupuk', $input->id]), ['name' => $input->name, 'type' => 'fertilizer', 'unit' => 'karung', 'reference_price' => 10000, 'active' => 1])->assertUnprocessable()->assertJsonValidationErrors('unit');
        $this->deleteJson(route('master.destroy', ['pupuk', $input->id]))->assertUnprocessable()->assertJsonValidationErrors('record');

        $this->assertSame('kg', $input->fresh()->unit);
    }

    public function test_fertilizer_cycles_create_four_exact_installments_and_remain_separate(): void
    {
        $this->travelTo(now()->setDate(2026, 12, 31)->midDay());
        $this->actingAs(User::factory()->create(['is_super_admin' => true]));
        $worker = Worker::factory()->create();
        $payload = $this->debtPayload($worker, ['total_cost' => 100003]);

        $this->post(route('worker-debts.store'), $payload)->assertSessionHasNoErrors();
        $this->post(route('worker-debts.store'), $payload)->assertSessionHasNoErrors();
        $this->post(route('worker-debts.store'), $this->debtPayload($worker))->assertSessionHasNoErrors();

        $debt = WorkerDebt::firstOrFail();
        $this->assertSame(50002, $debt->principal);
        $this->assertSame([12501, 12501, 12500, 12500], $debt->installments()->orderBy('sequence')->pluck('amount')->all());
        $this->assertSame(['2026-12-01', '2027-01-01', '2027-02-01', '2027-03-01'], $debt->installments()->orderBy('sequence')->get()->map(fn ($row) => $row->due_month->toDateString())->all());
        $this->assertDatabaseCount('worker_debts', 2);
        $this->assertDatabaseCount('worker_debt_installments', 8);
    }

    public function test_end_of_tenor_does_not_forgive_unpaid_balance(): void
    {
        $this->travelTo(now()->setDate(2027, 5, 1)->midDay());
        $this->actingAs(User::factory()->create(['is_super_admin' => true]));
        $debt = WorkerDebt::factory()->create(['issued_on' => '2026-12-01']);
        WorkerDebtPayment::factory()->create(['worker_debt_id' => $debt->id, 'amount' => 10000]);

        $this->assertSame(40000, $debt->balance());
        $this->assertSame('Tenor selesai, saldo belum lunas', $debt->status());
        $this->assertSame(4, $debt->tenorProgress());
        $this->get(route('worker-debts.index'))->assertOk()->assertSee('Tenor selesai, saldo belum lunas');
    }

    public function test_cash_advance_payments_are_capped_idempotent_and_reversible(): void
    {
        $this->actingAs(User::factory()->create(['is_super_admin' => true]));
        $worker = Worker::factory()->create();
        $this->post(route('worker-debts.store'), $this->debtPayload($worker, ['kind' => 'cash_advance', 'total_cost' => 90000]))->assertSessionHasNoErrors();
        $debt = WorkerDebt::firstOrFail();
        $payment = ['paid_on' => today()->toDateString(), 'amount' => 30000, 'method' => 'cash', 'request_token' => (string) Str::uuid()];

        $this->post(route('worker-debts.pay', $debt), $payment)->assertSessionHasNoErrors();
        $this->post(route('worker-debts.pay', $debt), $payment)->assertSessionHasNoErrors();
        $this->postJson(route('worker-debts.pay', $debt), array_replace($payment, ['amount' => 60001, 'request_token' => (string) Str::uuid()]))->assertUnprocessable()->assertJsonValidationErrors('amount');
        $this->postJson(route('worker-debts.cancel', $debt))->assertUnprocessable();

        $this->assertSame(60000, $debt->balance());
        $this->assertDatabaseCount('worker_debt_payments', 1);
        $this->assertDatabaseCount('worker_debt_installments', 0);
        $record = WorkerDebtPayment::firstOrFail();
        $this->post(route('worker-debts.cancel-payment', $record))->assertSessionHasNoErrors();
        $this->assertSame(90000, $debt->balance());
        $this->assertNotNull($record->fresh()->cancelled_at);
    }

    public function test_linked_usage_sets_actual_cost_once_and_blocks_reversal_until_debt_cancelled(): void
    {
        $this->actingAs(User::factory()->create(['is_super_admin' => true]));
        $input = FarmInput::factory()->create();
        FarmInputMovement::factory()->create(['farm_input_id' => $input->id]);
        $assignment = Assignment::factory()->create();
        $this->post(route('farm-stock.store'), $this->stockPayload($input, ['kind' => 'usage', 'quantity' => '10', 'unit_price' => 5000, 'assignment_id' => $assignment->id]))->assertSessionHasNoErrors();
        $usage = FarmInputMovement::where('kind', 'usage')->firstOrFail();
        $payload = $this->debtPayload($assignment->worker, ['farm_input_movement_id' => $usage->id, 'total_cost' => 1]);

        $this->post(route('worker-debts.store'), $payload)->assertSessionHasNoErrors();
        $debt = WorkerDebt::firstOrFail();
        $this->assertSame(50000, $debt->total_cost);
        $this->assertSame(25000, $debt->principal);
        $this->postJson(route('worker-debts.store'), array_replace($payload, ['request_token' => (string) Str::uuid()]))->assertUnprocessable()->assertJsonValidationErrors('farm_input_movement_id');
        $this->postJson(route('farm-stock.reverse', $usage), ['notes' => 'Koreksi', 'request_token' => (string) Str::uuid()])->assertUnprocessable();
        $this->post(route('worker-debts.cancel', $debt))->assertSessionHasNoErrors();
        $this->post(route('farm-stock.reverse', $usage), ['notes' => 'Koreksi', 'request_token' => (string) Str::uuid()])->assertSessionHasNoErrors();
        $this->assertSame(10000, $input->stockHundredths());
    }

    public function test_workers_can_only_read_their_own_debts_even_with_forged_write_permissions(): void
    {
        $own = WorkerDebt::factory()->create(['description' => 'Utang milik sendiri']);
        $other = WorkerDebt::factory()->create(['description' => 'Rahasia pekerja lain']);
        $account = User::factory()->create(['user_type' => 'pekerja', 'worker_id' => $own->worker_id, 'permissions' => ['worker_debts' => ['read' => true, 'create' => true, 'update' => true], 'farm_stock' => ['read' => true]]]);

        $this->actingAs($account)->get(route('worker-debts.index'))->assertOk()->assertSee('Utang milik sendiri')->assertDontSee('Rahasia pekerja lain');
        $this->postJson(route('worker-debts.store'), [])->assertForbidden();
        $this->postJson(route('worker-debts.pay', $other), [])->assertForbidden();
        $this->get(route('farm-stock.index'))->assertForbidden();
    }

    public function test_supervisor_cannot_pay_or_cancel_another_supervisors_debt(): void
    {
        $supervisor = Supervisor::factory()->create();
        $other = WorkerDebt::factory()->create(['supervisor_id' => Supervisor::factory()]);
        $this->actingAs(User::factory()->create(['user_type' => 'pengawas', 'supervisor_id' => $supervisor->id, 'permissions' => ['worker_debts' => ['read' => true, 'update' => true]]]));

        $this->postJson(route('worker-debts.cancel', $other))->assertNotFound();
        $this->postJson(route('worker-debts.pay', $other), ['paid_on' => today()->toDateString(), 'amount' => 1, 'method' => 'cash', 'request_token' => (string) Str::uuid()])->assertNotFound();
        $this->assertSame(50000, $other->balance());
    }

    public function test_new_ledgers_require_authentication_and_explicit_permissions(): void
    {
        foreach (['buyer-prices.index', 'farm-stock.index', 'worker-debts.index'] as $route) {
            $this->get(route($route))->assertRedirect(route('login'));
        }
        $this->actingAs(User::factory()->create(['user_type' => 'admin', 'permissions' => []]));
        foreach (['buyer-prices.index', 'farm-stock.index', 'worker-debts.index'] as $route) {
            $this->get(route($route))->assertForbidden();
        }
        foreach (['buyer-prices.store', 'farm-stock.store', 'worker-debts.store'] as $route) {
            $this->postJson(route($route), [])->assertForbidden();
        }
    }

    public function test_usage_history_prevents_assignment_dates_from_excluding_recorded_movements(): void
    {
        $this->travelTo(now()->setDate(2026, 12, 13)->midDay());
        $this->actingAs(User::factory()->create(['is_super_admin' => true]));
        $input = FarmInput::factory()->create();
        FarmInputMovement::factory()->create(['farm_input_id' => $input->id]);
        $assignment = Assignment::factory()->create(['starts_on' => '2026-12-01']);
        $this->post(route('farm-stock.store'), $this->stockPayload($input, ['kind' => 'usage', 'quantity' => '10', 'assignment_id' => $assignment->id]))->assertSessionHasNoErrors();

        $this->patchJson(route('master.update', ['penugasan', $assignment->id]), ['starts_on' => '2026-12-14'])->assertUnprocessable()->assertJsonValidationErrors('starts_on');
        $this->patchJson(route('assignment.end', $assignment), ['ends_on' => '2026-12-12'])->assertUnprocessable()->assertJsonValidationErrors('ends_on');
        $this->deleteJson(route('master.destroy', ['penugasan', $assignment->id]))->assertUnprocessable();
        $this->assertDatabaseHas('assignments', ['id' => $assignment->id, 'starts_on' => '2026-12-01 00:00:00']);
    }

    public function test_backdated_usage_cannot_consume_stock_already_used_before_a_later_receipt(): void
    {
        $this->travelTo(now()->setDate(2026, 12, 13)->midDay());
        $this->actingAs(User::factory()->create(['is_super_admin' => true]));
        $input = FarmInput::factory()->create();
        $assignment = Assignment::factory()->create(['starts_on' => '2026-12-01']);
        $this->post(route('farm-stock.store'), $this->stockPayload($input, ['movement_on' => '2026-12-01']))->assertSessionHasNoErrors();
        $this->post(route('farm-stock.store'), $this->stockPayload($input, ['kind' => 'usage', 'movement_on' => '2026-12-05', 'quantity' => '100', 'assignment_id' => $assignment->id]))->assertSessionHasNoErrors();
        $this->post(route('farm-stock.store'), $this->stockPayload($input, ['kind' => 'incoming', 'movement_on' => '2026-12-10']))->assertSessionHasNoErrors();

        $this->postJson(route('farm-stock.store'), $this->stockPayload($input, ['kind' => 'usage', 'movement_on' => '2026-12-03', 'quantity' => '1', 'assignment_id' => $assignment->id]))->assertUnprocessable()->assertJsonValidationErrors('quantity');

        $this->assertSame(10000, $input->stockHundredths());
    }

    public function test_installment_payment_allocation_and_cancellation_restore_monthly_balances(): void
    {
        $this->actingAs(User::factory()->create(['is_super_admin' => true]));
        $worker = Worker::factory()->create();
        $this->post(route('worker-debts.store'), $this->debtPayload($worker))->assertSessionHasNoErrors();
        $debt = WorkerDebt::firstOrFail();
        $this->post(route('worker-debts.pay', $debt), ['paid_on' => today()->toDateString(), 'amount' => 20000, 'method' => 'transfer', 'request_token' => (string) Str::uuid()])->assertSessionHasNoErrors();

        $balances = array_values($debt->installmentBalances());
        $this->assertSame(['paid' => 12500, 'remaining' => 0], $balances[0]);
        $this->assertSame(['paid' => 7500, 'remaining' => 5000], $balances[1]);
        $this->get(route('worker-debts.index'))->assertOk()->assertSee('Dibayar');
        $this->post(route('worker-debts.cancel-payment', WorkerDebtPayment::firstOrFail()))->assertSessionHasNoErrors();
        $this->assertSame(50000, $debt->fresh()->balance());
    }

    public function test_ledger_pages_escape_untrusted_names_and_reject_forged_principal(): void
    {
        $owner = User::factory()->create(['is_super_admin' => true]);
        $this->actingAs($owner);
        $worker = Worker::factory()->create(['name' => '<script>bad()</script>']);
        $payload = $this->debtPayload($worker) + ['principal' => 1, 'created_by' => 99999, 'cancelled_at' => now()->toDateTimeString()];

        $this->post(route('worker-debts.store'), $payload)->assertSessionHasNoErrors();

        $this->assertDatabaseHas('worker_debts', ['principal' => 50000, 'created_by' => $owner->id, 'cancelled_at' => null]);
        $this->get(route('worker-debts.index'))->assertOk()->assertSee($worker->name)->assertDontSee($worker->name, false);
    }

    /** @param array<string, mixed> $overrides
     * @return array<string, mixed>
     */
    private function stockPayload(FarmInput $input, array $overrides = []): array
    {
        return array_replace(['farm_input_id' => $input->id, 'movement_on' => today()->toDateString(), 'kind' => 'opening', 'quantity' => '100.00', 'unit_price' => 10000, 'request_token' => (string) Str::uuid()], $overrides);
    }

    /** @param array<string, mixed> $overrides
     * @return array<string, mixed>
     */
    private function debtPayload(Worker $worker, array $overrides = []): array
    {
        return array_replace(['worker_id' => $worker->id, 'kind' => 'fertilizer', 'issued_on' => today()->toDateString(), 'total_cost' => 100000, 'description' => 'Siklus baru', 'request_token' => (string) Str::uuid()], $overrides);
    }
}
