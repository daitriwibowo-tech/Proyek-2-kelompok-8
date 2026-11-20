<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() !== 'sqlite') {
            DB::statement("ALTER TABLE installation_schedules DROP CONSTRAINT IF EXISTS installation_schedules_status_check");
            DB::statement("ALTER TABLE installation_schedules ADD CONSTRAINT installation_schedules_status_check CHECK (status IN (
                'PENDING_SCHEDULE',
                'SCHEDULED',
                'UNASSIGNED',
                'IN_PROGRESS',
                'ON_THE_WAY',
                'ISSUE_PENDING',
                'ARRIVED',
                'INSTALLING',
                'FAILED',
                'COMPLETED',
                'RESCHEDULE',
                'NO_RESPONSE'
            ))");
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'sqlite') {
            DB::statement("ALTER TABLE installation_schedules DROP CONSTRAINT IF EXISTS installation_schedules_status_check");
            DB::statement("ALTER TABLE installation_schedules ADD CONSTRAINT installation_schedules_status_check CHECK (status IN (
                'UNASSIGNED', 'IN_PROGRESS', 'ON_THE_WAY', 'ISSUE_PENDING', 'ARRIVED', 'INSTALLING', 'FAILED', 'COMPLETED'
            ))");
        }
    }
};
