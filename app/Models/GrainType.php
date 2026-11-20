<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class GrainType extends Model
{
    protected $fillable = ['name'];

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
