<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TicketSolving extends Model
{
    protected $table = 'ticket_solvings';

    protected $fillable = [
        'ticket_client_detail_id',
        'message_template_id',
    ];

    protected $appends = [
        'date',
        'time',
        'status',
        'message',
    ];

    public function getDateAttribute(): string
    {
        return $this->created_at ? $this->created_at->toDateString() : '';
    }

    public function getTimeAttribute(): string
    {
        return $this->created_at ? $this->created_at->toTimeString() : '';
    }

    public function getStatusAttribute(): string
    {
        return $this->messageTemplate ? $this->messageTemplate->status : '';
    }

    public function getMessageAttribute(): string
    {
        return $this->messageTemplate ? $this->messageTemplate->message : '';
    }

    public function detail(): BelongsTo
    {
        return $this->belongsTo(TicketClientDetail::class, 'ticket_client_detail_id');
    }

    public function messageTemplate(): BelongsTo
    {
        return $this->belongsTo(MessageTemplate::class, 'message_template_id');
    }
}
