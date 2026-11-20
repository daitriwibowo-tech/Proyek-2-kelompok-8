<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InstallationEvent extends Model
{
    protected $table = 'installation_events';
    protected $fillable = [
        'installation_schedule_id',
        'technician_id',
        'event_type',
        'latitude',
        'longitude',
        'notes',
    ];

    protected $casts = [
        'latitude' => 'decimal:8',
        'longitude' => 'decimal:8',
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
     * Relasi ke model User (Teknisi).
     */
    public function technician(): BelongsTo
    {
        return $this->belongsTo(User::class, 'technician_id');
    }
}
