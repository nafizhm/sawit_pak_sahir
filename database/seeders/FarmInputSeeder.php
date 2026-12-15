<?php

namespace Database\Seeders;

use App\Models\FarmInput;
use Illuminate\Database\Seeder;

class FarmInputSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        FarmInput::factory()->create();
    }
}
