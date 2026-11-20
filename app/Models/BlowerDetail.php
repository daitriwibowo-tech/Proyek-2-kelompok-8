<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BlowerDetail extends Model
{
    protected $table = 'blower_details';

    protected $fillable = [
        'device_pairing_id',
        'blower_value',
        'blower_status',
        'date',
        'time'
    ];

    protected $casts = [
        'blower_value' => 'decimal:2',
        'blower_status' => 'boolean',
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

    public function getStatusTextAttribute(): string
    {
        return $this->blower_status ? 'ON (Jalan)' : 'OFF (Tidak Jalan)';
    }

    public function scopeBetweenDates($query, $startDate, $endDate)
    {
        return $query->whereBetween('date', [$startDate, $endDate]);
    }

    public function scopeForDevice($query, $devicePairingId)
    {
        return $query->where('device_pairing_id', $devicePairingId);
    }

    public function scopeBlowerOn($query)
    {
        return $query->where('blower_status', true);
    }

    public function scopeBlowerOff($query)
    {
        return $query->where('blower_status', false);
    }
}
