<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('plots', function (Blueprint $table): void {
            $table->foreignId('estate_id')->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (DB::table('plots')->whereNull('estate_id')->exists()) {
            throw new RuntimeException('Rollback memerlukan lahan untuk setiap bidang. Data bidang tidak diubah otomatis.');
        }

        Schema::table('plots', function (Blueprint $table): void {
            $table->foreignId('estate_id')->nullable(false)->change();
        });
    }
};
