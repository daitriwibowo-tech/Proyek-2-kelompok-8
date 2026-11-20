<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ScheduleHistory extends Model
{
    protected $table = 'installation_schedule_histories';

    protected $fillable = [
        'installation_schedule_id',
        'old_status',
        'new_status',
        'changed_by',
        'change_reason',
        'changed_at',
    ];

    protected $casts = [
        'created_at' => 'datetime',
    ];

    public function schedule(): BelongsTo
    {
        return $this->belongsTo(InstallationSchedule::class, 'installation_schedule_id');
    }

    /**
     * Get the installation schedule for this history.
     */
    public function installationSchedule(): BelongsTo
    {
        return $this->belongsTo(InstallationSchedule::class, 'installation_schedule_id');
    }

    /**
     * Get the user who changed this schedule.
     */
    public function changer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'changed_by');
    }

    /**
     * Get photos associated with this history.
     */
    public function photos(): HasMany
    {
        return $this->hasMany(InstallationPhoto::class, 'installation_schedule_history_id');
    }
}
