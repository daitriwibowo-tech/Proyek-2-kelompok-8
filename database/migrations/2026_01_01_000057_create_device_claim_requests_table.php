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
        Schema::create('device_claim_requests', function (Blueprint $table) {
            $table->id();
            $table->string('request_id');
            $table->foreignId('iot_device_id')->constrained('iot_devices', 'id')->onDelete('cascade');
            $table->foreignId('client_id')->constrained('clients', 'id')->onDelete('cascade');
            $table->foreignId('iot_partner_id')->constrained('iot_partners', 'id')->onDelete('cascade');
            $table->enum('status', ['pending', 'sent', 'confirmed', 'failed', 'timeout', 'cancelled'])->default('pending');
            $table->json('payload')->nullable();
            $table->json('response')->nullable();
            $table->timestamp('sent_at', 0)->nullable();
            $table->timestamp('confirmed_at', 0)->nullable();
            $table->timestamp('timeout_at', 0)->nullable();
            $table->integer('retry_count')->default(0);
            $table->string('error_message')->nullable();
            $table->timestamps();
            $table->unique(['request_id']);
            $table->index(['status', 'created_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('device_claim_requests');
    }
};