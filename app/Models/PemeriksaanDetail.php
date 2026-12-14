<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PemeriksaanDetail extends Model
{
    protected $table = 'pemeriksaan_detail';

    protected $fillable = [
        'id_pemeriksaan',
        'tanggal',
        'waktu',
        'median_adc',
        'ar_bawah',
        'ar_atas',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'median_adc' => 'float',
            'ar_bawah' => 'float',
            'ar_atas' => 'float',
        ];
    }

    public function pemeriksaan(): BelongsTo
    {
        return $this->belongsTo(Pemeriksaan::class, 'id_pemeriksaan');
    }
}
