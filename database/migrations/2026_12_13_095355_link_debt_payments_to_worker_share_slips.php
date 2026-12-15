<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('worker_debt_payments', function (Blueprint $table): void {
            $table->foreignId('worker_share_slip_id')->nullable()->constrained();
            $table->unique(['worker_share_slip_id', 'worker_debt_id'], 'slip_debt_payment_unique');
        });
        Schema::table('harvest_sales', function (Blueprint $table): void {
            $table->uuid('request_token')->nullable()->unique();
            $table->string('attachment_path')->nullable();
            $table->string('attachment_mime', 50)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('harvest_sales', function (Blueprint $table): void {
            $table->dropUnique(['request_token']);
            $table->dropColumn(['request_token', 'attachment_path', 'attachment_mime']);
        });
        Schema::table('worker_debt_payments', function (Blueprint $table): void {
            $table->dropUnique('slip_debt_payment_unique');
            $table->dropConstrainedForeignId('worker_share_slip_id');
        });
    }
};
