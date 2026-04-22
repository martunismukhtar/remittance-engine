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
        Schema::create('user_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->string('full_name');
            $table->date('date_of_birth');
            $table->text('address');
            $table->string('country', 2)->comment('MY for Malaysia, ID for Indonesia');
            $table->enum('id_type', ['KTP', 'passport'])->comment('KTP for Indonesian users, passport for Malaysian users');
            $table->string('id_number')->unique();
            $table->timestamps();

            // Add indexes for better query performance
            $table->index('user_id');
            $table->index('id_number');
            $table->index('country');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('user_profiles');
    }
};
