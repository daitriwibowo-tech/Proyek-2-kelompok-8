<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BlowerThreshold extends Model
{
    use HasFactory;

    protected $table = 'blower_thresholds';

    protected $fillable = [
        'operation_type_id',
        'threshold_value',
    ];

    public function operationType(): BelongsTo
    {
        return $this->belongsTo(OperationType::class, 'operation_type_id');
    }
}
