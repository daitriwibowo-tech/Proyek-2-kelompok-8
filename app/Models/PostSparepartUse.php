<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PostSparepartUse extends Model
{
    protected $table = 'post_sparepart_uses';

    protected $fillable = [
        'ticket_client_id',
        'product_id',
        'qty',
    ];

    public function ticketClient(): BelongsTo
    {
        return $this->belongsTo(TicketClient::class, 'ticket_client_id');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'product_id');
    }
}
