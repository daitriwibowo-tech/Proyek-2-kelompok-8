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
        Schema::create('dryer_details', function (Blueprint $table) {
            $table->id();
            $table->foreignId('dryer_id')->constrained('dryers', 'id')->onDelete('cascade');
            $table->decimal('inlet_temperature_avg', 6, 2)->nullable();
            $table->decimal('inlet_humidity_avg', 5, 2)->nullable();
            $table->boolean('or_agitator_status')->default(false);
            $table->decimal('moisture_avg', 5, 2)->nullable();
            $table->decimal('grain_temperature_avg', 5, 2)->nullable();
            $table->decimal('room_temperature_avg', 5, 2)->nullable();
            $table->integer('duration')->nullable();
            $table->date('date');
            $table->time('time');
            $table->decimal('room_humidity_avg', 5, 2)->nullable();
            $table->boolean('or_blower_status')->default(false);
            $table->decimal('air_flow_avg', 6, 2)->nullable();
            $table->timestamps();
            $table->unique(['dryer_id', 'date', 'time']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('dryer_details');
    }
};