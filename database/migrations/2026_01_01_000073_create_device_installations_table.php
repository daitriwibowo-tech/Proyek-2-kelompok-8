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
        Schema::create('device_installations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('installation_schedule_id')->constrained('installation_schedules', 'id')->onDelete('cascade');
            $table->foreignId('iot_device_id')->constrained('iot_devices', 'id')->onDelete('cascade');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('device_installations');
    }
};