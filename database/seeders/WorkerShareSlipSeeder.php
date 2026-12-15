<?php

namespace Database\Seeders;

use App\Models\WorkerShareSlip;
use Illuminate\Database\Seeder;

class WorkerShareSlipSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        WorkerShareSlip::factory()->create();
    }
}
