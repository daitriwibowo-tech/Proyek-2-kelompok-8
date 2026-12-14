<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MoistureCompensation extends Model
{
    protected $table = 'moisture_compensations';

    protected $fillable = [
        'user_id',
        'iot_partner_id',
        'dryer_id',
        'id_kategori_kedalaman_gabah',
        'moisture_calibration_request_id',
        'median_adc',
        'y_ref',
        'calibration_offset',
        'previous_offset',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'median_adc' => 'float',
            'y_ref' => 'float',
            'calibration_offset' => 'float',
            'previous_offset' => 'float',
        ];
    }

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

    public function kategoriKedalamanGabah(): BelongsTo
    {
        return $this->belongsTo(KategoriKedalamanGabah::class, 'id_kategori_kedalaman_gabah');
    }

    public function calibrationRequest(): BelongsTo
    {
        return $this->belongsTo(MoistureCalibrationRequest::class, 'moisture_calibration_request_id');
    }
}
