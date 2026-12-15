<?php

namespace Database\Factories;

use App\Models\HarvestSale;
use App\Models\HarvestShippingLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<HarvestShippingLog>
 */
class HarvestShippingLogFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'harvest_sale_id' => HarvestSale::factory(), 'action' => 'shipped', 'recorded_at' => now(), 'quantity_kg' => '100.00', 'shipping_rate' => 250, 'amount' => 25000, 'created_by' => User::factory(),
        ];
    }
}
