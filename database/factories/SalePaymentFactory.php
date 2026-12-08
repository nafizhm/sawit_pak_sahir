<?php

namespace Database\Factories;

use App\Models\FinancialTransaction;
use App\Models\HarvestSale;
use App\Models\SalePayment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SalePayment>
 */
class SalePaymentFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'harvest_sale_id' => HarvestSale::factory(),
            'financial_transaction_id' => FinancialTransaction::factory()->state(['amount' => 100000]),
            'paid_on' => today()->toDateString(),
            'amount' => 100000,
            'method' => 'transfer',
        ];
    }
}
