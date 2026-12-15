<?php

namespace Database\Factories;

use App\Models\FarmInput;
use App\Models\FarmInputMovement;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<FarmInputMovement>
 */
class FarmInputMovementFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'farm_input_id' => FarmInput::factory(), 'movement_on' => today()->toDateString(), 'kind' => 'incoming', 'quantity' => '100.00', 'unit_price' => 10000, 'input_name' => 'Pupuk uji', 'unit' => 'kg', 'request_token' => fake()->uuid(), 'created_by' => User::factory(),
        ];
    }
}
