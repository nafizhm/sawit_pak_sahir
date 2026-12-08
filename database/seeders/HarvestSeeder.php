<?php

namespace Database\Seeders;

use App\Models\Harvest;
use Illuminate\Database\Seeder;

class HarvestSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        if (app()->environment('local', 'testing')) {
            Harvest::factory()->count(3)->create();
        }
    }
}
