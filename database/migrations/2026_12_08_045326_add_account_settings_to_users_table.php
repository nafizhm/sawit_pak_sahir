<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('user_type', 20)->nullable();
            $table->boolean('active')->default(true);
            $table->foreignId('worker_id')->nullable()->unique()->constrained('workers');
            $table->json('permissions')->nullable();
        });

        DB::table('users')->where('is_super_admin', true)->update(['user_type' => 'admin']);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('worker_id');
            $table->dropColumn(['user_type', 'active', 'permissions']);
        });
    }
};
