<?php

namespace Database\Seeders;

use App\Models\WorkerDebtPayment;
use Illuminate\Database\Seeder;

class WorkerDebtPaymentSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        WorkerDebtPayment::factory()->create();
    }
}
