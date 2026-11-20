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
        Schema::create('grain_temperature_details', function (Blueprint $table) {
            $table->id();
            $table->foreignId('device_pairing_id')->constrained('device_pairings', 'id')->onDelete('cascade');
            $table->decimal('grain_temperature_value', 5, 2)->nullable();
            $table->date('date');
            $table->time('time');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('grain_temperature_details');
    }
};