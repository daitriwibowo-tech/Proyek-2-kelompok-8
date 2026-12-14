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
        Schema::create('moisture_detail_packages', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('device_pairing_id')->constrained('device_pairings', 'id')->onDelete('cascade');
            $table->foreignId('dryer_id')->nullable()->constrained('dryers', 'id')->nullOnDelete();
            $table->date('date');
            $table->time('time');
            $table->json('sorted_medians');
            $table->decimal('package_median_adc', 8, 2);
            $table->timestamps();

            $table->index(['device_pairing_id', 'date', 'time'], 'idx_moisture_packages_pairing_dt');
            $table->index('dryer_id');
        });

        Schema::create('moisture_raw_samples', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('moisture_detail_package_id')->nullable()->constrained('moisture_detail_packages', 'id')->onDelete('cascade');
            $table->foreignId('device_pairing_id')->constrained('device_pairings', 'id')->onDelete('cascade');
            $table->date('date');
            $table->time('time');
            $table->json('raw_adc_samples');
            $table->decimal('adc_median', 8, 2)->nullable();
            $table->unsignedSmallInteger('valid_sample_count')->default(0);
            $table->timestamps();

            $table->index(['device_pairing_id', 'date', 'time'], 'idx_moisture_raw_pairing_dt');
            $table->index('moisture_detail_package_id');
        });

        Schema::table('moisture_details', function (Blueprint $table): void {
            $table->foreignId('moisture_detail_package_id')
                ->nullable()
                ->after('id')
                ->constrained('moisture_detail_packages', 'id')
                ->nullOnDelete();
            $table->decimal('median_adc', 8, 2)->nullable()->after('device_pairing_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('moisture_details', function (Blueprint $table): void {
            $table->dropForeign(['moisture_detail_package_id']);
            $table->dropColumn(['moisture_detail_package_id', 'median_adc']);
        });

        Schema::dropIfExists('moisture_raw_samples');
        Schema::dropIfExists('moisture_detail_packages');
    }
};
