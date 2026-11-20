<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InstallationLog extends Model
{
    protected $table = 'installation_logs';
    
    protected $fillable = [
        'installation_schedule_id',
        'event',
        'latitude',
        'longitude',
        'photo_url',
        'notes',
        'created_by',
    ];

    protected $casts = [
        'latitude' => 'decimal:8',
        'longitude' => 'decimal:8',
        'created_at' => 'datetime',
    ];

    /**
     * Get the installation schedule for this log.
     */
    public function installationSchedule(): BelongsTo
    {
        return $this->belongsTo(InstallationSchedule::class, 'installation_schedule_id');
    }

    /**
     * Get the user who created this log.
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}