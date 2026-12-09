<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MoistureDetail extends Model
{
    protected $table = 'moisture_details';
    
    protected $fillable = [
        'device_pairing_id',
        'moisture_value',
        'adc_raw',
        'moisture_raw',
        'date',
        'time',
    ];

    protected $casts = [
        'moisture_value' => 'decimal:2',
        'adc_raw' => 'decimal:2',
        'moisture_raw' => 'decimal:2',
        'date' => 'date',
        'time' => 'datetime:H:i:s',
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