<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class IotPackageDetail extends Model
{
    protected $table = 'package_details';

    protected $fillable = ['package_id', 'product_id', 'qty'];

    public function iotPackage()
    {
        return $this->belongsTo(IotPackage::class, 'package_id');
    }

    public function product()
    {
        return $this->belongsTo(Product::class, 'product_id');
    }
}