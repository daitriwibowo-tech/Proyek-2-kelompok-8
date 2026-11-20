<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RescheduleRequest extends Model
{
    protected $table = 'reschedule_requests';

    protected $fillable = [
        'schedule_id',
        'installation_schedule_id',
        'requested_by',
        'requested_date',
        'requested_time_start',
        'requested_time_end',
        'reason',
        'status',
        'approved_by',
    ];

    protected $casts = [
        'requested_date' => 'date',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    public function schedule(): BelongsTo
    {
        return $this->belongsTo(InstallationSchedule::class, 'installation_schedule_id');
    }

    /**
     * Get the installation schedule for this request.
     */
    public function installationSchedule(): BelongsTo
    {
        return $this->belongsTo(InstallationSchedule::class, 'installation_schedule_id');
    }

    /**
     * Get the user who approved this request.
     */
    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function approveBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    /**
     * Check if request is pending.
     */
    public function isPending(): bool
    {
        return $this->status === 'PENDING';
    }

    /**
     * Check if request is approved.
     */
    public function isApproved(): bool
    {
        return $this->status === 'APPROVED';
    }

    /**
     * Check if request is rejected.
     */
    public function isRejected(): bool
    {
        return $this->status === 'REJECTED';
    }
}
