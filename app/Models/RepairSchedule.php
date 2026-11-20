<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RepairSchedule extends Model
{
    protected $table = 'repair_schedules';

    protected $fillable = [
        'ticket_client_id',
        'scheduled_date',
        'status',
        'note',
    ];

    public function ticketClient(): BelongsTo
    {
        return $this->belongsTo(TicketClient::class, 'ticket_client_id');
    }

    public function histories(): HasMany
    {
        return $this->hasMany(RepairScheduleHistory::class, 'repair_schedule_id');
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(TechnicianRepairAssignment::class, 'repair_schedule_id');
    }
}
