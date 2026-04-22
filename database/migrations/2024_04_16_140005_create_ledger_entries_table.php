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
        Schema::create('ledger_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('transaction_id')->constrained('transactions');
            $table->foreignId('wallet_id')->constrained('wallets')->nullable();
            $table->string('entry_type', 10); // debit / credit
            $table->bigInteger('amount');
            $table->string('currency', 3);
            $table->timestamp('created_at')->useCurrent();
        });

        Schema::table('ledger_entries', function (Blueprint $table) {
            $table->index('transaction_id', 'idx_ledger_tx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ledger_entries');
    }
};
