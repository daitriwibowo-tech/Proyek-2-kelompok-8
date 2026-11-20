<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ComponentCategory extends Model
{
    protected $fillable = ['name'];

    public function iotTypes()
    {
        return $this->hasMany(IotType::class, 'component_category_id');
    }
}
