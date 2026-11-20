<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GrainTemperatureDetail extends Model
{
    protected $table = 'grain_temperature_details';
    
    protected $fillable = [
        'device_pairing_id',
        'grain_temperature_value',
        'date',
        'time'
    ];
    
    protected $casts = [
        'grain_temperature_value' => 'decimal:2',
        'date' => 'date',
        'time' => 'datetime:H:i:s'
    ];
    
    public function devicePairing(): BelongsTo
    {
        return $this->belongsTo(DevicePairing::class);
    }
    
    // Accessor untuk formatted datetime
    public function getFormattedDateTimeAttribute(): string
    {
        return $this->date->format('d/m/Y') . ' ' . $this->time->format('H:i:s');
    }
    
    // Scope untuk filter date range
    public function scopeBetweenDates($query, $startDate, $endDate)
    {
        return $query->whereBetween('date', [$startDate, $endDate]);
    }
    
    // Scope untuk filter by device
    public function scopeForDevice($query, $devicePairingId)
    {
        return $query->where('device_pairing_id', $devicePairingId);
    }
}