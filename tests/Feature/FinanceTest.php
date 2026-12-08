<?php

namespace Tests\Feature;

use App\Models\FinancialTransaction;
use App\Models\TransactionCategory;
use App\Models\User;
use App\Models\Worker;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class FinanceTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_manage_categories_using_modal_forms_and_json_saves(): void
    {
        $this->signInAsOwner();
        $this->get(route('finance.categories.index'))->assertOk()->assertSee('categories-table', false);
        $this->get(route('finance.categories.create'))->assertOk()->assertSee('data-finance-form', false);
        $payload = ['name' => 'Pupuk', 'type' => 'expense', 'active' => 1];
        $this->postJson(route('finance.categories.store'), $payload)->assertOk()->assertJsonPath('message', 'Kategori transaksi berhasil disimpan.');
        $category = TransactionCategory::whereName('Pupuk')->firstOrFail();
        $this->get(route('finance.categories.edit', $category))->assertOk()->assertSee('Pupuk');
        $this->patchJson(route('finance.categories.update', $category), array_replace($payload, ['name' => 'Pupuk Bulanan', 'active' => 0]))->assertOk();
        $this->assertDatabaseHas('transaction_categories', ['id' => $category->id, 'name' => 'Pupuk Bulanan', 'active' => false]);
        $this->deleteJson(route('finance.categories.destroy', $category))->assertOk();
        $this->assertDatabaseMissing('transaction_categories', ['id' => $category->id]);
    }

    public function test_used_categories_cannot_be_deleted_or_reclassify_existing_transactions(): void
    {
        $this->signInAsOwner();
        $category = TransactionCategory::factory()->create(['type' => 'income']);
        FinancialTransaction::factory()->create(['transaction_category_id' => $category->id]);
        $this->deleteJson(route('finance.categories.destroy', $category))->assertUnprocessable()->assertJsonValidationErrors('category');
        $this->patchJson(route('finance.categories.update', $category), ['name' => $category->name, 'type' => 'expense', 'active' => 1])->assertUnprocessable()->assertJsonValidationErrors('type');
        $this->patchJson(route('finance.categories.update', $category), ['name' => $category->name, 'type' => 'income', 'active' => 0])->assertOk();
        $this->assertDatabaseHas('transaction_categories', ['id' => $category->id, 'type' => 'income', 'active' => false]);
    }

    public function test_daily_transactions_default_to_today_and_totals_only_include_the_selected_date(): void
    {
        $this->travelTo(now()->setDate(2026, 12, 8)->midDay());
        $this->signInAsOwner();
        $income = TransactionCategory::factory()->create(['name' => 'Hasil Sawit', 'type' => 'income']);
        $expense = TransactionCategory::factory()->create(['name' => 'Biaya Pupuk', 'type' => 'expense']);
        FinancialTransaction::factory()->create(['transaction_category_id' => $income->id, 'amount' => 200000, 'description' => 'Penjualan hari ini']);
        FinancialTransaction::factory()->create(['transaction_category_id' => $expense->id, 'amount' => 50000, 'description' => 'Belanja hari ini']);
        FinancialTransaction::factory()->create(['transaction_category_id' => $income->id, 'transaction_date' => '2026-12-07', 'amount' => 500000, 'description' => 'Transaksi kemarin']);
        $this->get(route('finance.transactions.index'))->assertOk()->assertViewHas('date', '2026-12-08')
            ->assertViewHas('income', 200000)->assertViewHas('expense', 50000)->assertViewHas('balance', 150000)
            ->assertSee('Penjualan hari ini')->assertDontSee('Transaksi kemarin')->assertDontSee('jquery.dataTables', false);
        $this->get(route('finance.transactions.index', ['date' => '2026-12-07']))->assertOk()
            ->assertViewHas('income', 500000)->assertViewHas('expense', 0)->assertViewHas('balance', 500000)->assertSee('Transaksi kemarin')->assertDontSee('Belanja hari ini');
        $this->get(route('finance.transactions.index', ['date' => '2026-12-06']))->assertOk()->assertViewHas('balance', 0)->assertSee('Belum ada transaksi');
    }

    public function test_transactions_can_be_created_edited_and_deleted_and_creator_cannot_be_spoofed(): void
    {
        $owner = $this->signInAsOwner();
        $category = TransactionCategory::factory()->create(['type' => 'expense']);
        $this->get(route('finance.transactions.create', ['date' => '2026-12-07']))->assertOk()->assertSee('2026-12-07')->assertSee('data-save-spinner', false);
        $payload = ['transaction_type' => 'expense', 'transaction_category_id' => $category->id, 'transaction_date' => '2026-12-07', 'amount' => 25000, 'description' => 'Beli alat', 'created_by' => 999];
        $this->postJson(route('finance.transactions.store'), $payload)->assertOk();
        $transaction = FinancialTransaction::firstOrFail();
        $this->assertSame($owner->id, $transaction->created_by);
        $this->get(route('finance.transactions.edit', $transaction))->assertOk()->assertSee('Beli alat');
        $this->patchJson(route('finance.transactions.update', $transaction), array_replace($payload, ['amount' => 30000, 'transaction_date' => '2026-12-08']))->assertOk();
        $this->assertDatabaseHas('financial_transactions', ['id' => $transaction->id, 'amount' => 30000]);
        $this->assertSame('2026-12-08', $transaction->fresh()->transaction_date->toDateString());
        $this->get(route('finance.transactions.index', ['date' => '2026-12-08']))->assertViewHas('balance', -30000);
        $this->deleteJson(route('finance.transactions.destroy', $transaction))->assertOk();
        $this->assertDatabaseMissing('financial_transactions', ['id' => $transaction->id]);
        $this->get(route('finance.transactions.index', ['date' => '2026-12-08']))->assertViewHas('balance', 0);
    }

    public function test_inactive_category_is_rejected_for_new_transactions_but_existing_transaction_can_be_edited(): void
    {
        $this->signInAsOwner();
        $category = TransactionCategory::factory()->create(['active' => false]);
        $payload = ['transaction_type' => 'income', 'transaction_category_id' => $category->id, 'transaction_date' => today()->toDateString(), 'amount' => 10000, 'description' => 'Koreksi'];
        $this->postJson(route('finance.transactions.store'), $payload)->assertUnprocessable()->assertJsonValidationErrors('transaction_category_id');
        $transaction = FinancialTransaction::factory()->create(['transaction_category_id' => $category->id]);
        $this->get(route('finance.transactions.edit', $transaction))->assertOk()->assertSee($category->name);
        $this->patchJson(route('finance.transactions.update', $transaction), $payload)->assertOk();
        $this->assertDatabaseHas('financial_transactions', ['id' => $transaction->id, 'amount' => 10000]);
    }

    public function test_transaction_amount_date_category_and_duplicate_category_are_validated(): void
    {
        $this->signInAsOwner();
        $category = TransactionCategory::factory()->create();
        $payload = ['transaction_type' => 'income', 'transaction_category_id' => $category->id, 'transaction_date' => today()->toDateString(), 'amount' => 10000, 'description' => 'Transaksi'];
        foreach ([0, -100, '1.50', 1000000000000] as $amount) {
            $this->postJson(route('finance.transactions.store'), array_replace($payload, ['amount' => $amount]))->assertUnprocessable()->assertJsonValidationErrors('amount');
        }
        $this->postJson(route('finance.transactions.store'), array_replace($payload, ['transaction_date' => '2026-02-30']))->assertUnprocessable()->assertJsonValidationErrors('transaction_date');
        $this->postJson(route('finance.transactions.store'), array_replace($payload, ['transaction_category_id' => 9999]))->assertUnprocessable()->assertJsonValidationErrors('transaction_category_id');
        $this->postJson(route('finance.categories.store'), ['name' => $category->name, 'type' => 'income', 'active' => 1])->assertUnprocessable()->assertJsonValidationErrors('name');
        $this->getJson(route('finance.transactions.index', ['date' => 'invalid']))->assertUnprocessable()->assertJsonValidationErrors('date');
        $this->assertDatabaseCount('financial_transactions', 0);
    }

    public function test_read_only_finance_permissions_deny_every_write_and_hide_write_buttons(): void
    {
        $category = TransactionCategory::factory()->create();
        $transaction = FinancialTransaction::factory()->create(['transaction_category_id' => $category->id]);
        $this->get(route('finance.transactions.index'))->assertRedirect(route('login'));
        $reader = User::factory()->create(['user_type' => 'pengawas', 'permissions' => ['finance_transactions' => ['read' => true], 'finance_categories' => ['read' => true]]]);
        $this->actingAs($reader)->get(route('finance.transactions.index'))->assertOk()->assertDontSee('Tambah Transaksi')->assertDontSee('data-finance-delete=', false);
        $this->get(route('finance.categories.index'))->assertOk()->assertDontSee('Tambah Kategori');
        foreach (['categories' => $category, 'transactions' => $transaction] as $resource => $record) {
            $this->get(route('finance.'.$resource.'.create'))->assertForbidden();
            $this->get(route('finance.'.$resource.'.edit', $record))->assertForbidden();
            $this->postJson(route('finance.'.$resource.'.store'), [])->assertForbidden();
            $this->patchJson(route('finance.'.$resource.'.update', $record), [])->assertForbidden();
            $this->deleteJson(route('finance.'.$resource.'.destroy', $record))->assertForbidden();
        }
        $this->actingAs(User::factory()->create(['user_type' => 'pekerja', 'worker_id' => Worker::factory()]))->get(route('finance.transactions.index'))->assertForbidden();
        $this->get(route('finance.categories.index'))->assertForbidden();
    }

    public function test_all_daily_transactions_are_listed_and_html_input_is_escaped_in_fragments(): void
    {
        $this->signInAsOwner();
        $category = TransactionCategory::factory()->create(['name' => '<script>alert(1)</script>']);
        FinancialTransaction::factory()->count(21)->create(['transaction_category_id' => $category->id]);
        $transaction = FinancialTransaction::factory()->create(['transaction_category_id' => $category->id, 'description' => '<script>alert(2)</script>']);
        $this->get(route('finance.transactions.index'), ['X-Requested-With' => 'XMLHttpRequest'])->assertOk()
            ->assertViewHas('transactions', fn ($transactions) => $transactions->count() === 22)
            ->assertSee($transaction->description)->assertDontSee($transaction->description, false)->assertDontSee($category->name, false);
        $this->get(route('finance.categories.index'), ['X-Requested-With' => 'XMLHttpRequest'])->assertOk()->assertSee($category->name)->assertDontSee($category->name, false);
    }

    public function test_transaction_type_must_match_category_and_grouped_rupiah_is_saved_as_an_integer(): void
    {
        $this->signInAsOwner();
        $category = TransactionCategory::factory()->create(['type' => 'income']);
        $payload = ['transaction_type' => 'income', 'transaction_category_id' => $category->id, 'transaction_date' => today()->toDateString(), 'amount' => '1.250.000', 'description' => 'Panen'];
        $this->postJson(route('finance.transactions.store'), array_replace($payload, ['transaction_type' => 'expense']))->assertUnprocessable()->assertJsonValidationErrors('transaction_category_id');
        $this->postJson(route('finance.transactions.store'), $payload)->assertOk();
        $this->assertDatabaseHas('financial_transactions', ['amount' => 1250000]);
        foreach (['10abc', '1.50', '1,000', '1e6'] as $amount) {
            $this->postJson(route('finance.transactions.store'), array_replace($payload, ['amount' => $amount]))->assertUnprocessable()->assertJsonValidationErrors('amount');
        }
        $transaction = FinancialTransaction::firstOrFail();
        $this->get(route('finance.transactions.edit', $transaction))->assertOk()->assertSee('1.250.000')->assertSee('data-type="income"', false);
    }

    public function test_attachment_can_be_uploaded_viewed_replaced_and_deleted_with_the_transaction(): void
    {
        Storage::fake('local');
        $this->signInAsOwner();
        $category = TransactionCategory::factory()->create();
        $payload = ['transaction_type' => 'income', 'transaction_category_id' => $category->id, 'transaction_date' => today()->toDateString(), 'amount' => '150000', 'description' => 'Invoice panen'];
        $this->post(route('finance.transactions.store'), $payload + ['attachment' => UploadedFile::fake()->create('invoice.pdf', 100, 'application/pdf')], ['Accept' => 'application/json'])->assertOk();
        $transaction = FinancialTransaction::firstOrFail();
        $firstPath = $transaction->attachment_path;
        Storage::disk('local')->assertExists($firstPath);
        $this->get(route('finance.transactions.attachment', $transaction))->assertOk()->assertHeader('Content-Type', 'application/pdf')->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->get(route('finance.transactions.index'))->assertOk()->assertSee('Lihat lampiran');
        $this->patchJson(route('finance.transactions.update', $transaction), $payload)->assertOk();
        $this->assertSame($firstPath, $transaction->fresh()->attachment_path);
        $this->post(route('finance.transactions.update', $transaction), $payload + ['_method' => 'PATCH', 'attachment' => UploadedFile::fake()->create('bukti.jpg', 100, 'image/jpeg')], ['Accept' => 'application/json'])->assertOk();
        $newPath = $transaction->fresh()->attachment_path;
        Storage::disk('local')->assertMissing($firstPath);
        Storage::disk('local')->assertExists($newPath);
        $this->deleteJson(route('finance.transactions.destroy', $transaction))->assertOk();
        Storage::disk('local')->assertMissing($newPath);
    }

    public function test_attachments_are_private_and_invalid_or_oversized_uploads_are_rejected(): void
    {
        Storage::fake('local');
        $owner = $this->signInAsOwner();
        $category = TransactionCategory::factory()->create();
        $payload = ['transaction_type' => 'income', 'transaction_category_id' => $category->id, 'transaction_date' => today()->toDateString(), 'amount' => 1000, 'description' => 'Bukti'];
        foreach ([UploadedFile::fake()->create('script.html', 1, 'text/html'), UploadedFile::fake()->create('besar.pdf', 5121, 'application/pdf')] as $file) {
            $this->post(route('finance.transactions.store'), $payload + ['attachment' => $file], ['Accept' => 'application/json'])->assertUnprocessable()->assertJsonValidationErrors('attachment');
        }
        $this->post(route('finance.transactions.store'), array_replace($payload, ['transaction_type' => 'expense', 'attachment' => UploadedFile::fake()->create('invoice.pdf', 1, 'application/pdf')]), ['Accept' => 'application/json'])->assertUnprocessable();
        $this->assertSame([], Storage::disk('local')->allFiles());
        $transaction = FinancialTransaction::factory()->create();
        $this->get(route('finance.transactions.attachment', $transaction))->assertNotFound();
        $transaction->forceFill(['attachment_path' => 'transaction-attachments/test.pdf', 'attachment_mime' => 'application/pdf'])->save();
        Storage::disk('local')->put($transaction->attachment_path, '%PDF-1.4');
        $this->actingAs(User::factory()->create(['user_type' => 'admin']))->get(route('finance.transactions.attachment', $transaction))->assertForbidden();
        $this->actingAs($owner)->post(route('logout'));
        $this->get(route('finance.transactions.attachment', $transaction))->assertRedirect(route('login'));
    }

    private function signInAsOwner(): User
    {
        $owner = User::factory()->create(['is_super_admin' => true]);
        $this->actingAs($owner);

        return $owner;
    }
}
