<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MoistureCalibrationProfile extends Model
{
    protected $table = 'moisture_calibration_profiles';

    protected $fillable = [
        'iot_partner_id',
        'id_kategori_kedalaman_gabah',
        'param_a',
        'param_b',
        'c_offset',
        'zero_check_adc',
        'points_count',
        'last_calibrated_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'param_a' => 'float',
            'param_b' => 'float',
            'c_offset' => 'float',
            'zero_check_adc' => 'float',
            'points_count' => 'integer',
            'last_calibrated_at' => 'datetime',
        ];
    }

    public function iotPartner(): BelongsTo
    {
        return $this->belongsTo(IotPartner::class, 'iot_partner_id');
    }

    public function kategoriKedalamanGabah(): BelongsTo
    {
        return $this->belongsTo(KategoriKedalamanGabah::class, 'id_kategori_kedalaman_gabah');
    }
}
