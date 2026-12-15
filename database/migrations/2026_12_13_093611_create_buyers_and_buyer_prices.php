<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('buyers', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('type', 20);
            $table->string('phone', 24)->nullable();
            $table->string('address')->nullable();
            $table->boolean('active')->default(true);
            $table->text('notes')->nullable();
            $table->timestamps();
        });
        Schema::create('buyer_prices', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('buyer_id')->constrained();
            $table->date('effective_on');
            $table->unsignedBigInteger('unit_price');
            $table->foreignId('created_by')->constrained('users');
            $table->timestamps();
            $table->unique(['buyer_id', 'effective_on']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('buyer_prices');
        Schema::dropIfExists('buyers');
    }
};
