<?php

namespace Database\Seeders;

use App\Models\FarmInputMovement;
use Illuminate\Database\Seeder;

class FarmInputMovementSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        FarmInputMovement::factory()->create();
    }
}
