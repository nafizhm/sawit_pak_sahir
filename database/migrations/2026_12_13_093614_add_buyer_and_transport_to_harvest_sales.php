<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('harvest_sales', function (Blueprint $table): void {
            $table->foreignId('buyer_id')->nullable()->constrained();
            $table->unsignedBigInteger('shipping_rate')->nullable();
            $table->string('transporter_name')->nullable();
            $table->string('transporter_phone', 24)->nullable();
        });
        Schema::create('harvest_shipping_logs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('harvest_sale_id')->constrained();
            $table->string('action', 20);
            $table->timestamp('recorded_at');
            $table->decimal('quantity_kg', 12, 2);
            $table->unsignedBigInteger('shipping_rate');
            $table->unsignedBigInteger('amount');
            $table->string('transporter_name')->nullable();
            $table->string('transporter_phone', 24)->nullable();
            $table->foreignId('created_by')->constrained('users');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('harvest_shipping_logs');
        Schema::table('harvest_sales', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('buyer_id');
            $table->dropColumn(['shipping_rate', 'transporter_name', 'transporter_phone']);
        });
    }
};
