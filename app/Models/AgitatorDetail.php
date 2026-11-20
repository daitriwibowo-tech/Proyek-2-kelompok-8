<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AgitatorDetail extends Model
{
    protected $table = 'agitator_details';

    protected $fillable = [
        'device_pairing_id',
        'agitator_value',
        'agitator_status',
        'date',
        'time'
    ];

    protected $casts = [
        'agitator_value' => 'decimal:2',
        'agitator_status' => 'boolean',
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
        return $this->agitator_status ? 'ON (Jalan)' : 'OFF (Tidak Jalan)';
    }

    public function scopeBetweenDates($query, $startDate, $endDate)
    {
        return $query->whereBetween('date', [$startDate, $endDate]);
    }

    public function scopeForDevice($query, $devicePairingId)
    {
        return $query->where('device_pairing_id', $devicePairingId);
    }

    public function scopeAgitatorOn($query)
    {
        return $query->where('agitator_status', true);
    }

    public function scopeAgitatorOff($query)
    {
        return $query->where('agitator_status', false);
    }
}
