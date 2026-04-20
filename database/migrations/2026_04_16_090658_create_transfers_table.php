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
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->string('from_currency', 3); // MYR
            $table->string('to_currency', 3); // IDR
            $table->decimal('from_amount', 20, 2); // Amount in source currency
            $table->decimal('to_amount', 20, 2); // Amount in target currency (after conversion)
            $table->decimal('exchange_rate', 20, 6); // Exchange rate used
            $table->string('status', 20)->default('pending'); // pending, completed, failed
            $table->string('reference')->nullable()->unique(); // Reference number for tracking
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index('user_id');
            $table->index('status');
            $table->index(['from_currency', 'to_currency']);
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
