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
        Schema::create('wallets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users');
            $table->string('currency', 3); // MYR / IDR
            $table->decimal('balance', 20, 2)->default(0); // gunakan smallest unit
            $table->timestamp('created_at')->useCurrent();

            $table->unique(['user_id', 'currency']);
        });

        Schema::table('wallets', function (Blueprint $table) {
            $table->index('user_id', 'idx_wallet_user');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('wallets');
    }
};
