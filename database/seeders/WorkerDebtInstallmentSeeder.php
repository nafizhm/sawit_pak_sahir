<?php

namespace Database\Seeders;

use App\Models\WorkerDebtInstallment;
use Illuminate\Database\Seeder;

class WorkerDebtInstallmentSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        WorkerDebtInstallment::factory()->create();
    }
}
