<?php

namespace Database\Factories;

use App\Models\WorkerDebt;
use App\Models\WorkerDebtInstallment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<WorkerDebtInstallment>
 */
class WorkerDebtInstallmentFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'worker_debt_id' => WorkerDebt::factory(), 'sequence' => 1, 'due_month' => today()->startOfMonth()->toDateString(), 'amount' => 12500,
        ];
    }
}
