<?php

namespace Database\Factories;

use App\Models\Harvest;
use App\Models\HarvestSale;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<HarvestSale>
 */
class HarvestSaleFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'harvest_id' => Harvest::factory(),
            'invoice_number' => fake()->unique()->bothify('INV-##########'),
            'buyer_name' => fake()->company(),
            'sale_date' => today()->toDateString(),
            'pickup_date' => today()->toDateString(),
            'quantity_kg' => '100.00',
            'unit_price' => 2500,
            'total_amount' => 250000,
        ];
    }
}
