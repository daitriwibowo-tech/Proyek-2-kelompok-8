<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class IotType extends Model
{
    protected $fillable = ['name', 'component_category_id'];

    public function componentCategory()
    {
        return $this->belongsTo(ComponentCategory::class, 'component_category_id');
    }

    public function devices()
    {
        return $this->hasMany(IotDevice::class, 'iot_type_id');
    }
}