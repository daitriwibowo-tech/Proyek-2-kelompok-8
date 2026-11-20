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
        Schema::create('paired_devices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('iot_partner_id')->unique()->constrained('iot_partners')->onDelete('cascade');
            $table->foreignId('bed_dryer_id')->constrained('bed_dryers')->onDelete('cascade');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('paired_devices');
    }
};
