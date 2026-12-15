<?php

namespace Database\Seeders;

use App\Models\WorkerDebt;
use App\Models\WorkerDebtInstallment;
use Illuminate\Database\Seeder;

class WorkerDebtSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        WorkerDebt::factory()->has(WorkerDebtInstallment::factory()->count(4)->sequence(
            ['sequence' => 1, 'due_month' => today()->startOfMonth()->toDateString()],
            ['sequence' => 2, 'due_month' => today()->startOfMonth()->addMonths(1)->toDateString()],
            ['sequence' => 3, 'due_month' => today()->startOfMonth()->addMonths(2)->toDateString()],
            ['sequence' => 4, 'due_month' => today()->startOfMonth()->addMonths(3)->toDateString()],
        ), 'installments')->create();
    }
}
