<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RepairScheduleHistory extends Model
{
    protected $table = 'repair_schedule_histories';

    protected $fillable = [
        'repair_schedule_id',
        'old_status',
        'new_status',
        'changed_by',
    ];

    public function repairSchedule(): BelongsTo
    {
        return $this->belongsTo(RepairSchedule::class, 'repair_schedule_id');
    }

    public function photos(): HasMany
    {
        return $this->hasMany(RepairPhotos::class, 'repair_schedule_history_id');
    }
}
