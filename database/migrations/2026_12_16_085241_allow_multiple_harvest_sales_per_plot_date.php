<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('harvests', function (Blueprint $table): void {
            $table->index(['plot_id', 'harvested_on']);
        });
        Schema::table('harvests', function (Blueprint $table): void {
            $table->dropUnique(['plot_id', 'harvested_on']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('harvests', function (Blueprint $table): void {
            $table->unique(['plot_id', 'harvested_on']);
        });
        Schema::table('harvests', function (Blueprint $table): void {
            $table->dropIndex(['plot_id', 'harvested_on']);
        });
    }
};
