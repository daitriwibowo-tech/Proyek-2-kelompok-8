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
        Schema::create('operator_task_viewers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('task_id')->constrained('operator_tasks', 'id')->onDelete('cascade');
            $table->foreignId('client_operator_id')->constrained('operators', 'id')->onDelete('cascade');
            $table->string('role')->default('viewer');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('operator_task_viewers');
    }
};