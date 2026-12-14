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
        Schema::create('pemeriksaan', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('iot_partner_id')->constrained('iot_partners', 'id')->onDelete('cascade');
            $table->foreignId('dryer_id')->nullable()->constrained('dryers', 'id')->nullOnDelete();
            $table->foreignId('id_kategori_kedalaman_gabah')->constrained('kategori_kedalaman_gabah', 'id')->onDelete('cascade');
            $table->foreignId('id_kategori_rentang_kadar_air')->nullable()->constrained('kategori_rentang_kadar_air', 'id')->nullOnDelete();
            $table->date('tanggal');
            $table->time('waktu');
            $table->string('ar_device', 10)->default('AR1');
            $table->decimal('delta_ar', 5, 2)->default(0.55);
            $table->decimal('avg_adc', 8, 2);
            $table->decimal('avg_ar_bawah', 5, 2)->nullable();
            $table->decimal('avg_ar_atas', 5, 2)->nullable();
            $table->decimal('avg_ar_kolom', 5, 2);
            $table->decimal('y_ref', 5, 2);
            $table->double('ln_y_ref');
            $table->boolean('is_active_for_curve')->default(true);
            $table->timestamps();

            $table->index(['iot_partner_id', 'id_kategori_kedalaman_gabah', 'is_active_for_curve'], 'idx_pemeriksaan_curve_lookup');
            $table->index('dryer_id');
        });

        Schema::create('pemeriksaan_detail', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('id_pemeriksaan')->constrained('pemeriksaan', 'id')->onDelete('cascade');
            $table->date('tanggal');
            $table->time('waktu');
            $table->decimal('median_adc', 8, 2);
            $table->decimal('ar_bawah', 5, 2)->nullable();
            $table->decimal('ar_atas', 5, 2)->nullable();
            $table->timestamps();

            $table->index('id_pemeriksaan');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pemeriksaan_detail');
        Schema::dropIfExists('pemeriksaan');
    }
};
