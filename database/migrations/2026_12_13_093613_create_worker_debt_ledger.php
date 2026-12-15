<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('worker_debts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('worker_id')->constrained();
            $table->foreignId('plot_id')->nullable()->constrained();
            $table->foreignId('supervisor_id')->nullable()->constrained();
            $table->foreignId('farm_input_movement_id')->nullable()->unique()->constrained();
            $table->string('kind', 20);
            $table->date('issued_on');
            $table->unsignedBigInteger('total_cost');
            $table->unsignedBigInteger('principal');
            $table->string('worker_name');
            $table->string('description', 500);
            $table->uuid('request_token')->unique();
            $table->foreignId('created_by')->constrained('users');
            $table->timestamp('cancelled_at')->nullable();
            $table->foreignId('cancelled_by')->nullable()->constrained('users');
            $table->timestamps();
            $table->index(['worker_id', 'issued_on']);
        });
        Schema::create('worker_debt_installments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('worker_debt_id')->constrained();
            $table->unsignedTinyInteger('sequence');
            $table->date('due_month');
            $table->unsignedBigInteger('amount');
            $table->timestamps();
            $table->unique(['worker_debt_id', 'sequence']);
            $table->unique(['worker_debt_id', 'due_month']);
        });
        Schema::create('worker_debt_payments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('worker_debt_id')->constrained();
            $table->date('paid_on');
            $table->unsignedBigInteger('amount');
            $table->string('method', 20);
            $table->string('notes', 500)->nullable();
            $table->uuid('request_token')->unique();
            $table->foreignId('created_by')->constrained('users');
            $table->timestamp('cancelled_at')->nullable();
            $table->foreignId('cancelled_by')->nullable()->constrained('users');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('worker_debt_payments');
        Schema::dropIfExists('worker_debt_installments');
        Schema::dropIfExists('worker_debts');
    }
};
