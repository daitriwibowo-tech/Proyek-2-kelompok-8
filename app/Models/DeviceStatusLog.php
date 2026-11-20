<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DeviceStatusLog extends Model
{
    protected $table = 'device_status_logs';
    
    protected $fillable = [
        'iot_partner_id',
        'status'
    ];
    
    protected $casts = [
        'created_at' => 'datetime'
    ];
    
    public function iotPartner(): BelongsTo
    {
        return $this->belongsTo(IotPartner::class);
    }
    
    public function getFormattedTimeAttribute(): string
    {
        return $this->created_at->format('d/m/Y H:i:s');
    }
    
    public function scopeBetweenDates($query, $startDate, $endDate)
    {
        return $query->whereBetween('created_at', [$startDate, $endDate]);
    }
}