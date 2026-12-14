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
        Schema::table('moisture_calibration_requests', function (Blueprint $table): void {
            $table->foreignId('id_kategori_kedalaman_gabah')
                ->nullable()
                ->after('iot_partner_id')
                ->constrained('kategori_kedalaman_gabah', 'id')
                ->nullOnDelete();
            $table->string('action', 30)->default('mode_b')->after('request_id');
            $table->decimal('calibration_offset', 8, 4)->nullable()->after('action');
            $table->unsignedBigInteger('moisture_sensor_calibration_id')->nullable()->change();
        });

        Schema::create('moisture_compensations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users', 'id')->nullOnDelete();
            $table->foreignId('iot_partner_id')->constrained('iot_partners', 'id')->onDelete('cascade');
            $table->foreignId('dryer_id')->nullable()->constrained('dryers', 'id')->nullOnDelete();
            $table->foreignId('id_kategori_kedalaman_gabah')->nullable()->constrained('kategori_kedalaman_gabah', 'id')->nullOnDelete();
            $table->foreignId('moisture_calibration_request_id')
                ->nullable()
                ->constrained('moisture_calibration_requests', 'id', 'fk_moist_comp_calib_req_id')
                ->nullOnDelete();
            $table->decimal('median_adc', 8, 2);
            $table->decimal('y_ref', 5, 2);
            $table->decimal('calibration_offset', 8, 4);
            $table->decimal('previous_offset', 8, 4)->default(0);
            $table->timestamps();

            $table->index(['iot_partner_id', 'created_at'], 'idx_moist_comp_partner_created');
            $table->index('dryer_id');
        });

        Schema::create('moisture_calibrations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('device_pairing_id')->nullable()->constrained('device_pairings', 'id')->nullOnDelete();
            $table->foreignId('iot_partner_id')->constrained('iot_partners', 'id')->onDelete('cascade');
            $table->foreignId('dryer_id')->nullable()->constrained('dryers', 'id')->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users', 'id')->nullOnDelete();
            $table->foreignId('id_kategori_kedalaman_gabah')->nullable()->constrained('kategori_kedalaman_gabah', 'id')->nullOnDelete();
            $table->string('ar_device', 10)->default('AR1');
            $table->decimal('delta_ar', 5, 2)->default(0.55);
            $table->decimal('pre_median_adc', 8, 2)->nullable();
            $table->decimal('pre_moisture_percent_bottom_ref', 5, 2)->nullable();
            $table->decimal('pre_moisture_percent_middle_ref', 5, 2)->nullable();
            $table->decimal('pre_moisture_percent_top_ref', 5, 2)->nullable();
            $table->decimal('pre_y_ref', 5, 2)->nullable();
            $table->decimal('post_median_adc', 8, 2)->nullable();
            $table->decimal('post_moisture_percent_top_ref', 5, 2)->nullable();
            $table->decimal('post_moisture_percent_middle_ref', 5, 2)->nullable();
            $table->decimal('post_moisture_percent_bottom_ref', 5, 2)->nullable();
            $table->decimal('post_y_ref', 5, 2)->nullable();
            $table->foreignId('moisture_compensation_id')->nullable()->constrained('moisture_compensations', 'id')->nullOnDelete();
            $table->foreignId('pemeriksaan_id')->nullable()->constrained('pemeriksaan', 'id')->nullOnDelete();
            $table->string('status_calibration', 30)->default('pending');
            $table->timestamps();

            $table->index(['dryer_id', 'iot_partner_id'], 'idx_moist_calibrations_dryer_partner');
            $table->index('device_pairing_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('moisture_calibrations');
        Schema::dropIfExists('moisture_compensations');

        Schema::table('moisture_calibration_requests', function (Blueprint $table): void {
            $table->dropForeign(['id_kategori_kedalaman_gabah']);
            $table->dropColumn(['id_kategori_kedalaman_gabah', 'action', 'calibration_offset']);
        });
    }
};
