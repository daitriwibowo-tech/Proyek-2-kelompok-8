<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class KategoriKedalamanGabah extends Model
{
    public const DEPTH_30_CM = 0.30;

    public const DEPTH_47_CM = 0.47;

    protected $table = 'kategori_kedalaman_gabah';

    protected $fillable = [
        'meter',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'meter' => 'decimal:2',
        ];
    }

    public function getCentimetersAttribute(): float
    {
        return round((float) $this->meter * 100, 1);
    }

    public function calibrationProfiles(): HasMany
    {
        return $this->hasMany(MoistureCalibrationProfile::class, 'id_kategori_kedalaman_gabah');
    }

    public function pemeriksaan(): HasMany
    {
        return $this->hasMany(Pemeriksaan::class, 'id_kategori_kedalaman_gabah');
    }
}
