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
        Schema::create('dryer_device_targets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('dryer_id')->constrained('dryers', 'id')->onDelete('cascade');
            $table->foreignId('iot_partner_id')->constrained('iot_partners', 'id')->onDelete('cascade');
            $table->timestamp('sent_at', 0)->nullable();
            $table->timestamp('confirmed_at', 0)->nullable();
            $table->timestamps();
            $table->unique(['dryer_id', 'iot_partner_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('dryer_device_targets');
    }
};