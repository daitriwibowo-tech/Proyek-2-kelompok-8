<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MoistureDetail extends Model
{
    protected $table = 'moisture_details';
    
    protected $fillable = [
        'moisture_detail_package_id',
        'device_pairing_id',
        'median_adc',
        'moisture_value',
        'date',
        'time'
    ];
    
    protected $casts = [
        'median_adc' => 'decimal:2',
        'moisture_value' => 'decimal:2',
        'date' => 'date',
        'time' => 'datetime:H:i:s'
    ];
    
    public function devicePairing(): BelongsTo
    {
        return $this->belongsTo(DevicePairing::class);
    }

    public function package(): BelongsTo
    {
        return $this->belongsTo(MoistureDetailPackage::class, 'moisture_detail_package_id');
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