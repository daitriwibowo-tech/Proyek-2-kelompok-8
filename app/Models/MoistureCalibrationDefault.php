<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MoistureCalibrationDefault extends Model
{
    protected $table = 'moisture_calibration_defaults';

    protected $fillable = [
        'iot_partner_id',
        'hardware_dry_adc',
        'hardware_wet_adc',
        'default_wet_adc',
        'default_wet_moisture',
        'default_dry_adc',
        'default_dry_moisture',
        'default_slope',
        'default_intercept',
        'calibration_batch_count',
        'last_dryer_id',
    ];

    protected $casts = [
        'hardware_dry_adc' => 'decimal:2',
        'hardware_wet_adc' => 'decimal:2',
        'default_wet_adc' => 'decimal:2',
        'default_wet_moisture' => 'decimal:2',
        'default_dry_adc' => 'decimal:2',
        'default_dry_moisture' => 'decimal:2',
        'default_slope' => 'decimal:8',
        'default_intercept' => 'decimal:4',
        'calibration_batch_count' => 'integer',
    ];

    public function iotPartner(): BelongsTo
    {
        return $this->belongsTo(IotPartner::class, 'iot_partner_id');
    }

    public function lastDryer(): BelongsTo
    {
        return $this->belongsTo(Dryer::class, 'last_dryer_id');
    }
}
