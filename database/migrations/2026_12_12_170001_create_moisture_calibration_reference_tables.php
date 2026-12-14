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
        Schema::create('kategori_kedalaman_gabah', function (Blueprint $table): void {
            $table->id();
            $table->decimal('meter', 5, 2)->unique();
            $table->timestamps();
        });

        Schema::create('kategori_rentang_kadar_air', function (Blueprint $table): void {
            $table->id();
            $table->string('keterangan', 50)->unique();
            $table->decimal('awal', 5, 2);
            $table->decimal('akhir', 5, 2);
            $table->timestamps();
        });

        Schema::create('moisture_calibration_profiles', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('iot_partner_id')->constrained('iot_partners', 'id')->onDelete('cascade');
            $table->foreignId('id_kategori_kedalaman_gabah')->constrained('kategori_kedalaman_gabah', 'id')->onDelete('cascade');
            $table->double('param_a');
            $table->double('param_b');
            $table->decimal('c_offset', 8, 4)->default(0);
            $table->decimal('zero_check_adc', 8, 2)->nullable();
            $table->unsignedInteger('points_count')->default(0);
            $table->timestamp('last_calibrated_at', 0)->nullable();
            $table->timestamps();

            $table->unique(
                ['iot_partner_id', 'id_kategori_kedalaman_gabah'],
                'uniq_moisture_profile_partner_depth'
            );
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('moisture_calibration_profiles');
        Schema::dropIfExists('kategori_rentang_kadar_air');
        Schema::dropIfExists('kategori_kedalaman_gabah');
    }
};
