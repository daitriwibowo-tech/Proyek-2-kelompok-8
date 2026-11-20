<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DryerDeviceTarget extends Model
{
    protected $table = 'dryer_device_targets';
    
    protected $fillable = [
        'dryer_id',
        'iot_partner_id',
        'sent_at',
        'confirmed_at'
    ];
    
    protected $casts = [
        'sent_at' => 'datetime',
        'confirmed_at' => 'datetime'
    ];
    
    public function dryer(): BelongsTo
    {
        return $this->belongsTo(Dryer::class);
    }
    
    public function iotPartner(): BelongsTo
    {
        return $this->belongsTo(IotPartner::class);
    }
    
    public function targetRequests(): HasMany
    {
        return $this->hasMany(DryerDeviceTargetRequest::class);
    }
    
    public function getLatestRequest(): ?DryerDeviceTargetRequest
    {
        return $this->targetRequests()->latest()->first();
    }
    
    public function isConfirmed(): bool
    {
        return $this->confirmed_at !== null;
    }
    
    public function isPending(): bool
    {
        return !$this->isConfirmed() && $this->sent_at === null;
    }
    
    public function markAsSent(): void
    {
        $this->update(['sent_at' => Carbon::now()]);
    }
    
    public function markAsConfirmed(): void
    {
        $this->update(['confirmed_at' => Carbon::now()]);
    }
    
    public function getTargetMoistureAttribute(): ?float
    {
        return $this->dryer?->target_moisture;
    }
}