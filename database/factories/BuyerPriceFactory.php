<?php

namespace Database\Factories;

use App\Models\Buyer;
use App\Models\BuyerPrice;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<BuyerPrice>
 */
class BuyerPriceFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'buyer_id' => Buyer::factory(), 'effective_on' => today()->toDateString(), 'unit_price' => 2500, 'created_by' => User::factory(),
        ];
    }
}
