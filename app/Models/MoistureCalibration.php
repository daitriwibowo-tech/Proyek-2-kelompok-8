<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MoistureCalibration extends Model
{
    public const STATUS_PENDING = 'pending';

    public const STATUS_CONFIRMED = 'confirmed';

    public const STATUS_FAILED = 'failed';

    protected $table = 'moisture_calibrations';

    protected $fillable = [
        'device_pairing_id',
        'iot_partner_id',
        'dryer_id',
        'user_id',
        'id_kategori_kedalaman_gabah',
        'ar_device',
        'delta_ar',
        'pre_median_adc',
        'pre_moisture_percent_bottom_ref',
        'pre_moisture_percent_middle_ref',
        'pre_moisture_percent_top_ref',
        'pre_y_ref',
        'post_median_adc',
        'post_moisture_percent_top_ref',
        'post_moisture_percent_middle_ref',
        'post_moisture_percent_bottom_ref',
        'post_y_ref',
        'moisture_compensation_id',
        'pemeriksaan_id',
        'status_calibration',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'delta_ar' => 'float',
            'pre_median_adc' => 'float',
            'pre_moisture_percent_bottom_ref' => 'float',
            'pre_moisture_percent_middle_ref' => 'float',
            'pre_moisture_percent_top_ref' => 'float',
            'pre_y_ref' => 'float',
            'post_median_adc' => 'float',
            'post_moisture_percent_top_ref' => 'float',
            'post_moisture_percent_middle_ref' => 'float',
            'post_moisture_percent_bottom_ref' => 'float',
            'post_y_ref' => 'float',
        ];
    }

    public function devicePairing(): BelongsTo
    {
        return $this->belongsTo(DevicePairing::class, 'device_pairing_id');
    }

    public function iotPartner(): BelongsTo
    {
        return $this->belongsTo(IotPartner::class, 'iot_partner_id');
    }

    public function dryer(): BelongsTo
    {
        return $this->belongsTo(Dryer::class, 'dryer_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function kategoriKedalamanGabah(): BelongsTo
    {
        return $this->belongsTo(KategoriKedalamanGabah::class, 'id_kategori_kedalaman_gabah');
    }

    public function compensation(): BelongsTo
    {
        return $this->belongsTo(MoistureCompensation::class, 'moisture_compensation_id');
    }

    public function pemeriksaan(): BelongsTo
    {
        return $this->belongsTo(Pemeriksaan::class, 'pemeriksaan_id');
    }
}
