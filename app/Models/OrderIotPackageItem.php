<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class OrderIotPackageItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'order_id',
        'iot_package_id',
        'quantity',
        'sub_total',
    ];

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public function iotPackage()
    {
        return $this->belongsTo(IotPackage::class);
    }
}