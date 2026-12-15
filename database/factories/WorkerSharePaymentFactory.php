<?php

namespace Database\Factories;

use App\Models\User;
use App\Models\WorkerSharePayment;
use App\Models\WorkerShareSlip;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<WorkerSharePayment>
 */
class WorkerSharePaymentFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'worker_share_slip_id' => WorkerShareSlip::factory(), 'paid_on' => today()->toDateString(), 'amount' => 1000, 'method' => 'cash', 'request_token' => fake()->uuid(), 'created_by' => User::factory(),
        ];
    }
}
