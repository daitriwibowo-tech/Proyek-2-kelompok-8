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
        Schema::create('technician_repair_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('repair_schedule_id')->constrained('repair_schedules', 'id')->onDelete('cascade');
            $table->foreignId('technician_id')->constrained('users', 'id')->onDelete('cascade');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('technician_repair_assignments');
    }
};