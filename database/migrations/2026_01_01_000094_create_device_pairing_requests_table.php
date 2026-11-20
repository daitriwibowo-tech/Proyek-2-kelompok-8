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
        Schema::create('device_pairing_requests', function (Blueprint $table) {
            $table->id();
            $table->string('request_id', 100);
            $table->foreignId('iot_partner_id')->constrained('iot_partners', 'id')->onDelete('cascade');
            $table->foreignId('bed_dryer_id')->nullable()->constrained('bed_dryers', 'id');
            $table->foreignId('device_pairing_id')->nullable()->constrained('device_pairings', 'id');
            $table->enum('status', ['pending', 'sent', 'confirmed', 'failed', 'cancelled', 'timeout'])->default('pending');
            $table->json('payload')->nullable();
            $table->json('response')->nullable();
            $table->timestamp('sent_at', 0)->nullable();
            $table->timestamp('confirmed_at', 0)->nullable();
            $table->timestamp('timeout_at', 0)->nullable();
            $table->integer('retry_count')->default(0);
            $table->text('error_message')->nullable();
            $table->timestamps();
            $table->unique(['request_id']);
            $table->index(['status', 'created_at']);
            $table->index('request_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('device_pairing_requests');
    }
};