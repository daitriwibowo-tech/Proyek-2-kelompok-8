<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PreIotDeviceRepair extends Model
{
    protected $table = 'pre_iot_device_repairs';

    protected $fillable = [
        'iot_device_id',
        'technician_id',
        'status',
        'description',
    ];

    public function iotDevice()
    {
        return $this->belongsTo(IotDevice::class, 'iot_device_id');
    }

    public function technician()
    {
        return $this->belongsTo(Technician::class, 'technician_id');
    }

    public function sparepartUses()
    {
        return $this->hasMany(PreSparepartUse::class, 'pre_iot_device_repair_id');
    }
}
