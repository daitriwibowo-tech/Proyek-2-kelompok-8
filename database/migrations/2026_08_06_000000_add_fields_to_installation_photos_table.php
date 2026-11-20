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
        Schema::table('installation_photos', function (Blueprint $table) {
            if (!Schema::hasColumn('installation_photos', 'installation_schedule_id')) {
                $table->foreignId('installation_schedule_id')->nullable()->after('id')->constrained('installation_schedules')->onDelete('cascade');
            }
            if (!Schema::hasColumn('installation_photos', 'photo_type')) {
                $table->string('photo_type')->nullable()->after('technician_id');
            }
            if (!Schema::hasColumn('installation_photos', 'photo_url')) {
                $table->string('photo_url')->nullable()->after('photo_type');
            }
            if (!Schema::hasColumn('installation_photos', 'latitude')) {
                $table->double('latitude', 10, 8)->nullable()->after('photo_url');
            }
            if (!Schema::hasColumn('installation_photos', 'longitude')) {
                $table->double('longitude', 11, 8)->nullable()->after('latitude');
            }
            if (!Schema::hasColumn('installation_photos', 'captured_at')) {
                $table->timestamp('captured_at')->nullable()->after('longitude');
            }
        });

        // Make installation_schedule_history_id nullable if exists
        try {
            Schema::table('installation_photos', function (Blueprint $table) {
                $table->foreignId('installation_schedule_history_id')->nullable()->change();
                $table->string('path')->nullable()->change();
            });
        } catch (\Throwable $e) {
            // Ignore if doctrine/dbal not installed or change fails
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('installation_photos', function (Blueprint $table) {
            $table->dropColumn(['installation_schedule_id', 'photo_type', 'photo_url', 'latitude', 'longitude', 'captured_at']);
        });
    }
};
