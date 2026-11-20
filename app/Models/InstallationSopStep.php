<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class InstallationSopStep extends Model
{
    protected $table = 'installation_sop_steps';
    protected $fillable = ['title', 'description', 'sequence', 'device_type'];

    /**
     * Relasi ke model InstallationSopResult.
     */
    public function results(): HasMany
    {
        return $this->hasMany(InstallationSopResult::class, 'sop_step_id');
    }
}
