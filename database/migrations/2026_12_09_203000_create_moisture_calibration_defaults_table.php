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
        Schema::create('moisture_calibration_defaults', function (Blueprint $table) {
            $table->id();
            $table->foreignId('iot_partner_id')
                ->unique()
                ->constrained('iot_partners', 'id')
                ->onDelete('cascade');
            $table->decimal('hardware_dry_adc', 10, 2)->default(2760.00);
            $table->decimal('hardware_wet_adc', 10, 2)->default(-1190.00);
            $table->decimal('default_wet_adc', 10, 2)->default(1812.00);
            $table->decimal('default_wet_moisture', 5, 2)->default(15.41);
            $table->decimal('default_dry_adc', 10, 2)->default(2009.50);
            $table->decimal('default_dry_moisture', 5, 2)->default(11.67);
            $table->decimal('default_slope', 12, 8)->default(-0.01892800);
            $table->decimal('default_intercept', 10, 4)->default(49.7083);
            $table->unsignedInteger('calibration_batch_count')->default(0);
            $table->foreignId('last_dryer_id')
                ->nullable()
                ->constrained('dryers', 'id')
                ->nullOnDelete();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('moisture_calibration_defaults');
    }
};
