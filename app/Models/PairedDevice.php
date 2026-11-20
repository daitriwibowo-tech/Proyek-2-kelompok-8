<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PairedDevice extends Model
{
    protected $table = 'paired_devices';

    protected $fillable = [
        'iot_partner_id',
        'bed_dryer_id'
    ];

    public function iotPartner(): BelongsTo
    {
        return $this->belongsTo(IotPartner::class, 'iot_partner_id');
    }

    public function bedDryer(): BelongsTo
    {
        return $this->belongsTo(BedDryer::class, 'bed_dryer_id');
    }
}
