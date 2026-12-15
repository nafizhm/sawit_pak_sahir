<?php

namespace Database\Factories;

use App\Models\FarmInput;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<FarmInput>
 */
class FarmInputFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->unique()->word(), 'type' => 'fertilizer', 'unit' => 'kg', 'reference_price' => 10000, 'active' => true,
        ];
    }
}
