<?php

namespace Database\Seeders;

use App\Models\FinancialTransaction;
use Illuminate\Database\Seeder;

class FinancialTransactionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        if (app()->environment('local', 'testing')) {
            FinancialTransaction::factory()->count(5)->create();
        }
    }
}
