<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class MoistureDetailPackage extends Model
{
    protected $table = 'moisture_detail_packages';

    protected $fillable = [
        'device_pairing_id',
        'dryer_id',
        'date',
        'time',
        'sorted_medians',
        'package_median_adc',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'date' => 'date',
            'sorted_medians' => 'array',
            'package_median_adc' => 'float',
        ];
    }

    public function devicePairing(): BelongsTo
    {
        return $this->belongsTo(DevicePairing::class, 'device_pairing_id');
    }

    public function dryer(): BelongsTo
    {
        return $this->belongsTo(Dryer::class, 'dryer_id');
    }

    public function rawSamples(): HasMany
    {
        return $this->hasMany(MoistureRawSample::class, 'moisture_detail_package_id');
    }

    public function moistureDetail(): HasOne
    {
        return $this->hasOne(MoistureDetail::class, 'moisture_detail_package_id');
    }
}
