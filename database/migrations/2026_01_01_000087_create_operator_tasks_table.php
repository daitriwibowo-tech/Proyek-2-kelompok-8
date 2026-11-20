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
        Schema::create('operator_tasks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_id')->constrained('clients', 'id')->onDelete('cascade');
            $table->foreignId('operator_id')->constrained('operators', 'id')->onDelete('cascade');
            $table->foreignId('bed_dryer_id')->constrained('bed_dryers', 'id')->onDelete('cascade');
            $table->string('status')->default('assigned');
            $table->text('notes')->nullable();
            $table->timestamp('started_at', 0)->nullable();
            $table->timestamp('completed_at', 0)->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('operator_tasks');
    }
};