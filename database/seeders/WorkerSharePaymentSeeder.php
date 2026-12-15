<?php

namespace Database\Seeders;

use App\Models\WorkerSharePayment;
use Illuminate\Database\Seeder;

class WorkerSharePaymentSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        WorkerSharePayment::factory()->create();
    }
}
