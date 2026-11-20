<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DryerDetailEstimation extends Model
{
    protected $table = 'dryer_detail_estimations';

    /**
     * @property int|null $estimated_duration Estimated remaining duration in minutes
     */
    protected $fillable = [
        'dryer_id',
        'dryer_detail_id',
        'estimated_duration',
    ];

    protected $casts = [
        'estimated_duration' => 'integer',
    ];

    public function dryer(): BelongsTo
    {
        return $this->belongsTo(Dryer::class);
    }

    public function dryerDetail(): BelongsTo
    {
        return $this->belongsTo(DryerDetail::class);
    }
}
