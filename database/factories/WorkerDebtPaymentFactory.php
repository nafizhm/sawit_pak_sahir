<?php

namespace Database\Factories;

use App\Models\User;
use App\Models\WorkerDebt;
use App\Models\WorkerDebtPayment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<WorkerDebtPayment>
 */
class WorkerDebtPaymentFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'worker_debt_id' => WorkerDebt::factory(), 'paid_on' => today()->toDateString(), 'amount' => 1000, 'method' => 'cash', 'request_token' => fake()->uuid(), 'created_by' => User::factory(),
        ];
    }
}
