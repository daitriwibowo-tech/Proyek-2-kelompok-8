<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Package extends Model
{
    use HasFactory;

    protected $table = 'packages';

    protected $fillable = [
        'name',
        'price_packages',
        'discount',
    ];

    public function benefits()
    {
        return $this->hasMany(PackageBenefit::class, 'package_id');
    }

    public function details()
    {
        return $this->hasMany(PackageDetail::class, 'package_id');
    }
}
