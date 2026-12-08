<?php

namespace Database\Factories;

use App\Models\Assignment;
use App\Models\Harvest;
use App\Models\Supervisor;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Carbon;

/**
 * @extends Factory<Harvest>
 */
class HarvestFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'assignment_id' => Assignment::factory()->state(['supervisor_id' => Supervisor::factory()]),
            'plot_id' => fn (array $attributes) => Assignment::findOrFail($attributes['assignment_id'])->plot_id,
            'worker_id' => fn (array $attributes) => Assignment::findOrFail($attributes['assignment_id'])->worker_id,
            'supervisor_id' => fn (array $attributes) => Assignment::findOrFail($attributes['assignment_id'])->supervisor_id,
            'harvested_on' => today()->toDateString(),
            'period_end' => fn (array $attributes) => Carbon::parse($attributes['harvested_on'])->addDays(19)->toDateString(),
            'weight_kg' => '1250.50',
        ];
    }
}
