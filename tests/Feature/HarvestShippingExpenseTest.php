<?php

namespace Tests\Feature;

use App\Models\HarvestSale;
use App\Models\Supervisor;
use App\Models\TransactionCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HarvestShippingExpenseTest extends TestCase
{
    use RefreshDatabase;

    public function test_shipping_records_one_expense_at_250_per_kg_and_displays_it_on_dashboard(): void
    {
        $owner = User::factory()->create(['is_super_admin' => true]);
        $sale = HarvestSale::factory()->create(['quantity_kg' => '123.45']);
        $this->actingAs($owner);

        $this->patchJson(route('harvest-sales.shipping', $sale), ['is_shipped' => true])->assertOk();

        $expense = $sale->shippingExpense()->firstOrFail();
        $this->assertSame(30863, $expense->amount);
        $this->assertSame('expense', $expense->category->type);
        $this->assertSame($sale->harvest->plot_id, $expense->plot_id);
        $this->assertSame($sale->harvest->supervisor_id, $expense->supervisor_id);
        $this->assertSame($owner->id, $expense->created_by);
        $this->assertNotNull($sale->fresh()->shipped_at);
        $this->get(route('finance.transactions.index'))->assertOk()->assertViewHas('expense', 30863);
        $this->get(route('dashboard'))->assertOk()->assertSee('Biaya kirim bulan ini')->assertSee('Rp30.863');
        $this->patchJson(route('harvest-sales.shipping', $sale), ['is_shipped' => true])->assertOk();
        $this->assertDatabaseCount('financial_transactions', 1);
        $this->assertSame($expense->id, $sale->shippingExpense()->firstOrFail()->id);
    }

    public function test_cancel_and_reship_remove_and_recreate_the_expense_with_updated_weight(): void
    {
        $this->actingAs(User::factory()->create(['is_super_admin' => true]));
        $sale = HarvestSale::factory()->create();
        $this->patchJson(route('harvest-sales.shipping', $sale), ['is_shipped' => true])->assertOk();

        $this->patchJson(route('harvest-sales.shipping', $sale), ['is_shipped' => false])->assertOk();

        $this->assertNull($sale->fresh()->shipped_at);
        $this->assertDatabaseCount('financial_transactions', 0);
        $sale->update(['quantity_kg' => '200.00']);
        $this->patchJson(route('harvest-sales.shipping', $sale), ['is_shipped' => true])->assertOk();
        $this->assertSame(50000, $sale->shippingExpense()->firstOrFail()->amount);
        $this->assertDatabaseCount('financial_transactions', 1);
    }

    public function test_invalid_shipping_category_rolls_back_status_and_expense(): void
    {
        $this->actingAs(User::factory()->create(['is_super_admin' => true]));
        $sale = HarvestSale::factory()->create();
        TransactionCategory::factory()->create(['name' => 'Biaya Kirim Panen', 'type' => 'income']);

        $this->patchJson(route('harvest-sales.shipping', $sale), ['is_shipped' => true])
            ->assertUnprocessable()->assertJsonValidationErrors('is_shipped');

        $this->assertNull($sale->fresh()->shipped_at);
        $this->assertDatabaseCount('financial_transactions', 0);
    }

    public function test_future_pickup_cannot_create_shipping_expense(): void
    {
        $this->actingAs(User::factory()->create(['is_super_admin' => true]));
        $sale = HarvestSale::factory()->create(['pickup_date' => today()->addDay()]);

        $this->patchJson(route('harvest-sales.shipping', $sale), ['is_shipped' => true])->assertUnprocessable();

        $this->assertNull($sale->fresh()->shipped_at);
        $this->assertDatabaseCount('financial_transactions', 0);
    }

    public function test_shipping_expense_cannot_be_changed_or_deleted_through_finance_or_operating_expenses(): void
    {
        $this->actingAs(User::factory()->create(['is_super_admin' => true]));
        $sale = HarvestSale::factory()->create();
        $this->patchJson(route('harvest-sales.shipping', $sale), ['is_shipped' => true])->assertOk();
        $expense = $sale->shippingExpense()->firstOrFail();
        $payload = ['transaction_type' => 'expense', 'transaction_category_id' => $expense->transaction_category_id,
            'transaction_date' => today()->toDateString(), 'amount' => 1, 'description' => 'Changed', 'plot_id' => $expense->plot_id];

        $this->patchJson(route('finance.transactions.update', $expense), $payload)->assertUnprocessable();
        $this->deleteJson(route('finance.transactions.destroy', $expense))->assertUnprocessable();
        $this->patchJson(route('operating-expenses.update', $expense), $payload)->assertUnprocessable();
        $this->deleteJson(route('operating-expenses.destroy', $expense))->assertUnprocessable();

        $this->assertSame(25000, $expense->fresh()->amount);
        $this->assertNotNull($sale->fresh()->shipped_at);
    }

    public function test_shipping_expenses_respect_supervisor_scope_and_update_permission(): void
    {
        $sale = HarvestSale::factory()->create();
        $account = User::factory()->create(['user_type' => 'pengawas', 'supervisor_id' => Supervisor::factory(), 'permissions' => ['harvest_sales' => ['read' => true, 'update' => true]]]);
        $this->actingAs($account)->patchJson(route('harvest-sales.shipping', $sale), ['is_shipped' => true])->assertNotFound();
        $account->forceFill(['permissions' => ['harvest_sales' => ['read' => true]]])->save();
        $this->patchJson(route('harvest-sales.shipping', $sale), ['is_shipped' => true])->assertForbidden();
        $this->assertDatabaseCount('financial_transactions', 0);
    }
}
