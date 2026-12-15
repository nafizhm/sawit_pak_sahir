<?php

namespace Database\Factories;

use App\Models\User;
use App\Models\Worker;
use App\Models\WorkerDebt;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<WorkerDebt>
 */
class WorkerDebtFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'worker_id' => Worker::factory(), 'worker_name' => 'Pekerja uji', 'kind' => 'fertilizer', 'issued_on' => today()->toDateString(), 'total_cost' => 100000, 'principal' => 50000, 'description' => 'Siklus pemupukan', 'request_token' => fake()->uuid(), 'created_by' => User::factory(),
        ];
    }
}
