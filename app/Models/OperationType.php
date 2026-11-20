<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class OperationType extends Model
{
    use HasFactory;

    protected $table = 'operation_types';

    protected $fillable = [
        'name',
        'symbol',
    ];

    public function agitatorThresholds(): HasMany
    {
        return $this->hasMany(AgitatorThreshold::class, 'operation_type_id');
    }

    public function blowerThresholds(): HasMany
    {
        return $this->hasMany(BlowerThreshold::class, 'operation_type_id');
    }
}
