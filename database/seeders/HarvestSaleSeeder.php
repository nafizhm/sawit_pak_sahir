<?php

namespace Database\Seeders;

use App\Models\HarvestSale;
use Illuminate\Database\Seeder;

class HarvestSaleSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        if (app()->environment('local', 'testing')) {
            HarvestSale::factory()->count(3)->create();
        }
    }
}
