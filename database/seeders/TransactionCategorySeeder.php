<?php

namespace Database\Seeders;

use App\Models\TransactionCategory;
use Illuminate\Database\Seeder;

class TransactionCategorySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        foreach (['Penjualan Sawit' => 'income', 'Pupuk' => 'expense', 'Pestisida' => 'expense', 'Angkutan' => 'expense', 'Peralatan' => 'expense'] as $name => $type) {
            TransactionCategory::firstOrCreate(['name' => $name], ['type' => $type, 'active' => true]);
        }
    }
}
