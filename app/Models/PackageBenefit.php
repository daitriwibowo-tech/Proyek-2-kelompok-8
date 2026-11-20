<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PackageBenefit extends Model
{
    use HasFactory;

    protected $table = 'package_benefits';

    protected $fillable = [
        'package_id',
        'benefit',
    ];

    public function package()
    {
        return $this->belongsTo(Package::class, 'package_id');
    }
}
