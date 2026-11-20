<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RepairPhotos extends Model
{
    protected $table = 'repair_photos';

    protected $fillable = [
        'repair_schedule_history_id',
        'technician_id',
        'path',
    ];

    public function history(): BelongsTo
    {
        return $this->belongsTo(RepairScheduleHistory::class, 'repair_schedule_history_id');
    }
}
