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
        Schema::table('dryers', function (Blueprint $table) {
            $table->decimal('initial_moisture_ar', 5, 2)->nullable()->after('target_moisture');
            $table->decimal('final_moisture_ar', 5, 2)->nullable()->after('final_weight');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('dryers', function (Blueprint $table) {
            $table->dropColumn(['initial_moisture_ar', 'final_moisture_ar']);
        });
    }
};
