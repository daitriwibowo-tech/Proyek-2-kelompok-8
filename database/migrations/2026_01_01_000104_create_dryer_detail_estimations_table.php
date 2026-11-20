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
        Schema::create('dryer_detail_estimations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('dryer_id')->constrained('dryers', 'id')->onDelete('cascade');
            $table->foreignId('dryer_detail_id')->constrained('dryer_details', 'id')->onDelete('cascade');
            $table->integer('estimated_duration')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('dryer_detail_estimations');
    }
};