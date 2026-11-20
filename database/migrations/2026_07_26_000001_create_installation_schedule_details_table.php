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
        Schema::create('installation_schedule_details', function (Blueprint $table) {
            $table->id();
            $table->foreignId('installation_schedule_id')->constrained('installation_schedules', 'id')->onDelete('cascade');
            $table->foreignId('order_id')->constrained('orders', 'id')->onDelete('cascade');
            $table->integer('day_number')->default(1);
            $table->date('scheduled_date')->nullable();
            $table->integer('installed_quantity')->default(1);
            $table->string('status', 50)->default('PENDING_SCHEDULE');
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('installation_schedule_details');
    }
};
