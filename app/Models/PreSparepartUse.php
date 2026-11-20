<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PreSparepartUse extends Model
{
    protected $table = 'pre_sparepart_uses';

    protected $fillable = [
        'pre_iot_device_repair_id',
        'product_id',
        'qty',
    ];

    public function preIotDeviceRepair()
    {
        return $this->belongsTo(PreIotDeviceRepair::class);
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }
}
