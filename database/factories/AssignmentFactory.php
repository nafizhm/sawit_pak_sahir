<?php

namespace Database\Factories;

use App\Models\Assignment;
use App\Models\Plot;
use App\Models\Worker;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Assignment> */
class AssignmentFactory extends Factory
{
    public function definition(): array
    {
        return [
            'plot_id' => Plot::factory(),
            'worker_id' => Worker::factory(),
            'starts_on' => today(),
        ];
    }
}
