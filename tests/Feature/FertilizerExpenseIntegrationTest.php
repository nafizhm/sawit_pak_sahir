<?php

namespace Tests\Feature;

use App\Models\Assignment;
use App\Models\FinancialTransaction;
use App\Models\Supervisor;
use App\Models\TransactionCategory;
use App\Models\User;
use App\Models\Worker;
use App\Models\WorkerDebt;
use App\Models\WorkerDebtPayment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class FertilizerExpenseIntegrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_one_receipt_creates_full_expense_half_debt_and_four_installments_without_duplicate_files(): void
    {
        Storage::fake('attachments');
        $this->actingAs(User::factory()->create(['is_super_admin' => true]));
        $assignment = Assignment::factory()->create(['supervisor_id' => Supervisor::factory()]);
        $payload = $this->payload($assignment->worker);

        $this->post(route('worker-debts.store'), $payload + ['attachment' => UploadedFile::fake()->image('nota.jpg')])->assertSessionHasNoErrors();
        $debt = WorkerDebt::firstOrFail();
        $expense = $debt->financialTransaction()->firstOrFail();
        $this->assertSame(500000, $debt->principal);
        $this->assertSame(1000000, $expense->amount);
        $this->assertSame(500000, (int) $debt->installments()->sum('amount'));
        $this->assertSame(4, $debt->installments()->count());
        $this->assertSame($assignment->plot_id, $expense->plot_id);
        $this->assertSame($assignment->supervisor_id, $expense->supervisor_id);
        $this->assertSame('expense', $expense->category->type);
        $this->assertSame($debt->attachment_path, $expense->attachment_path);
        Storage::disk('attachments')->assertExists($debt->attachment_path);

        $this->post(route('worker-debts.store'), $payload + ['attachment' => UploadedFile::fake()->image('nota-ulang.jpg')])->assertSessionHasNoErrors();
        $this->assertDatabaseCount('worker_debts', 1);
        $this->assertDatabaseCount('financial_transactions', 1);
        $this->assertCount(1, Storage::disk('attachments')->allFiles());
        $this->get(route('finance.transactions.index'))->assertOk()->assertViewHas('expense', 1000000)->assertSee('NPK dan pestisida satu nota');
        $this->get(route('operating-expenses.index'))->assertOk()->assertViewHas('total', 1000000)->assertSee($assignment->plot->name);
        $this->get(route('worker-debts.index'))->assertOk()->assertSee('Lihat Nota Pembelian')->assertSee('name="attachment"', false)->assertSee('Rp500.000');
        $this->get(route('worker-debts.attachment', $debt))->assertOk()->assertHeader('Content-Type', 'image/jpeg')->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->get(route('finance.transactions.attachment', $expense))->assertOk();
        $this->get(route('operating-expenses.attachment', $expense->id))->assertOk();
    }

    public function test_cash_advance_does_not_create_fertilizer_operating_expense(): void
    {
        $this->actingAs(User::factory()->create(['is_super_admin' => true]));

        $this->post(route('worker-debts.store'), $this->payload(Worker::factory()->create(), ['kind' => 'cash_advance']))->assertSessionHasNoErrors();
        $this->assertSame(1000000, WorkerDebt::firstOrFail()->principal);
        $this->assertDatabaseCount('financial_transactions', 0);
        $this->assertDatabaseCount('worker_debt_installments', 0);
    }

    public function test_unassigned_worker_purchase_appears_as_general_expense(): void
    {
        $this->actingAs(User::factory()->create(['is_super_admin' => true]));

        $this->post(route('worker-debts.store'), $this->payload(Worker::factory()->create()))->assertSessionHasNoErrors();
        $this->assertNull(FinancialTransaction::firstOrFail()->plot_id);
        $this->get(route('operating-expenses.index'))->assertOk()->assertViewHas('total', 1000000)->assertSee('Umum / tanpa bidang');
    }

    public function test_failed_accounting_rolls_back_debt_installments_and_uploaded_receipt(): void
    {
        Storage::fake('attachments');
        $this->actingAs(User::factory()->create(['is_super_admin' => true]));
        TransactionCategory::factory()->create(['name' => 'Pembelian Pupuk', 'type' => 'income']);
        $payload = $this->payload(Worker::factory()->create());

        $this->post(route('worker-debts.store'), $payload + ['attachment' => UploadedFile::fake()->image('nota.jpg')])->assertSessionHasErrors('total_cost');
        $this->assertDatabaseCount('worker_debts', 0);
        $this->assertDatabaseCount('financial_transactions', 0);
        $this->assertDatabaseCount('worker_debt_installments', 0);
        $this->assertSame([], Storage::disk('attachments')->allFiles());
    }

    public function test_linked_expense_cannot_be_changed_or_deleted_from_cash_book_or_operating_expenses(): void
    {
        $this->actingAs(User::factory()->create(['is_super_admin' => true]));
        $assignment = Assignment::factory()->create();
        $this->post(route('worker-debts.store'), $this->payload($assignment->worker))->assertSessionHasNoErrors();
        $debt = WorkerDebt::firstOrFail();
        $expense = $debt->financialTransaction()->firstOrFail();
        $payload = ['transaction_type' => 'expense', 'transaction_category_id' => $expense->transaction_category_id,
            'transaction_date' => today()->toDateString(), 'plot_id' => $expense->plot_id, 'amount' => 500000, 'description' => 'Jangan diubah separuh'];

        $this->patchJson(route('finance.transactions.update', $expense), $payload)->assertUnprocessable()->assertJsonValidationErrors('transaction');
        $this->deleteJson(route('finance.transactions.destroy', $expense))->assertUnprocessable();
        $this->patchJson(route('operating-expenses.update', $expense->id), $payload)->assertUnprocessable()->assertJsonValidationErrors('expense');
        $this->deleteJson(route('operating-expenses.destroy', $expense->id))->assertUnprocessable();
        $this->assertSame(1000000, $expense->fresh()->amount);
        $this->assertSame(500000, $debt->fresh()->principal);
    }

    public function test_repayments_do_not_duplicate_expense_and_cancellation_preserves_receipt_history(): void
    {
        Storage::fake('attachments');
        $this->actingAs(User::factory()->create(['is_super_admin' => true]));
        $this->post(route('worker-debts.store'), $this->payload(Worker::factory()->create()) + ['attachment' => UploadedFile::fake()->create('nota.pdf', 1, 'application/pdf')])->assertSessionHasNoErrors();
        $debt = WorkerDebt::firstOrFail();
        $path = $debt->attachment_path;
        $this->post(route('worker-debts.pay', $debt), ['paid_on' => today()->toDateString(), 'amount' => 10000, 'method' => 'cash', 'request_token' => (string) Str::uuid()])->assertSessionHasNoErrors();
        $this->assertDatabaseCount('financial_transactions', 1);
        $this->postJson(route('worker-debts.cancel', $debt))->assertUnprocessable();
        $this->assertDatabaseCount('financial_transactions', 1);

        $payment = WorkerDebtPayment::firstOrFail();
        $this->post(route('worker-debts.cancel-payment', $payment))->assertSessionHasNoErrors();
        $this->assertDatabaseCount('financial_transactions', 1);
        $this->post(route('worker-debts.cancel', $debt))->assertSessionHasNoErrors();
        $this->post(route('worker-debts.cancel', $debt))->assertSessionHasNoErrors();
        $this->assertDatabaseCount('financial_transactions', 0);
        $this->assertNotNull($debt->fresh()->cancelled_at);
        Storage::disk('attachments')->assertExists($path);
        $this->get(route('worker-debts.attachment', $debt))->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->get(route('finance.transactions.index'))->assertViewHas('expense', 0);
    }

    public function test_receipt_access_is_limited_to_visible_debts(): void
    {
        Storage::fake('attachments');
        Storage::disk('attachments')->put('transaction-attachments/nota.pdf', '%PDF-1.4');
        $debt = WorkerDebt::factory()->create(['attachment_path' => 'transaction-attachments/nota.pdf', 'attachment_mime' => 'application/pdf']);
        $this->get(route('worker-debts.attachment', $debt))->assertRedirect(route('login'));
        $own = User::factory()->create(['user_type' => 'pekerja', 'worker_id' => $debt->worker_id, 'permissions' => ['worker_debts' => ['read' => true]]]);
        $this->actingAs($own)->get(route('worker-debts.attachment', $debt))->assertOk();
        $foreign = User::factory()->create(['user_type' => 'pekerja', 'worker_id' => Worker::factory(), 'permissions' => ['worker_debts' => ['read' => true]]]);
        $this->actingAs($foreign)->get(route('worker-debts.attachment', $debt))->assertNotFound();
        $this->actingAs(User::factory()->create(['user_type' => 'admin', 'permissions' => []]))->get(route('worker-debts.attachment', $debt))->assertForbidden();
    }

    public function test_invalid_and_oversized_receipts_are_rejected_without_records(): void
    {
        Storage::fake('attachments');
        $this->actingAs(User::factory()->create(['is_super_admin' => true]));
        $payload = $this->payload(Worker::factory()->create());

        foreach ([UploadedFile::fake()->create('script.html', 1, 'text/html'), UploadedFile::fake()->create('besar.pdf', 5121, 'application/pdf')] as $file) {
            $this->post(route('worker-debts.store'), $payload + ['attachment' => $file])->assertSessionHasErrors('attachment');
        }
        $this->assertDatabaseCount('worker_debts', 0);
        $this->assertDatabaseCount('financial_transactions', 0);
        $this->assertSame([], Storage::disk('attachments')->allFiles());
    }

    public function test_supervisor_debt_creation_posts_expense_only_for_their_assigned_worker(): void
    {
        Storage::fake('attachments');
        $assignment = Assignment::factory()->create(['supervisor_id' => Supervisor::factory()]);
        $account = User::factory()->create(['user_type' => 'pengawas', 'supervisor_id' => $assignment->supervisor_id,
            'permissions' => ['worker_debts' => ['read' => true, 'create' => true], 'operating_expenses' => ['read' => true]]]);
        $this->actingAs($account)->post(route('worker-debts.store'), $this->payload($assignment->worker))->assertSessionHasNoErrors();
        $this->assertSame($assignment->supervisor_id, FinancialTransaction::firstOrFail()->supervisor_id);
        $this->get(route('operating-expenses.index'))->assertOk()->assertViewHas('total', 1000000);
        $this->postJson(route('worker-debts.store'), $this->payload(Worker::factory()->create()) + ['attachment' => UploadedFile::fake()->image('nota.jpg')])->assertNotFound();
        $this->assertDatabaseCount('financial_transactions', 1);
        $this->assertSame([], Storage::disk('attachments')->allFiles());
    }

    /** @param array<string, mixed> $overrides
     * @return array<string, mixed>
     */
    private function payload(Worker $worker, array $overrides = []): array
    {
        return array_replace(['worker_id' => $worker->id, 'kind' => 'fertilizer', 'issued_on' => today()->toDateString(),
            'total_cost' => 1000000, 'description' => 'NPK dan pestisida satu nota', 'request_token' => (string) Str::uuid()], $overrides);
    }
}
