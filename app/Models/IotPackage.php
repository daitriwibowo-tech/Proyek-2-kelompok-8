<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class IotPackage extends Model
{
    protected $table = 'packages';

    protected $fillable = [
        'name', 
        'price_packages',
    ];

    public function benefits()
    {
        return $this->hasMany(IotPackageBenefit::class, 'package_id');
    }

    public function details()
    {
        return $this->hasMany(IotPackageDetail::class, 'package_id');
    }
}