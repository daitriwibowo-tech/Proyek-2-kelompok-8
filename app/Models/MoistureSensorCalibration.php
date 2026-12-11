<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class MoistureSensorCalibration extends Model
{
    protected $table = 'moisture_sensor_calibrations';

    protected $fillable = [
        'user_id',
        'iot_partner_id',
        'calibration_offset',
        'is_success'
    ];

    protected $casts = [
        'calibration_offset' => 'decimal:2',
        'is_success' => 'boolean'
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function iotPartner(): BelongsTo
    {
        return $this->belongsTo(IotPartner::class, 'iot_partner_id');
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