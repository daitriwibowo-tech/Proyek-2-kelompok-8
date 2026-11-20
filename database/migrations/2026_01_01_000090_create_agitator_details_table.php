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
        Schema::create('agitator_details', function (Blueprint $table) {
            $table->id();
            $table->foreignId('device_pairing_id')->constrained('device_pairings', 'id')->onDelete('cascade');
            $table->boolean('agitator_status')->default(false);
            $table->date('date');
            $table->time('time');
            $table->decimal('agitator_value', 8, 2)->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('agitator_details');
    }
};