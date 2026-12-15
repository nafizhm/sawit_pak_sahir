<?php

namespace Database\Factories;

use App\Models\HarvestSale;
use App\Models\User;
use App\Models\WorkerShareSlip;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<WorkerShareSlip>
 */
class WorkerShareSlipFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'harvest_sale_id' => HarvestSale::factory()->state(['calculation_version' => 'installment_v1']),
            'active_sale_id' => fn (array $attributes) => $attributes['harvest_sale_id'],
            'number' => 'BH-'.fake()->unique()->uuid(), 'revision' => 1,
            'worker_id' => fn (array $attributes) => HarvestSale::findOrFail($attributes['harvest_sale_id'])->harvest->worker_id,
            'supervisor_id' => fn (array $attributes) => HarvestSale::findOrFail($attributes['harvest_sale_id'])->harvest->supervisor_id,
            'plot_id' => fn (array $attributes) => HarvestSale::findOrFail($attributes['harvest_sale_id'])->harvest->plot_id,
            'sale_date' => today()->toDateString(), 'calculation_version' => 'installment_v1',
            'worker_name' => 'Pekerja Slip', 'plot_name' => 'Blok Slip', 'estate_name' => 'Kebun Slip', 'buyer_name' => 'PKS Slip',
            'quantity_kg' => '100.00', 'unit_price' => 2500, 'gross_amount' => 250000, 'shipping_amount' => 25000,
            'worker_share' => 112500, 'owner_share' => 112500, 'fertilizer_deduction' => 0, 'cash_advance_deduction' => 0,
            'net_payable' => 112500, 'deductions' => [], 'request_token' => fake()->uuid(), 'created_by' => User::factory(),
        ];
    }
}
