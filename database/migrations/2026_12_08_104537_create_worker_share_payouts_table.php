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
        Schema::create('worker_share_payouts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('worker_id')->constrained()->restrictOnDelete();
            $table->date('period_month');
            $table->unsignedBigInteger('amount');
            $table->date('paid_on');
            $table->json('harvest_snapshot');
            $table->foreignId('confirmed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->unique(['worker_id', 'period_month']);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('worker_share_payouts');
    }
};
