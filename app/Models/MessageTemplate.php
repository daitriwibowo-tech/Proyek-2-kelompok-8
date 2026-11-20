<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MessageTemplate extends Model
{
    protected $table = 'message_templates';

    protected $fillable = [
        'status',
        'message',
    ];

    public function solvings(): HasMany
    {
        return $this->hasMany(TicketSolving::class, 'message_template_id');
    }
}
