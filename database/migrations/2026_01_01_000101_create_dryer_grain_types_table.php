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
        Schema::create('dryer_grain_types', function (Blueprint $table) {
            $table->id();
            $table->foreignId('dryer_id')->constrained('dryers', 'id')->onDelete('cascade');
            $table->foreignId('grain_type_id')->constrained('grain_types', 'id');
            $table->decimal('weight_composition', 10, 2);
            $table->decimal('percent_composition', 5, 2);
            $table->timestamps();
            $table->unique(['dryer_id', 'grain_type_id']);
            $table->index('dryer_id');
            $table->index('grain_type_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('dryer_grain_types');
    }
};