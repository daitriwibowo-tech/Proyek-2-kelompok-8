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
        Schema::table('moisture_sensor_calibrations', function (Blueprint $table) {
            $table->foreignId('dryer_id')
                ->nullable()
                ->after('iot_partner_id')
                ->constrained('dryers', 'id')
                ->nullOnDelete();
            $table->string('calibration_mode', 20)->default('offset')->after('dryer_id');
            $table->string('calibration_phase', 20)->default('manual')->after('calibration_mode');
            $table->decimal('wet_adc', 10, 2)->nullable()->after('calibration_phase');
            $table->decimal('wet_moisture_ar', 5, 2)->nullable()->after('wet_adc');
            $table->decimal('dry_adc', 10, 2)->nullable()->after('wet_moisture_ar');
            $table->decimal('dry_moisture_ar', 5, 2)->nullable()->after('dry_adc');
            $table->decimal('slope_m', 12, 8)->nullable()->after('dry_moisture_ar');
            $table->decimal('intercept_c', 10, 4)->nullable()->after('slope_m');
            $table->boolean('used_default_dry_point')->default(false)->after('intercept_c');
            $table->decimal('calibration_offset', 8, 2)->nullable()->change();

            $table->index(['dryer_id', 'iot_partner_id', 'calibration_phase'], 'idx_moist_calib_dryer_partner_phase');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('moisture_sensor_calibrations', function (Blueprint $table) {
            $table->dropIndex('idx_moist_calib_dryer_partner_phase');
            $table->dropConstrainedForeignId('dryer_id');
            $table->dropColumn([
                'calibration_mode',
                'calibration_phase',
                'wet_adc',
                'wet_moisture_ar',
                'dry_adc',
                'dry_moisture_ar',
                'slope_m',
                'intercept_c',
                'used_default_dry_point',
            ]);
        });
    }
};
