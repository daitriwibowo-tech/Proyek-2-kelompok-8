<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InstallationSopResult extends Model
{
    protected $table = 'installation_sop_results';
    protected $fillable = [
        'installation_schedule_id',
        'sop_step_id',
        'technician_id',
        'status',
        'note',
        'completed_at',
    ];

    protected $casts = [
        'completed_at' => 'datetime',
    ];

    /**
     * Relasi ke model InstallationSchedule.
     */
    public function schedule(): BelongsTo
    {
        return $this->belongsTo(InstallationSchedule::class, 'installation_schedule_id');
    }

    public function installationSchedule(): BelongsTo
    {
        return $this->belongsTo(InstallationSchedule::class, 'installation_schedule_id');
    }

    /**
     * Relasi ke model InstallationSopStep.
     */
    public function sopStep(): BelongsTo
    {
        return $this->belongsTo(InstallationSopStep::class, 'sop_step_id');
    }

    /**
     * Relasi ke model User (Teknisi).
     */
    public function technician(): BelongsTo
    {
        return $this->belongsTo(User::class, 'technician_id');
    }
}
