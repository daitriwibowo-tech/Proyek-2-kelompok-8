<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TechnicianInstallationAssignment extends Model
{
    protected $table = 'technician_installation_assignments';

    protected $fillable = [
        'installation_schedule_id',
        'installation_schedule_detail_id',
        'technician_id',
        'assigned_sets',
    ];

    /**
     * Relasi ke model InstallationSchedule.
     */
    public function schedule(): BelongsTo
    {
        return $this->belongsTo(InstallationSchedule::class, 'installation_schedule_id');
    }

    /**
     * Relasi ke model InstallationScheduleDetail.
     */
    public function scheduleDetail(): BelongsTo
    {
        return $this->belongsTo(InstallationScheduleDetail::class, 'installation_schedule_detail_id');
    }

    /**
     * Relasi ke model Technician.
     */
    public function technician(): BelongsTo
    {
        return $this->belongsTo(Technician::class, 'technician_id');
    }
}
