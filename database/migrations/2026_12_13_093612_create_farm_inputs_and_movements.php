<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('farm_inputs', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('type', 20);
            $table->string('unit', 40);
            $table->unsignedBigInteger('reference_price');
            $table->boolean('active')->default(true);
            $table->text('notes')->nullable();
            $table->timestamps();
        });
        Schema::create('farm_input_movements', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('farm_input_id')->constrained();
            $table->date('movement_on');
            $table->string('kind', 20);
            $table->decimal('quantity', 14, 2);
            $table->unsignedBigInteger('unit_price');
            $table->string('input_name');
            $table->string('unit', 40);
            $table->foreignId('plot_id')->nullable()->constrained();
            $table->foreignId('assignment_id')->nullable()->constrained();
            $table->foreignId('worker_id')->nullable()->constrained();
            $table->foreignId('supervisor_id')->nullable()->constrained();
            $table->foreignId('correction_of')->nullable()->unique()->constrained('farm_input_movements');
            $table->uuid('request_token')->unique();
            $table->string('notes', 2000)->nullable();
            $table->foreignId('created_by')->constrained('users');
            $table->timestamps();
            $table->index(['farm_input_id', 'movement_on']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('farm_input_movements');
        Schema::dropIfExists('farm_inputs');
    }
};
