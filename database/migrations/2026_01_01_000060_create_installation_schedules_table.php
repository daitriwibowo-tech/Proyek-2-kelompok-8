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
        Schema::create('installation_schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('orders', 'id')->onDelete('cascade');
            $table->foreignId('client_id')->constrained('clients', 'id')->onDelete('cascade');
            $table->date('scheduled_date')->nullable();
            $table->enum('status',[
                'SCHEDULED',
                'RESCHEDULED',
                'IN_PROGRESS',
                'ON_THE_WAY',
                'ARRIVED',
                'INSTALLING', 
                'COMPLETED',
                'FAILED', 
                'NO_RESPONSE',
            ])->default('SCHEDULED');
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('installation_schedules');
    }
};