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
        Schema::create('transaction_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100)->unique();
            $table->string('type', 10);
            $table->boolean('active')->default(true);
            $table->timestamps();
        });
        Schema::create('financial_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('transaction_category_id')->constrained();
            $table->date('transaction_date')->index();
            $table->unsignedBigInteger('amount');
            $table->string('description', 500);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('financial_transactions');
        Schema::dropIfExists('transaction_categories');
    }
};
