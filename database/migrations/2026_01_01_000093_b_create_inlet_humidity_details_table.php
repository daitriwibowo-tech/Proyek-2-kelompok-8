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
        Schema::create('inlet_humidity_details', function (Blueprint $table) {
            $table->id();
            $table->foreignId('device_pairing_id')->constrained('device_pairings', 'id')->onDelete('cascade');
            $table->decimal('inlet_humidity_value', 5, 2)->nullable();
            $table->date('date');
            $table->time('time');
            $table->timestamps();

            $table->index(['device_pairing_id', 'date', 'time']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('inlet_humidity_details');
    }
};
