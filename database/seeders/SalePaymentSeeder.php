<?php

namespace Database\Seeders;

use App\Models\SalePayment;
use Illuminate\Database\Seeder;

class SalePaymentSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        if (app()->environment('local', 'testing')) {
            SalePayment::factory()->count(3)->create();
        }
    }
}
