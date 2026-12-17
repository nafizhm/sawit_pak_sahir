<?php

namespace Tests\Feature;

use App\Models\Assignment;
use App\Models\FinancialTransaction;
use App\Models\Plot;
use App\Models\Supervisor;
use App\Models\TransactionCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class UnifiedExpenseEntryTest extends TestCase
{
    use RefreshDatabase;

    public function test_cash_book_expense_is_the_same_record_in_operating_expenses(): void
    {
        $this->actingAs(User::factory()->create(['is_super_admin' => true]));
        $assignment = Assignment::factory()->create(['supervisor_id' => Supervisor::factory()]);
        $category = TransactionCategory::factory()->create(['type' => 'expense']);
        $payload = ['transaction_type' => 'expense', 'transaction_category_id' => $category->id, 'plot_id' => $assignment->plot_id,
            'transaction_date' => today()->toDateString(), 'amount' => '250.000', 'description' => 'Pengeluaran satu pintu'];

        $this->postJson(route('finance.transactions.store'), $payload)->assertOk();
        $expense = FinancialTransaction::firstOrFail();
        $this->assertDatabaseCount('financial_transactions', 1);
        $this->assertDatabaseHas('financial_transactions', ['id' => $expense->id, 'plot_id' => $assignment->plot_id, 'supervisor_id' => $assignment->supervisor_id, 'amount' => 250000]);
        $this->get(route('finance.transactions.index'))->assertOk()->assertViewHas('expense', 250000)->assertSee('Pengeluaran satu pintu');
        $this->get(route('operating-expenses.index'))->assertOk()->assertViewHas('total', 250000)->assertViewHas('count', 1)
            ->assertSee($assignment->plot->name)->assertSee('Pengeluaran satu pintu')->assertDontSee('finance-add-button', false);
        $this->get(route('finance.transactions.edit', $expense))->assertOk()->assertSee('name="plot_id"', false)->assertSee($assignment->plot->name);

        $this->patchJson(route('finance.transactions.update', $expense), array_replace($payload, ['amount' => 300000]))->assertOk();
        $this->assertDatabaseCount('financial_transactions', 1);
        $this->get(route('operating-expenses.index'))->assertOk()->assertViewHas('total', 300000);
        $this->deleteJson(route('finance.transactions.destroy', $expense))->assertOk();
        $this->get(route('operating-expenses.index'))->assertOk()->assertViewHas('total', 0)->assertViewHas('count', 0);
    }

    public function test_general_expenses_and_attachments_appear_in_both_pages_but_income_does_not(): void
    {
        Storage::fake('attachments');
        $this->actingAs(User::factory()->create(['is_super_admin' => true]));
        $category = TransactionCategory::factory()->create(['type' => 'expense']);
        $payload = ['transaction_type' => 'expense', 'transaction_category_id' => $category->id,
            'transaction_date' => today()->toDateString(), 'amount' => 50000, 'description' => 'Biaya umum dari buku kas',
            'attachment' => UploadedFile::fake()->create('nota.pdf', 1, 'application/pdf')];

        $this->post(route('finance.transactions.store'), $payload, ['Accept' => 'application/json'])->assertOk();
        $expense = FinancialTransaction::firstOrFail();
        $this->assertNull($expense->plot_id);
        Storage::disk('attachments')->assertExists($expense->attachment_path);
        FinancialTransaction::factory()->create(['transaction_category_id' => TransactionCategory::factory()->create(['type' => 'income'])->id, 'description' => 'Pemasukan bukan biaya']);
        $this->get(route('operating-expenses.index'))->assertOk()->assertViewHas('total', 50000)->assertViewHas('count', 1)
            ->assertSee('Umum / tanpa bidang')->assertSee('Biaya umum dari buku kas')->assertDontSee('Pemasukan bukan biaya');
        $this->get(route('operating-expenses.attachment', $expense->id))->assertOk()->assertHeader('Content-Type', 'application/pdf');
    }

    public function test_plot_is_expense_only_and_inactive_plots_cannot_be_newly_assigned(): void
    {
        $this->actingAs(User::factory()->create(['is_super_admin' => true]));
        $plot = Plot::factory()->create(['active' => false]);
        $expenseCategory = TransactionCategory::factory()->create(['type' => 'expense']);
        $incomeCategory = TransactionCategory::factory()->create(['type' => 'income']);
        $payload = ['transaction_type' => 'expense', 'transaction_category_id' => $expenseCategory->id, 'plot_id' => $plot->id,
            'transaction_date' => today()->toDateString(), 'amount' => 50000, 'description' => 'Validasi bidang'];

        $this->postJson(route('finance.transactions.store'), $payload)->assertUnprocessable()->assertJsonValidationErrors('plot_id');
        $this->postJson(route('finance.transactions.store'), array_replace($payload, ['plot_id' => 999999]))->assertUnprocessable()->assertJsonValidationErrors('plot_id');
        $this->postJson(route('finance.transactions.store'), array_replace($payload, ['transaction_type' => 'income', 'transaction_category_id' => $incomeCategory->id]))
            ->assertUnprocessable()->assertJsonValidationErrors('plot_id');
        $this->assertDatabaseCount('financial_transactions', 0);
    }

    public function test_changing_date_reassigns_supervisor_and_clearing_plot_makes_expense_general(): void
    {
        $this->actingAs(User::factory()->create(['is_super_admin' => true]));
        $first = Assignment::factory()->create(['supervisor_id' => Supervisor::factory(), 'starts_on' => '2026-11-01', 'ends_on' => '2026-11-30']);
        $second = Assignment::factory()->create(['supervisor_id' => Supervisor::factory(), 'plot_id' => $first->plot_id, 'starts_on' => '2026-12-01', 'ends_on' => null]);
        $category = TransactionCategory::factory()->create(['type' => 'expense']);
        $payload = ['transaction_type' => 'expense', 'transaction_category_id' => $category->id, 'plot_id' => $first->plot_id,
            'transaction_date' => '2026-11-15', 'amount' => 50000, 'description' => 'Pindah tanggal'];

        $this->postJson(route('finance.transactions.store'), $payload)->assertOk();
        $expense = FinancialTransaction::firstOrFail();
        $this->assertSame($first->supervisor_id, $expense->supervisor_id);
        $this->patchJson(route('finance.transactions.update', $expense), array_replace($payload, ['transaction_date' => '2026-12-15']))->assertOk();
        $this->assertSame($second->supervisor_id, $expense->fresh()->supervisor_id);
        unset($payload['plot_id']);
        $this->patchJson(route('finance.transactions.update', $expense), $payload)->assertOk();
        $this->assertSame($first->plot_id, $expense->fresh()->plot_id);
        $this->patchJson(route('finance.transactions.update', $expense), $payload + ['plot_id' => null])->assertOk();
        $this->assertNull($expense->fresh()->plot_id);
        $this->assertNull($expense->fresh()->supervisor_id);
    }

    public function test_supervisor_sees_only_assigned_expenses_and_cannot_write_through_cash_book(): void
    {
        $assignment = Assignment::factory()->create(['supervisor_id' => Supervisor::factory()]);
        $category = TransactionCategory::factory()->create(['type' => 'expense']);
        FinancialTransaction::factory()->create(['plot_id' => $assignment->plot_id, 'supervisor_id' => $assignment->supervisor_id, 'transaction_category_id' => $category->id, 'amount' => 10000]);
        FinancialTransaction::factory()->create(['transaction_category_id' => $category->id, 'amount' => 999000, 'description' => 'Biaya umum milik pengelola']);
        $reader = User::factory()->create(['user_type' => 'pengawas', 'supervisor_id' => $assignment->supervisor_id,
            'permissions' => ['finance_transactions' => ['read' => true], 'operating_expenses' => ['read' => true]]]);

        $this->actingAs($reader)->get(route('operating-expenses.index'))->assertOk()->assertViewHas('total', 10000)->assertDontSee('Biaya umum milik pengelola');
        $this->postJson(route('finance.transactions.store'), ['transaction_type' => 'expense'])->assertForbidden();
    }
}
