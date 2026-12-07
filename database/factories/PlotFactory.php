<?php

namespace Database\Factories;

use App\Models\Estate;
use App\Models\Plot;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Plot> */
class PlotFactory extends Factory
{
    public function definition(): array
    {
        return [
            'estate_id' => Estate::factory(),
            'code' => fake()->unique()->bothify('BD-####'),
            'name' => fake()->word(),
            'area' => 2.50,
            'planting_year' => 2020,
            'active' => true,
        ];
    }
}
