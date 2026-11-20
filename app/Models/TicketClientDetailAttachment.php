<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TicketClientDetailAttachment extends Model
{
    protected $table = 'ticket_client_detail_attachments';

    protected $fillable = [
        'ticket_client_detail_id',
        'path',
    ];

    public function detail(): BelongsTo
    {
        return $this->belongsTo(TicketClientDetail::class, 'ticket_client_detail_id');
    }
}
