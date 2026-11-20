<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TicketSubCategory extends Model
{
    protected $table = 'ticket_sub_categories';

    protected $fillable = [
        'ticket_category_id',
        'description',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function category(): BelongsTo
    {
        return $this->belongsTo(TicketCategory::class, 'ticket_category_id');
    }

    public function details(): HasMany
    {
        return $this->hasMany(TicketClientDetail::class, 'ticket_sub_categorie_id');
    }
}
