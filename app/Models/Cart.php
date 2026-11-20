<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Cart extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'cart_key',
        'type',
        'product_id',
        'name',
        'category',
        'price',
        'original_price',
        'quantity',
        'image',
        'weight',
        'details',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
