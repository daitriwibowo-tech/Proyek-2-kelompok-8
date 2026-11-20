<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DryerGrainType extends Model
{
    protected $table = 'dryer_grain_types';

    protected $fillable = [
        'dryer_id',
        'grain_type_id',
        'weight_composition',
        'percent_composition'
    ];

    public function dryer(): BelongsTo
    {
        return $this->belongsTo(Dryer::class);
    }

    public function grainType(): BelongsTo
    {
        return $this->belongsTo(GrainType::class);
    }
}