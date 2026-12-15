<?php

namespace Database\Seeders;

use App\Models\HarvestShippingLog;
use Illuminate\Database\Seeder;

class HarvestShippingLogSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        HarvestShippingLog::factory()->create();
    }
}
