<?php

namespace Tests\Feature;

use App\Models\FinancialTransaction;
use App\Models\TransactionCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FinanceTransactionFilterTest extends TestCase
{
    use RefreshDatabase;

    public function test_summary_filters_list_by_type_while_preserving_monthly_totals(): void
    {
        $this->actingAs(User::factory()->create(['is_super_admin' => true]));
        $income = TransactionCategory::factory()->create(['type' => 'income']);
        $expense = TransactionCategory::factory()->create(['type' => 'expense']);
        $receipt = FinancialTransaction::factory()->create(['transaction_category_id' => $income->id, 'transaction_date' => '2026-12-08', 'amount' => 200000, 'description' => 'Penerimaan panen terpilih']);
        $payment = FinancialTransaction::factory()->create(['transaction_category_id' => $expense->id, 'transaction_date' => '2026-12-09', 'amount' => 50000, 'description' => 'Pengeluaran terpilih']);
        FinancialTransaction::factory()->create(['transaction_category_id' => $income->id, 'transaction_date' => '2026-11-08', 'amount' => 999000, 'description' => 'Di luar bulan']);

        $this->get(route('finance.transactions.index', ['month' => '2026-12']))->assertOk()
            ->assertViewHas('transactions', fn ($rows) => $rows->count() === 2)
            ->assertSee(route('finance.transactions.index', ['month' => '2026-12', 'type' => 'income']))
            ->assertSee(route('finance.transactions.index', ['month' => '2026-12', 'type' => 'expense']));
        foreach (['income' => $receipt, 'expense' => $payment] as $type => $selected) {
            $this->get(route('finance.transactions.index', ['month' => '2026-12', 'type' => $type]))->assertOk()
                ->assertViewHas('transactions', fn ($rows) => $rows->pluck('id')->all() === [$selected->id])
                ->assertViewHas('income', 200000)->assertViewHas('expense', 50000)->assertViewHas('balance', 150000)
                ->assertSee($selected->description)->assertDontSee($type === 'income' ? $payment->description : $receipt->description)
                ->assertDontSee('Di luar bulan')->assertSee('Tampilkan semua transaksi')
                ->assertSee('name="type" value="'.$type.'"', false)
                ->assertSee('data-refresh-url="'.e(route('finance.transactions.index', ['month' => '2026-12', 'type' => $type])).'"', false);
        }
    }

    public function test_ajax_refresh_keeps_type_filter_and_shows_empty_state(): void
    {
        $this->actingAs(User::factory()->create(['is_super_admin' => true]));
        $category = TransactionCategory::factory()->create(['type' => 'income']);
        FinancialTransaction::factory()->create(['transaction_category_id' => $category->id, 'transaction_date' => '2026-12-01', 'amount' => 40000]);

        $this->get(route('finance.transactions.index', ['month' => '2026-12', 'type' => 'expense']), ['X-Requested-With' => 'XMLHttpRequest'])
            ->assertOk()->assertViewIs('admin.finance.transaction-list')
            ->assertViewHas('transactions', fn ($rows) => $rows->isEmpty())
            ->assertViewHas('income', 40000)->assertViewHas('expense', 0)
            ->assertSee('Daftar Pengeluaran')->assertSee('Belum ada pengeluaran pada bulan ini.');
    }

    public function test_invalid_transaction_filter_is_rejected(): void
    {
        $this->actingAs(User::factory()->create(['is_super_admin' => true]));

        $this->getJson(route('finance.transactions.index', ['type' => 'invalid']))->assertUnprocessable()->assertJsonValidationErrors('type');
    }
}
