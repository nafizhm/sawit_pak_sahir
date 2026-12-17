<?php

namespace Tests\Feature;

use App\Models\Assignment;
use App\Models\FinancialTransaction;
use App\Models\Plot;
use App\Models\Supervisor;
use App\Models\TransactionCategory;
use App\Models\User;
use Database\Seeders\OperatingExpenseCategorySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class OperatingExpenseTest extends TestCase
{
    use RefreshDatabase;

    public function test_operating_expense_crud_uses_one_finance_record_and_requires_a_plot(): void
    {
        $this->actingAs(User::factory()->create(['is_super_admin' => true]));
        $plot = Plot::factory()->create();
        $category = TransactionCategory::factory()->create(['type' => 'expense']);
        $this->get(route('operating-expenses.index'))->assertOk()->assertSee('Dari Tanggal')->assertSee('Sampai Tanggal');
        $this->get(route('operating-expenses.create'))->assertOk()->assertSee('name="plot_id"', false);
        $payload = $this->payload($plot, $category, ['amount' => '250.000']);
        $this->postJson(route('operating-expenses.store'), $payload)->assertOk();
        $expense = FinancialTransaction::firstOrFail();
        $this->assertDatabaseCount('financial_transactions', 1);
        $this->assertDatabaseHas('financial_transactions', ['id' => $expense->id, 'plot_id' => $plot->id, 'amount' => 250000]);
        $this->get(route('finance.transactions.index'))->assertOk()->assertViewHas('expense', 250000)->assertSee($plot->name);
        $this->get(route('operating-expenses.edit', $expense->id))->assertOk()->assertSee('250.000');
        $this->patchJson(route('operating-expenses.update', $expense->id), $this->payload($plot, $category, ['amount' => 300000]))->assertOk();
        $this->get(route('operating-expenses.index'))->assertViewHas('total', 300000);
        $income = TransactionCategory::factory()->create(['type' => 'income']);
        $this->patchJson(route('finance.transactions.update', $expense), ['transaction_type' => 'income', 'transaction_category_id' => $income->id, 'transaction_date' => today()->toDateString(), 'amount' => 300000, 'description' => 'Jangan ubah menjadi pemasukan'])->assertUnprocessable()->assertJsonValidationErrors('transaction_category_id');
        $this->deleteJson(route('master.destroy', ['bidang', $plot->id]))->assertUnprocessable();
        $this->deleteJson(route('operating-expenses.destroy', $expense->id))->assertOk();
        $this->assertDatabaseMissing('financial_transactions', ['id' => $expense->id]);
    }

    public function test_worker_and_date_range_filters_include_general_expenses_only_without_worker_filter(): void
    {
        $this->travelTo(now()->setDate(2026, 12, 8)->midDay());
        $this->actingAs(User::factory()->create(['is_super_admin' => true]));
        $plot = Plot::factory()->create();
        $other = Plot::factory()->create();
        $assignment = Assignment::factory()->create(['plot_id' => $plot->id, 'starts_on' => '2026-11-01']);
        $category = TransactionCategory::factory()->create(['type' => 'expense']);
        FinancialTransaction::factory()->count(17)->create(['plot_id' => $plot->id, 'transaction_category_id' => $category->id, 'transaction_date' => '2026-12-07', 'amount' => 1000]);
        FinancialTransaction::factory()->create(['plot_id' => $other->id, 'transaction_category_id' => $category->id, 'transaction_date' => '2026-12-08', 'amount' => 5000, 'description' => 'Biaya bidang lain']);
        FinancialTransaction::factory()->create(['plot_id' => $plot->id, 'transaction_category_id' => $category->id, 'transaction_date' => '2026-11-30', 'amount' => 9000]);
        FinancialTransaction::factory()->create(['transaction_category_id' => $category->id, 'amount' => 100000]);
        $this->get(route('operating-expenses.index'))->assertOk()->assertViewHas('total', 122000)->assertViewHas('count', 19);
        $this->get(route('operating-expenses.index', ['worker_id' => $assignment->worker_id, 'date_from' => '2026-12-07', 'date_to' => '2026-12-07']))->assertOk()->assertViewHas('total', 17000)->assertViewHas('count', 17)->assertDontSee('Biaya bidang lain');
        $this->get(route('operating-expenses.index', ['worker_id' => $assignment->worker_id, 'date_from' => '2026-11-30', 'date_to' => '2026-12-07']))->assertViewHas('total', 26000);
        $this->getJson(route('operating-expenses.index', ['date_from' => '2026-12-08', 'date_to' => '2026-12-01']))->assertUnprocessable()->assertJsonValidationErrors('date_to');
    }

    public function test_supervisors_are_limited_to_their_plots_and_costs_on_the_assigned_date(): void
    {
        $supervisor = Supervisor::factory()->create();
        $assignment = Assignment::factory()->create(['supervisor_id' => $supervisor->id]);
        $foreignAssignment = Assignment::factory()->create(['supervisor_id' => Supervisor::factory()]);
        $category = TransactionCategory::factory()->create(['type' => 'expense']);
        $foreignExpense = FinancialTransaction::factory()->create(['plot_id' => $foreignAssignment->plot_id, 'supervisor_id' => $foreignAssignment->supervisor_id, 'transaction_category_id' => $category->id, 'description' => 'Biaya rahasia lain']);
        $account = User::factory()->create(['user_type' => 'pengawas', 'supervisor_id' => $supervisor->id, 'permissions' => $this->permissions()]);
        $this->actingAs($account)->postJson(route('operating-expenses.store'), $this->payload($assignment->plot, $category))->assertOk();
        $this->assertDatabaseHas('financial_transactions', ['plot_id' => $assignment->plot_id, 'supervisor_id' => $supervisor->id]);
        $this->get(route('operating-expenses.index'))->assertOk()->assertViewHas('count', 1)->assertDontSee('Biaya rahasia lain');
        $this->get(route('operating-expenses.edit', $foreignExpense->id))->assertNotFound();
        $this->patchJson(route('operating-expenses.update', $foreignExpense->id), $this->payload($assignment->plot, $category))->assertNotFound();
        $this->deleteJson(route('operating-expenses.destroy', $foreignExpense->id))->assertNotFound();
        $this->get(route('operating-expenses.attachment', $foreignExpense->id))->assertNotFound();
        $this->postJson(route('operating-expenses.store'), $this->payload($foreignAssignment->plot, $category))->assertNotFound();
        $this->postJson(route('operating-expenses.store'), $this->payload($assignment->plot, $category, ['transaction_date' => today()->subDay()->toDateString()]))->assertUnprocessable()->assertJsonValidationErrors('plot_id');
    }

    public function test_invalid_categories_amounts_and_inactive_plots_are_rejected(): void
    {
        $this->actingAs(User::factory()->create(['is_super_admin' => true]));
        $plot = Plot::factory()->create();
        $category = TransactionCategory::factory()->create(['type' => 'income']);
        $this->postJson(route('operating-expenses.store'), $this->payload($plot, $category))->assertUnprocessable()->assertJsonValidationErrors('transaction_category_id');
        $category->update(['type' => 'expense']);
        $this->postJson(route('operating-expenses.store'), array_replace($this->payload($plot, $category), ['plot_id' => null]))->assertUnprocessable()->assertJsonValidationErrors('plot_id');
        foreach ([0, -1, '1.50', 'abc'] as $amount) {
            $this->postJson(route('operating-expenses.store'), $this->payload($plot, $category, ['amount' => $amount]))->assertUnprocessable()->assertJsonValidationErrors('amount');
        }
        $plot->update(['active' => false]);
        $this->postJson(route('operating-expenses.store'), $this->payload($plot, $category))->assertUnprocessable()->assertJsonValidationErrors('plot_id');
        $this->assertDatabaseCount('financial_transactions', 0);
    }

    public function test_uploads_are_private_and_preserved_until_replaced_or_deleted(): void
    {
        Storage::fake('local');
        $owner = User::factory()->create(['is_super_admin' => true]);
        $this->actingAs($owner);
        $plot = Plot::factory()->create();
        $category = TransactionCategory::factory()->create(['type' => 'expense']);
        $payload = $this->payload($plot, $category);
        $this->post(route('operating-expenses.store'), $payload + ['attachment' => UploadedFile::fake()->create('nota.pdf', 100, 'application/pdf')], ['Accept' => 'application/json'])->assertOk();
        $expense = FinancialTransaction::firstOrFail();
        $firstPath = $expense->attachment_path;
        Storage::disk('local')->assertExists($firstPath);
        $this->get(route('operating-expenses.attachment', $expense->id))->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->patchJson(route('operating-expenses.update', $expense->id), $payload)->assertOk();
        $this->assertSame($firstPath, $expense->fresh()->attachment_path);
        $this->post(route('operating-expenses.update', $expense->id), $payload + ['_method' => 'PATCH', 'attachment' => UploadedFile::fake()->create('foto.jpg', 100, 'image/jpeg')], ['Accept' => 'application/json'])->assertOk();
        $newPath = $expense->fresh()->attachment_path;
        Storage::disk('local')->assertMissing($firstPath);
        $this->deleteJson(route('operating-expenses.destroy', $expense->id))->assertOk();
        Storage::disk('local')->assertMissing($newPath);
        $this->post(route('operating-expenses.store'), $payload + ['attachment' => UploadedFile::fake()->create('bad.html', 1, 'text/html')], ['Accept' => 'application/json'])->assertUnprocessable()->assertJsonValidationErrors('attachment');
        $this->post(route('operating-expenses.store'), $payload + ['attachment' => UploadedFile::fake()->create('big.pdf', 5121, 'application/pdf')], ['Accept' => 'application/json'])->assertUnprocessable()->assertJsonValidationErrors('attachment');
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_read_permission_does_not_allow_writing_and_general_transactions_cannot_be_modified_here(): void
    {
        $plot = Plot::factory()->create();
        $category = TransactionCategory::factory()->create(['type' => 'expense']);
        $expense = FinancialTransaction::factory()->create(['plot_id' => $plot->id, 'transaction_category_id' => $category->id]);
        $this->get(route('operating-expenses.index'))->assertRedirect(route('login'));
        $this->actingAs(User::factory()->create(['user_type' => 'admin', 'permissions' => ['operating_expenses' => ['read' => true]]]))->get(route('operating-expenses.index'))->assertOk()->assertDontSee('Tambah Biaya');
        $this->postJson(route('operating-expenses.store'), $this->payload($plot, $category))->assertForbidden();
        $this->patchJson(route('operating-expenses.update', $expense->id), $this->payload($plot, $category))->assertForbidden();
        $this->deleteJson(route('operating-expenses.destroy', $expense->id))->assertForbidden();
        $general = FinancialTransaction::factory()->create(['transaction_category_id' => $category->id]);
        $this->actingAs(User::factory()->create(['is_super_admin' => true]))->get(route('operating-expenses.edit', $general->id))->assertNotFound();
        $this->deleteJson(route('operating-expenses.destroy', $general->id))->assertNotFound();
    }

    public function test_fertilizer_category_is_available_and_free_text_is_escaped(): void
    {
        $this->seed(OperatingExpenseCategorySeeder::class);
        $this->seed(OperatingExpenseCategorySeeder::class);
        $this->assertDatabaseCount('transaction_categories', 2);
        $this->actingAs(User::factory()->create(['is_super_admin' => true]));
        $this->get(route('operating-expenses.create'))->assertOk()->assertSee('Pembelian Pupuk');
        $expense = FinancialTransaction::factory()->create(['plot_id' => Plot::factory(), 'transaction_category_id' => TransactionCategory::whereName('Pembelian Pupuk')->firstOrFail()->id, 'description' => '<script>alert(1)</script>']);
        $this->get(route('operating-expenses.index'))->assertOk()->assertSee($expense->description)->assertDontSee($expense->description, false);
    }

    /** @return array<string, mixed> */
    private function payload(Plot $plot, TransactionCategory $category, array $overrides = []): array
    {
        return array_replace(['plot_id' => $plot->id, 'transaction_category_id' => $category->id, 'transaction_date' => today()->toDateString(), 'amount' => 250000, 'description' => 'Pembelian pupuk bidang ini'], $overrides);
    }

    /** @return array<string, array<string, bool>> */
    private function permissions(): array
    {
        return ['operating_expenses' => ['read' => true, 'create' => true, 'update' => true, 'delete' => true]];
    }
}
