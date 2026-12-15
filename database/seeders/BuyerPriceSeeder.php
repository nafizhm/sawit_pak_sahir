<?php

namespace Database\Seeders;

use App\Models\BuyerPrice;
use Illuminate\Database\Seeder;

class BuyerPriceSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        BuyerPrice::factory()->create();
    }
}
