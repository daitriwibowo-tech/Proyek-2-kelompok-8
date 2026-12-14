<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class GrainType extends Model
{
    public const DEFAULT_BULK_DENSITY_KG_M3 = 524.0;

    protected $fillable = [
        'name',
        'bulk_density',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'bulk_density' => 'float',
        ];
    }

    /**
     * Return bulk density in g/cm3 (kg/m3 divided by 1000) for pile-height estimation.
     */
    public function getBulkDensityGCm3Attribute(): float
    {
        $kgPerM3 = ($this->bulk_density !== null && $this->bulk_density > 0)
            ? (float) $this->bulk_density
            : self::DEFAULT_BULK_DENSITY_KG_M3;

        return round($kgPerM3 / 1000.0, 4);
    }

    public function dryerGrainTypes(): HasMany
    {
        return $this->hasMany(DryerGrainType::class, 'grain_type_id');
    }

    public function dryers(): BelongsToMany
    {
        return $this->belongsToMany(Dryer::class, 'dryer_grain_types');
    }

    public function isUsed(): bool
    {
        if (isset($this->dryer_grain_types_count)) {
            return $this->dryer_grain_types_count > 0;
        }

        return $this->dryerGrainTypes()->exists();
    }
}
