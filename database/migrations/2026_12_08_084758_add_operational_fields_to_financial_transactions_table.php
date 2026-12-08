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
        Schema::table('financial_transactions', function (Blueprint $table) {
            $table->foreignId('plot_id')->nullable()->constrained();
            $table->foreignId('supervisor_id')->nullable()->constrained();
            $table->index(['plot_id', 'transaction_date']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('financial_transactions', function (Blueprint $table) {
            $table->dropForeign(['plot_id']);
            $table->dropIndex(['plot_id', 'transaction_date']);
            $table->dropConstrainedForeignId('supervisor_id');
            $table->dropColumn('plot_id');
        });
    }
};
