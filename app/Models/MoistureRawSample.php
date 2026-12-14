<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MoistureRawSample extends Model
{
    protected $table = 'moisture_raw_samples';

    protected $fillable = [
        'moisture_detail_package_id',
        'device_pairing_id',
        'date',
        'time',
        'raw_adc_samples',
        'adc_median',
        'valid_sample_count',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'date' => 'date',
            'raw_adc_samples' => 'array',
            'adc_median' => 'float',
            'valid_sample_count' => 'integer',
        ];
    }

    public function package(): BelongsTo
    {
        return $this->belongsTo(MoistureDetailPackage::class, 'moisture_detail_package_id');
    }

    public function devicePairing(): BelongsTo
    {
        return $this->belongsTo(DevicePairing::class, 'device_pairing_id');
    }
}
