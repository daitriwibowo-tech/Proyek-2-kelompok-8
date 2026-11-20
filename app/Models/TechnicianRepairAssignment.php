<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TechnicianRepairAssignment extends Model
{
    protected $table = 'technician_repair_assignments';

    protected $fillable = [
        'repair_schedule_id',
        'technician_id',
        'date',
    ];

    public function repairSchedule(): BelongsTo
    {
        return $this->belongsTo(RepairSchedule::class, 'repair_schedule_id');
    }

    public function technician(): BelongsTo
    {
        return $this->belongsTo(User::class, 'technician_id');
    }
}
