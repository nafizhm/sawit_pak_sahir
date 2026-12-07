<?php

namespace Database\Factories;

use App\Models\Estate;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Estate> */
class EstateFactory extends Factory
{
    public function definition(): array
    {
        return [
            'code' => fake()->unique()->bothify('LH-####'),
            'name' => fake()->company(),
            'location' => fake()->city(),
            'active' => true,
        ];
    }
}
