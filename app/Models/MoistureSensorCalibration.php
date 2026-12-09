<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class MoistureSensorCalibration extends Model
{
    public const MODE_OFFSET = 'offset';
    public const MODE_TWO_POINT = 'two_point';

    public const PHASE_DEFAULT = 'default';
    public const PHASE_PRE_DRYING = 'pre_drying';
    public const PHASE_POST_DRYING = 'post_drying';
    public const PHASE_MANUAL = 'manual';

    protected $table = 'moisture_sensor_calibrations';

    protected $fillable = [
        'user_id',
        'iot_partner_id',
        'dryer_id',
        'calibration_mode',
        'calibration_phase',
        'wet_adc',
        'wet_moisture_ar',
        'dry_adc',
        'dry_moisture_ar',
        'slope_m',
        'intercept_c',
        'used_default_dry_point',
        'calibration_offset',
        'is_success',
    ];

    protected $casts = [
        'wet_adc' => 'decimal:2',
        'wet_moisture_ar' => 'decimal:2',
        'dry_adc' => 'decimal:2',
        'dry_moisture_ar' => 'decimal:2',
        'slope_m' => 'decimal:8',
        'intercept_c' => 'decimal:4',
        'used_default_dry_point' => 'boolean',
        'calibration_offset' => 'decimal:2',
        'is_success' => 'boolean',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function iotPartner(): BelongsTo
    {
        return $this->belongsTo(IotPartner::class, 'iot_partner_id');
    }

    public function dryer(): BelongsTo
    {
        return $this->belongsTo(Dryer::class, 'dryer_id');
    }

    public function calibrationRequests(): HasMany
    {
        return $this->hasMany(MoistureCalibrationRequest::class, 'moisture_sensor_calibration_id');
    }

    public function latestRequest(): HasOne
    {
        return $this->hasOne(MoistureCalibrationRequest::class, 'moisture_sensor_calibration_id')->latestOfMany();
    }

    /**
     * Helper untuk mendapatkan current calibration offset berdasarkan iot_partner_id
     * Hanya mengambil dari kalibrasi yang sukses (is_success = true)
     */
    public static function getCurrentOffset(int $iotPartnerId): float
    {
        $latest = self::where('iot_partner_id', $iotPartnerId)
            ->where('is_success', true)
            ->latest()
            ->first();

        return $latest ? (float) $latest->calibration_offset : 0;
    }
}