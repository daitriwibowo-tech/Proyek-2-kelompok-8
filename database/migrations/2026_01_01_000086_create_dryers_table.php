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
        Schema::create('dryers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('bed_dryer_id')->constrained('bed_dryers', 'id')->onDelete('cascade');
            $table->decimal('target_moisture', 5, 2);
            $table->date('start_date');
            $table->time('start_time');
            $table->decimal('initial_weight', 10, 2);
            $table->date('end_date')->nullable();
            $table->time('end_time')->nullable();
            $table->decimal('final_weight', 10, 2)->nullable();
            $table->foreignId('model_id')->nullable()->constrained('models', 'id')->nullOnDelete();
            $table->enum('status', ['on going', 'complete', 'on_finalization', 'pending'])->default('pending');
            $table->boolean('use_token')->default(false);
            $table->foreignId('pic_start')->nullable()->constrained('users', 'id')->nullOnDelete();
            $table->foreignId('pic_end')->nullable()->constrained('users', 'id')->nullOnDelete();
            $table->decimal('grain_length', 10, 4);
            $table->integer('actual_duration')->nullable();
            $table->integer('avg_estimated_duration')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('dryers');
    }
};