<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TicketClient extends Model
{
    protected $table = 'ticket_clients';

    protected $fillable = [
        'client_id',
        'ticket_number',
    ];

    protected $appends = [
        'date',
        'time',
        'client_name',
    ];

    public function getDateAttribute(): string
    {
        return $this->created_at ? $this->created_at->toDateString() : '';
    }

    public function getTimeAttribute(): string
    {
        return $this->created_at ? $this->created_at->toTimeString() : '';
    }

    public function getClientNameAttribute(): string
    {
        return $this->client?->user?->name ?? $this->client?->rmu_name ?? "Klien #{$this->client_id}";
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class, 'client_id');
    }

    public function details(): HasMany
    {
        return $this->hasMany(TicketClientDetail::class, 'ticket_client_id');
    }

    public function repairSchedules(): HasMany
    {
        return $this->hasMany(RepairSchedule::class, 'ticket_client_id');
    }

    public function postSparepartUses(): HasMany
    {
        return $this->hasMany(PostSparepartUse::class, 'ticket_client_id');
    }
}
