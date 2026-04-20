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
        Schema::create('transfers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('transaction_id')->constrained('transactions');

            $table->foreignId('sender_id')->constrained('users');
            $table->foreignId('receiver_id')->constrained('users');

            $table->string('from_currency', 3);
            $table->string('to_currency', 3);

            $table->decimal('amount', 20, 2); // amount sender
            $table->decimal('converted_amount', 20, 2); // amount receiver

            $table->decimal('fx_rate', 18, 6);
            $table->decimal('fee', 20, 2);

            $table->string('status', 20); // pending, completed, failed

            $table->timestamp('created_at')->useCurrent();
        });

        Schema::table('transfers', function (Blueprint $table) {
            $table->index('sender_id', 'idx_transfer_sender');
            $table->index('receiver_id', 'idx_transfer_receiver');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('transfers');
    }
};
