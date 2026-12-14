<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Pemeriksaan extends Model
{
    protected $table = 'pemeriksaan';

    protected $fillable = [
        'iot_partner_id',
        'dryer_id',
        'id_kategori_kedalaman_gabah',
        'id_kategori_rentang_kadar_air',
        'tanggal',
        'waktu',
        'ar_device',
        'delta_ar',
        'avg_adc',
        'avg_ar_bawah',
        'avg_ar_atas',
        'avg_ar_kolom',
        'y_ref',
        'ln_y_ref',
        'is_active_for_curve',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'delta_ar' => 'float',
            'avg_adc' => 'float',
            'avg_ar_bawah' => 'float',
            'avg_ar_atas' => 'float',
            'avg_ar_kolom' => 'float',
            'y_ref' => 'float',
            'ln_y_ref' => 'float',
            'is_active_for_curve' => 'boolean',
        ];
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

    public function kategoriRentangKadarAir(): BelongsTo
    {
        return $this->belongsTo(KategoriRentangKadarAir::class, 'id_kategori_rentang_kadar_air');
    }

    public function details(): HasMany
    {
        return $this->hasMany(PemeriksaanDetail::class, 'id_pemeriksaan');
    }
}
