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
        Schema::create('repair_schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ticket_client_id')->constrained('ticket_clients', 'id')->onDelete('cascade');
            $table->date('scheduled_date')->nullable();
            $table->string('status')->default('SCHEDULED');
            $table->text('note')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('repair_schedules');
    }
};