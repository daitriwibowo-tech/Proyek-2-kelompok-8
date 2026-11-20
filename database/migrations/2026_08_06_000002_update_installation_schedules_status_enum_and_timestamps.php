<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Drop the PostgreSQL check constraint for status enum first so we can update the status values
        if (DB::getDriverName() !== 'sqlite') {
            DB::statement("ALTER TABLE installation_schedules DROP CONSTRAINT IF EXISTS installation_schedules_status_check");
        }

        // 2. Map existing statuses to new statuses in installation_schedules table
        DB::statement("UPDATE installation_schedules SET status = 'UNASSIGNED' WHERE status IN ('SCHEDULED', 'RESCHEDULED', 'PENDING_SCHEDULE', 'NO_RESPONSE')");

        // 3. Add columns arrived_at and reported_issue_at
        Schema::table('installation_schedules', function (Blueprint $table) {
            if (!Schema::hasColumn('installation_schedules', 'arrived_at')) {
                $table->timestamp('arrived_at')->nullable()->after('notes');
            }
            if (!Schema::hasColumn('installation_schedules', 'reported_issue_at')) {
                $table->timestamp('reported_issue_at')->nullable()->after('arrived_at');
            }
        });

        // 4. Change column status to string and define new check constraint
        // This is safe and allows extending/updating the statuses more easily in PostgreSQL
        if (DB::getDriverName() !== 'sqlite') {
            DB::statement("ALTER TABLE installation_schedules ALTER COLUMN status TYPE VARCHAR(50)");
            DB::statement("ALTER TABLE installation_schedules ALTER COLUMN status SET DEFAULT 'UNASSIGNED'");
            DB::statement("ALTER TABLE installation_schedules ADD CONSTRAINT installation_schedules_status_check CHECK (status IN ('UNASSIGNED', 'IN_PROGRESS', 'ON_THE_WAY', 'ISSUE_PENDING', 'ARRIVED', 'INSTALLING', 'FAILED', 'COMPLETED'))");
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (DB::getDriverName() !== 'sqlite') {
            DB::statement("ALTER TABLE installation_schedules DROP CONSTRAINT IF EXISTS installation_schedules_status_check");
        }
        Schema::table('installation_schedules', function (Blueprint $table) {
            $table->dropColumn(['arrived_at', 'reported_issue_at']);
        });
    }
};
