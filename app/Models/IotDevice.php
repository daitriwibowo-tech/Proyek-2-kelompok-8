<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class IotDevice extends Model
{
    protected $fillable = ['iot_type_id', 'device_name', 'status', 'last_ping_at'];
    
    protected $casts = [
        'last_ping_at' => 'datetime'
    ];
    
    // Status constants
    const STATUS_NORMAL = 'normal';
    const STATUS_BROKEN = 'broken';
    const STATUS_ON = 'online';      // Online tapi belum di claim
    const STATUS_CLAIMED = 'claimed';  // Sudah di claim oleh client
    
    // Timeout offline dalam detik (5 detik)
    const OFFLINE_TIMEOUT_SECONDS = 5;
    
    public function iotType()
    {
        return $this->belongsTo(IotType::class);
    }

    public function schedules()
    {
        return $this->belongsToMany(InstallationSchedule::class, 'device_installations', 'iot_device_id', 'installation_schedule_id')->withTimestamps();
    }

    public function getScheduleAttribute()
    {
        return $this->schedules()->whereNotIn('status', ['COMPLETED', 'FAILED'])->first()
            ?? $this->schedules()->latest()->first();
    }
    
    public function iotPartner()
    {
        return $this->hasOne(IotPartner::class, 'iot_device_id');
    }
    
    public function claimRequests()
    {
        return $this->hasMany(DeviceClaimRequest::class);
    }
    
    public function repairs()
    {
        return $this->hasMany(PreIotDeviceRepair::class, 'iot_device_id');
    }

    public function latestRepair()
    {
        return $this->hasOne(PreIotDeviceRepair::class, 'iot_device_id')->latestOfMany();
    }

    public function isAvailable(): bool
    {
        return $this->status === self::STATUS_NORMAL || $this->status === self::STATUS_ON;
    }
    
    public function isOnline(): bool
    {
        if ($this->status === self::STATUS_ON || $this->status === 'online' || $this->status === 'on') {
            return true;
        }

        if (!$this->last_ping_at) {
            return false;
        }
        
        return $this->last_ping_at->diffInSeconds(now()) <= 300;
    }

    public function getDisplayStatus(): string
    {
        $isOnline = $this->isOnline();

        if ($this->status === self::STATUS_NORMAL || $this->status === self::STATUS_ON) {
            return $isOnline ? 'normal_online' : 'normal_offline';
        }

        if ($this->status === self::STATUS_CLAIMED) {
            $partner = $this->iotPartner;
            $partnerOnline = $partner && $partner->isOnline(3);
            return $partnerOnline ? 'claimed_online' : 'claimed_offline';
        }

        if ($this->status === self::STATUS_BROKEN) {
            $hasOngoingRepair = $this->repairs()->where('status', 'on going')->exists();
            if ($hasOngoingRepair) {
                return $isOnline ? 'ongoing_online' : 'ongoing_offline';
            }
            return $isOnline ? 'broken_online' : 'broken_offline';
        }

        return $this->status;
    }
    
    public function isClaimed(): bool
    {
        return $this->status === self::STATUS_CLAIMED;
    }
    
    public function isBroken(): bool
    {
        return $this->status === self::STATUS_BROKEN;
    }
    
    /**
     * Update last ping time - dipanggil setiap ESP32 mengirim claim ping
     */
    public function updateLastPing(): void
    {
        $now = Carbon::now();
        
        $updates = [
            'last_ping_at' => $now,
        ];

        // Hanya ubah status ke 'online' jika status saat ini bukan 'broken' dan bukan 'claimed'
        if ($this->status !== self::STATUS_BROKEN && $this->status !== self::STATUS_CLAIMED) {
            $updates['status'] = self::STATUS_ON;
        }

        $this->update($updates);
        
        Log::debug('Last ping updated', [
            'device_id' => $this->id,
            'device_name' => $this->device_name,
            'status' => $this->status,
            'last_ping_at' => $now->toDateTimeString()
        ]);
    }
    
    /**
     * Mark device as online (called when receiving ping)
     * Hanya update last_ping_at, tanpa schedule job
     */
    public function markAsOnline(): void
    {
        $oldStatus = $this->status;
        $now = Carbon::now();
        
        $updates = [
            'last_ping_at' => $now,
        ];

        if ($this->status !== self::STATUS_BROKEN && $this->status !== self::STATUS_CLAIMED) {
            $updates['status'] = self::STATUS_ON;
        }

        $this->update($updates);
        
        if ($oldStatus !== $this->status) {
            Log::info('Device marked as online', [
                'device_id' => $this->id,
                'device_name' => $this->device_name,
                'old_status' => $oldStatus,
                'new_status' => $this->status
            ]);
        }
    }
    
    /**
     * Mark device as offline - dipanggil oleh Schedule Command saja
     */
    public function markAsOffline(): void
    {
        // Hanya proses jika status masih 'on'
        if ($this->status !== self::STATUS_ON) {
            return;
        }
        
        // Tentukan status tujuan (normal atau claimed)
        $newStatus = $this->iotPartner ? self::STATUS_CLAIMED : self::STATUS_NORMAL;
        
        $this->update([
            'status' => $newStatus
            // last_ping_at tetap dipertahankan untuk debugging
        ]);
        
        Log::info('Device marked as offline', [
            'device_id' => $this->id,
            'device_name' => $this->device_name,
            'new_status' => $newStatus,
            'last_ping_was' => $this->last_ping_at?->toDateTimeString()
        ]);
    }
    
    /**
     * Mark device as claimed (after successful claim)
     */
    public function markAsClaimed(): void
    {
        $this->update([
            'status' => self::STATUS_CLAIMED
        ]);
        
        Log::info('Device marked as claimed', [
            'device_id' => $this->id,
            'device_name' => $this->device_name
        ]);
    }
    
    /**
     * Reset device to normal (unclaim)
     */
    public function markAsNormal(): void
    {
        $this->update([
            'status' => self::STATUS_NORMAL,
            'last_ping_at' => null
        ]);
    }
    
    /**
     * Reset device status after a failed/timeout claim request
     */
    public function resetStatusAfterFailedClaim(): void
    {
        $isOnline = $this->last_ping_at && $this->last_ping_at->diffInSeconds(now()) <= self::OFFLINE_TIMEOUT_SECONDS;
        
        $this->update([
            'status' => $isOnline ? self::STATUS_ON : self::STATUS_NORMAL
        ]);
        
        Log::info('Reset device status after failed claim', [
            'device_id' => $this->id,
            'new_status' => $this->status
        ]);
    }
    
    /**
     * Get status badge class for UI
     */
    public function getStatusBadgeClassAttribute(): string
    {
        return match($this->status) {
            self::STATUS_ON => $this->isOnline() ? 'bg-green-100 text-green-700' : 'bg-yellow-100 text-yellow-700',
            self::STATUS_CLAIMED => 'bg-blue-100 text-blue-700',
            self::STATUS_BROKEN => 'bg-red-100 text-red-700',
            self::STATUS_NORMAL => 'bg-gray-100 text-gray-700',
            default => 'bg-gray-100 text-gray-700'
        };
    }
    
    /**
     * Get status text for UI
     */
    public function getStatusTextAttribute(): string
    {
        return match($this->status) {
            self::STATUS_ON => $this->isOnline() ? 'Online' : 'Offline (Tidak ada ping)',
            self::STATUS_CLAIMED => 'Diklaim',
            self::STATUS_BROKEN => 'Rusak',
            self::STATUS_NORMAL => 'Normal',
            default => 'Tidak Diketahui'
        };
    }
}