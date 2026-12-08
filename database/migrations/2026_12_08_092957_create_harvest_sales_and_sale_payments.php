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
        Schema::create('harvest_sales', function (Blueprint $table) {
            $table->id();
            $table->string('invoice_number', 50)->nullable()->unique();
            $table->foreignId('harvest_id')->constrained();
            $table->string('buyer_name');
            $table->string('buyer_phone', 24)->nullable();
            $table->date('sale_date')->index();
            $table->date('pickup_date');
            $table->date('due_date')->nullable();
            $table->decimal('quantity_kg', 12, 2);
            $table->unsignedBigInteger('unit_price');
            $table->unsignedBigInteger('total_amount');
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
        Schema::create('sale_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('harvest_sale_id')->constrained();
            $table->foreignId('financial_transaction_id')->unique()->constrained();
            $table->date('paid_on');
            $table->unsignedBigInteger('amount');
            $table->string('method', 20);
            $table->string('reference')->nullable();
            $table->string('notes', 500)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sale_payments');
        Schema::dropIfExists('harvest_sales');
    }
};
