<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('worker_share_slips', function (Blueprint $table): void {
            $table->id();
            $table->string('number', 60)->unique();
            $table->foreignId('harvest_sale_id')->constrained();
            $table->foreignId('active_sale_id')->nullable()->unique()->constrained('harvest_sales');
            $table->unsignedInteger('revision');
            $table->foreignId('worker_id')->constrained();
            $table->foreignId('supervisor_id')->constrained();
            $table->foreignId('plot_id')->constrained();
            $table->date('sale_date');
            $table->string('calculation_version', 32);
            $table->string('worker_name');
            $table->string('plot_name');
            $table->string('estate_name');
            $table->string('buyer_name');
            $table->decimal('quantity_kg', 12, 2);
            $table->unsignedBigInteger('unit_price');
            $table->unsignedBigInteger('gross_amount');
            $table->unsignedBigInteger('shipping_amount');
            $table->unsignedBigInteger('worker_share');
            $table->unsignedBigInteger('owner_share');
            $table->unsignedBigInteger('fertilizer_deduction');
            $table->unsignedBigInteger('cash_advance_deduction');
            $table->unsignedBigInteger('net_payable');
            $table->json('deductions');
            $table->uuid('request_token')->unique();
            $table->foreignId('created_by')->constrained('users');
            $table->timestamp('cancelled_at')->nullable();
            $table->foreignId('cancelled_by')->nullable()->constrained('users');
            $table->string('cancellation_reason', 500)->nullable();
            $table->timestamps();
            $table->unique(['harvest_sale_id', 'revision']);
            $table->index(['worker_id', 'sale_date']);
        });
        Schema::create('worker_share_payments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('worker_share_slip_id')->constrained();
            $table->date('paid_on');
            $table->unsignedBigInteger('amount');
            $table->string('method', 20);
            $table->string('reference')->nullable();
            $table->uuid('request_token')->unique();
            $table->foreignId('created_by')->constrained('users');
            $table->timestamp('cancelled_at')->nullable();
            $table->foreignId('cancelled_by')->nullable()->constrained('users');
            $table->string('cancellation_reason', 500)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('worker_share_payments');
        Schema::dropIfExists('worker_share_slips');
    }
};
