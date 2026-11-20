<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TokenTransaction extends Model
{
    protected $fillable = [
        'order_id', 'type', 'token_amount',
        'balance_before', 'balance_after', 'description'
    ];

    public function order()
    {
        return $this->belongsTo(Order::class);
    }
}