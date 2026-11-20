<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class IotPackageBenefit extends Model
{
    use HasFactory;

    protected $table = 'package_benefits';

    protected $fillable = ['package_id', 'benefit'];

    public function iotPackage()
    {
        return $this->belongsTo(IotPackage::class, 'package_id');
    }
}