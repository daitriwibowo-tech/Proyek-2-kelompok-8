<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InletHumidityDetail extends Model
{
    protected $table = 'inlet_humidity_details';

    protected $fillable = [
        'device_pairing_id',
        'inlet_humidity_value',
        'date',
        'time'
    ];

    protected $casts = [
        'inlet_humidity_value' => 'decimal:2',
        'date' => 'date',
        'time' => 'datetime:H:i:s'
    ];

    public function devicePairing(): BelongsTo
    {
        return $this->belongsTo(DevicePairing::class);
    }

    public function getFormattedDateTimeAttribute(): string
    {
        return $this->date->format('d/m/Y') . ' ' . $this->time->format('H:i:s');
    }

    public function scopeBetweenDates($query, $startDate, $endDate)
    {
        return $query->whereBetween('date', [$startDate, $endDate]);
    }

    public function scopeForDevice($query, $devicePairingId)
    {
        return $query->where('device_pairing_id', $devicePairingId);
    }
}
