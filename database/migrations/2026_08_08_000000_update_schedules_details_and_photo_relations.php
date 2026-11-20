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
        // 1. Tambah planned_quantity (nullable) ke tabel installation_schedule_details
        Schema::table('installation_schedule_details', function (Blueprint $table) {
            if (!Schema::hasColumn('installation_schedule_details', 'planned_quantity')) {
                $table->integer('planned_quantity')->nullable()->after('day_number');
            }
        });

        // 2. Bersihkan kolom installation_schedule_id dari tabel installation_photos jika ada
        Schema::table('installation_photos', function (Blueprint $table) {
            if (Schema::hasColumn('installation_photos', 'installation_schedule_id')) {
                try {
                    $table->dropForeign(['installation_schedule_id']);
                } catch (\Throwable $e) {
                    // Abaikan jika constraint name berbeda
                }
                $table->dropColumn('installation_schedule_id');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('installation_schedule_details', function (Blueprint $table) {
            if (Schema::hasColumn('installation_schedule_details', 'planned_quantity')) {
                $table->dropColumn('planned_quantity');
            }
        });

        Schema::table('installation_photos', function (Blueprint $table) {
            if (!Schema::hasColumn('installation_photos', 'installation_schedule_id')) {
                $table->foreignId('installation_schedule_id')->nullable()->constrained('installation_schedules')->onDelete('cascade');
            }
        });
    }
};
