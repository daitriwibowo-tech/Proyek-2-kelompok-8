<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class OrderTokenPackageItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'order_id',
        'token_package_id',
        'quantity',
        'sub_total',
    ];

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public function tokenPackage()
    {
        return $this->belongsTo(TokenPackage::class);
    }
}