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
        Schema::create('token_use_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('dryer_id')->constrained('dryers', 'id')->onDelete('cascade');
            $table->foreignId('client_id')->constrained('clients', 'id')->onDelete('cascade');
            $table->integer('token_amount');
            $table->integer('balance_before');
            $table->integer('balance_after');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('token_use_histories');
    }
};