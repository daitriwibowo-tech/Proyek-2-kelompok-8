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
        Schema::create('agitator_thresholds', function (Blueprint $table) {
            $table->id();
            $table->foreignId('operation_type_id')->constrained('operation_types', 'id')->onDelete('cascade');
            $table->double('threshold_value');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('agitator_thresholds');
    }
};