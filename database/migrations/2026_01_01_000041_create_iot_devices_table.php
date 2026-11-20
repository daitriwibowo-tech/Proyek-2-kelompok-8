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
        Schema::create('iot_devices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('iot_type_id')->constrained('iot_types', 'id');
            $table->string('device_name');
            $table->enum('status', ['normal', 'broken', 'online', 'claimed'])->default('normal');
            $table->timestamp('last_ping_at', 0)->nullable();
            $table->timestamps();
            $table->unique(['device_name']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('iot_devices');
    }
};