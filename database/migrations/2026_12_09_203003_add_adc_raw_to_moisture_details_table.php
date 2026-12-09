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
        Schema::table('moisture_details', function (Blueprint $table) {
            $table->decimal('adc_raw', 10, 2)->nullable()->after('moisture_value');
            $table->decimal('moisture_raw', 5, 2)->nullable()->after('adc_raw');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('moisture_details', function (Blueprint $table) {
            $table->dropColumn(['adc_raw', 'moisture_raw']);
        });
    }
};
