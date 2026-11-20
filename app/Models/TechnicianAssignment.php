<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TechnicianAssignment extends Model
{
    protected $table = 'technician_assignments';
    protected $fillable = ['schedule_id', 'technician_id', 'assigned_at'];

    protected $casts = [
        'assigned_at' => 'datetime',
    ];

    /**
     * Relasi ke model InstallationSchedule induk.
     */
    public function schedule(): BelongsTo
    {
        return $this->belongsTo(InstallationSchedule::class, 'schedule_id');
    }

    /**
     * Relasi ke model User (sebagai Teknisi).
     */
    public function technician(): BelongsTo
    {
        return $this->belongsTo(User::class, 'technician_id');
    }
}
