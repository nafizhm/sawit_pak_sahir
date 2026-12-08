<?php

namespace Database\Seeders;

use App\Models\TransactionCategory;
use Illuminate\Database\Seeder;

class OperatingExpenseCategorySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        foreach (['Pembelian Pupuk', 'Operasional Lainnya'] as $name) {
            TransactionCategory::firstOrCreate(['name' => $name], ['type' => 'expense', 'active' => true]);
        }
    }
}
