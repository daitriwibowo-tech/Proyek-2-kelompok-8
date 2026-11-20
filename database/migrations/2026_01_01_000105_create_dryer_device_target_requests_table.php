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
        Schema::create('dryer_device_target_requests', function (Blueprint $table) {
            $table->id();
            $table->string('request_id', 50);
            $table->foreignId('dryer_id')->constrained('dryers', 'id')->onDelete('cascade');
            $table->foreignId('iot_partner_id')->constrained('iot_partners', 'id')->onDelete('cascade');
            $table->foreignId('dryer_device_target_id')->nullable()->constrained('dryer_device_targets', 'id')->nullOnDelete();
            $table->string('status')->default('pending');
            $table->json('payload')->nullable();
            $table->json('response')->nullable();
            $table->timestamp('sent_at', 0)->nullable();
            $table->timestamp('confirmed_at', 0)->nullable();
            $table->timestamp('timeout_at', 0)->nullable();
            $table->integer('retry_count')->default(0);
            $table->text('error_message')->nullable();
            $table->timestamps();
            $table->unique(['request_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('dryer_device_target_requests');
    }
};