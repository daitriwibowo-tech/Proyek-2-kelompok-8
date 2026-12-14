<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class KategoriRentangKadarAir extends Model
{
    protected $table = 'kategori_rentang_kadar_air';

    protected $fillable = [
        'keterangan',
        'awal',
        'akhir',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'awal' => 'decimal:2',
            'akhir' => 'decimal:2',
        ];
    }

    public function pemeriksaan(): HasMany
    {
        return $this->hasMany(Pemeriksaan::class, 'id_kategori_rentang_kadar_air');
    }

    /**
     * Find the matching moisture range category for a given percentage and optional phase hint.
     */
    public static function resolveForMoisture(float $moisturePercent, ?string $phaseHint = null): ?self
    {
        if ($phaseHint !== null) {
            $byHint = self::whereRaw('LOWER(keterangan) = ?', [strtolower($phaseHint)])->first();
            if ($byHint !== null) {
                return $byHint;
            }
        }

        return self::where('awal', '<=', $moisturePercent)
            ->where('akhir', '>=', $moisturePercent)
            ->orderBy('id')
            ->first();
    }
}
