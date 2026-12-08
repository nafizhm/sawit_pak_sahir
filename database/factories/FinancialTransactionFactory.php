<?php

namespace Database\Factories;

use App\Models\FinancialTransaction;
use App\Models\TransactionCategory;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<FinancialTransaction>
 */
class FinancialTransactionFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'transaction_category_id' => TransactionCategory::factory(),
            'transaction_date' => today()->toDateString(),
            'amount' => fake()->numberBetween(1000, 1000000),
            'description' => fake()->sentence(),
        ];
    }
}
