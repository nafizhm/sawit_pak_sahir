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
        Schema::table('worker_debts', function (Blueprint $table): void {
            $table->string('attachment_path')->nullable();
            $table->string('attachment_mime', 50)->nullable();
        });
        Schema::table('financial_transactions', function (Blueprint $table): void {
            $table->foreignId('worker_debt_id')->nullable()->unique()->constrained('worker_debts')->restrictOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('financial_transactions', function (Blueprint $table): void {
            $table->dropForeign(['worker_debt_id']);
            $table->dropUnique(['worker_debt_id']);
            $table->dropColumn('worker_debt_id');
        });
        Schema::table('worker_debts', function (Blueprint $table): void {
            $table->dropColumn(['attachment_path', 'attachment_mime']);
        });
    }
};
