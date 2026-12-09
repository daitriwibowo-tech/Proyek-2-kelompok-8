<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Carbon\Carbon;

class IotPartner extends Model
{
    protected $fillable = ['client_id', 'iot_device_id', 'status', 'last_seen_at', 'is_active'];

    protected $casts = [
        'last_seen_at' => 'datetime',
        'is_active' => 'boolean',
    ];

    protected static function booted()
    {
        static::addGlobalScope('active', function ($builder) {
            $builder->where('status', '!=', 'failed');
        });

        static::updating(function ($iotPartner) {
            if ($iotPartner->isDirty('is_active') && !$iotPartner->is_active) {
                if ($iotPartner->hasActiveDryerSession()) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        'is_active' => 'Perangkat IoT tidak dapat dinonaktifkan karena sedang terpasang pada bed dryer yang melakukan proses pengeringan.'
                    ]);
                }
            }
        });
    }

    public function hasActiveDryerSession(): bool
    {
        $pairing = $this->devicePairing;
        if (!$pairing) {
            return false;
        }

        $bedDryer = $pairing->bedDryer;
        if (!$bedDryer) {
            return false;
        }

        return $bedDryer->hasActiveDryerSession();
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function iotDevice(): BelongsTo
    {
        return $this->belongsTo(IotDevice::class);
    }

    /**
     * Get the paired device state
     */
    public function pairedDevice(): HasOne
    {
        return $this->hasOne(PairedDevice::class, 'iot_partner_id');
    }

    /**
     * Get the active pairing record (status PAIRED & listed in paired_devices)
     */
    public function devicePairing(): HasOne
    {
        return $this->hasOne(DevicePairing::class, 'iot_partner_id')
            ->where('pairing_status', DevicePairing::STATUS_PAIRED)
            ->where('is_success', true)
            ->whereExists(function ($query) {
                $query->select(\Illuminate\Support\Facades\DB::raw(1))
                    ->from('paired_devices')
                    ->whereColumn('paired_devices.iot_partner_id', 'device_pairings.iot_partner_id')
                    ->whereColumn('paired_devices.bed_dryer_id', 'device_pairings.bed_dryer_id');
            })
            ->latestOfMany();
    }

    /**
     * Accessor for is_paired
     */
    public function getIsPairedAttribute(): bool
    {
        return $this->pairedDevice !== null;
    }

    /**
     * Get all pairings including history
     */
    public function allDevicePairings(): HasMany
    {
        return $this->hasMany(DevicePairing::class, 'iot_partner_id');
    }

    /**
     * Get the most recent pairing (regardless of status)
     */
    public function latestDevicePairing(): HasOne
    {
        return $this->hasOne(DevicePairing::class, 'iot_partner_id')
            ->latest();
    }

    public function statusLogs(): HasMany
    {
        return $this->hasMany(DeviceStatusLog::class, 'iot_partner_id');
    }

    public function moistureCalibrations(): HasMany
    {
        return $this->hasMany(MoistureSensorCalibration::class);
    }

    public function moistureCalibrationDefault(): HasOne
    {
        return $this->hasOne(MoistureCalibrationDefault::class, 'iot_partner_id');
    }

    public function agitatorThresholdCalibrations(): HasMany
    {
        return $this->hasMany(AgitatorThresholdCalibration::class, 'iot_partner_id');
    }

    public function agitatorSensorCalibrations(): HasMany
    {
        return $this->agitatorThresholdCalibrations();
    }

    public function blowerThresholdCalibrations(): HasMany
    {
        return $this->hasMany(BlowerThresholdCalibration::class, 'iot_partner_id');
    }

    public function blowerSensorCalibrations(): HasMany
    {
        return $this->blowerThresholdCalibrations();
    }

    public function latestAgitatorCalibration(): HasOne
    {
        return $this->hasOne(AgitatorThresholdCalibration::class, 'iot_partner_id')->latestOfMany();
    }

    public function latestBlowerCalibration(): HasOne
    {
        return $this->hasOne(BlowerThresholdCalibration::class, 'iot_partner_id')->latestOfMany();
    }

    public function getCurrentMoistureOffset(): float
    {
        return MoistureSensorCalibration::getCurrentOffset($this->id);
    }

    /**
     * Check if device is currently drying
     * Pengecekan berdasarkan pairing AKTIF (status PAIRED)
     */
    public function isDryerActive(): bool
    {
        // Dapatkan pairing aktif (status PAIRED)
        $devicePairing = $this->devicePairing;

        if (!$devicePairing) {
            return false; // Tidak ada pairing aktif, pasti tidak sedang mengering
        }

        $bedDryer = $devicePairing->bedDryer;
        if (!$bedDryer) {
            return false;
        }

        $activeDryer = $bedDryer->activeDryer;
        return $activeDryer !== null && $activeDryer->status === 'on going';
    }

    /**
     * Check if device is online
     */
    public function isOn(): bool
    {
        return $this->status === 'online';
    }

    public function isOff(): bool
    {
        return $this->status === 'offline';
    }

    /**
     * Check if device is online (has sent data within timeout period)
     */
    public function isOnline(int $timeoutSeconds = 5): bool
    {
        if (!$this->last_seen_at) {
            return false;
        }

        return $this->last_seen_at->greaterThanOrEqualTo(now()->subSeconds($timeoutSeconds));
    }

    /**
     * Update device status with logging
     */
    public function updateStatus(string $newStatus, bool $saveLog = true): bool
    {
        $normalizedStatus = in_array(strtolower($newStatus), ['online', 'on', '1', 'true', 'active', 'yes']) ? 'online' : 'offline';
        $oldStatus = $this->status;

        // Only update if status changed
        if ($oldStatus !== $normalizedStatus) {
            $this->status = $normalizedStatus;
            $this->last_seen_at = now();
            $this->save();

            if ($saveLog) {
                $lastLog = $this->statusLogs()->latest()->first();
                $lastLogNorm = $lastLog ? (in_array(strtolower($lastLog->status), ['online', 'on', '1', 'true', 'active', 'yes']) ? 'online' : 'offline') : null;
                
                if ($lastLogNorm !== $normalizedStatus) {
                    $this->statusLogs()->create([
                        'status' => $normalizedStatus
                    ]);
                }
            }

            return true;
        }

        // Even if status didn't change, update last_seen_at
        $this->last_seen_at = now();
        $this->save();

        return false;
    }

    /**
     * Mark device as online (called from MQTT)
     */
    public function markOnline(): bool
    {
        return $this->updateStatus('online');
    }

    /**
     * Mark device as offline
     */
    public function markOffline(): bool
    {
        return $this->updateStatus('offline');
    }

    /**
     * Get device uptime percentage for a given period
     */
    public function getUptimePercentage(Carbon $startDate, Carbon $endDate): float
    {
        $logs = $this->statusLogs()
            ->whereBetween('created_at', [$startDate, $endDate])
            ->orderBy('created_at')
            ->get();

        if ($logs->isEmpty()) {
            // If no logs, assume online if last_seen_at within period
            return $this->last_seen_at && $this->last_seen_at->between($startDate, $endDate) ? 100 : 0;
        }

        $totalSeconds = abs($startDate->diffInSeconds($endDate));
        $onlineSeconds = 0;
        $lastTimestamp = $startDate;
        $currentStatus = $logs->first()->status;

        foreach ($logs as $log) {
            if ($currentStatus === 'online') {
                $onlineSeconds += abs($lastTimestamp->diffInSeconds($log->created_at));
            }
            $currentStatus = $log->status;
            $lastTimestamp = $log->created_at;
        }

        // Handle last period
        if ($currentStatus === 'online') {
            $onlineSeconds += abs($lastTimestamp->diffInSeconds($endDate));
        }

        return $totalSeconds > 0 ? round(($onlineSeconds / $totalSeconds) * 100, 2) : 0;
    }

    /**
     * Get last seen status text
     */
    public function getLastSeenTextAttribute(): string
    {
        if (!$this->last_seen_at) {
            return 'Never';
        }

        $diffInSeconds = (int) abs($this->last_seen_at->diffInSeconds(now()));

        if ($diffInSeconds < 60) {
            return "{$diffInSeconds} seconds ago";
        } elseif ($diffInSeconds < 3600) {
            $minutes = floor($diffInSeconds / 60);
            return "{$minutes} minute" . ($minutes > 1 ? 's' : '') . " ago";
        } elseif ($diffInSeconds < 86400) {
            $hours = floor($diffInSeconds / 3600);
            return "{$hours} hour" . ($hours > 1 ? 's' : '') . " ago";
        } else {
            return $this->last_seen_at->format('d/m/Y H:i:s');
        }
    }

    /**
     * Get status badge class
     */
    public function getStatusBadgeClassAttribute(): string
    {
        if ($this->status === 'online') {
            $isOnline = $this->isOnline();
            return $isOnline ? 'bg-green-100 text-green-700' : 'bg-yellow-100 text-yellow-700';
        }
        return 'bg-red-100 text-red-700';
    }

    /**
     * Get status text
     */
    public function getStatusTextAttribute(): string
    {
        if ($this->status === 'online') {
            return $this->isOnline() ? 'Online' : 'Online (No recent data)';
        }
        return 'Offline';
    }

    public function pairingRequests()
    {
        return $this->hasMany(DevicePairingRequest::class, 'iot_partner_id');
    }

    public function getPendingPairingRequest()
    {
        return $this->pairingRequests()
            ->whereIn('status', ['pending', 'sent'])
            ->first();
    }

    public function hasPendingRequest(): bool
    {
        return $this->getPendingPairingRequest() !== null;
    }

    public function getExpectedDeviceName(): string
    {
        return $this->iotDevice->device_name ?? '';
    }

    // Tambahan: Method untuk mendapatkan riwayat pairing
    public function getPairingHistory()
    {
        return $this->allDevicePairings()
            ->with('bedDryer.warehouse')
            ->orderBy('created_at', 'desc')
            ->get()
            ->map(function($pairing) {
                return [
                    'id' => $pairing->id,
                    'bed_dryer_name' => $pairing->bedDryer->name ?? 'Unknown',
                    'warehouse_name' => $pairing->bedDryer->warehouse->name ?? 'Unknown',
                    'status' => $pairing->pairing_status,
                    'paired_at' => $pairing->created_at,
                    'unpaired_at' => $pairing->pairing_status === DevicePairing::STATUS_UNPAIRED 
                        ? $pairing->updated_at 
                        : null,
                    'is_active' => $pairing->pairing_status === DevicePairing::STATUS_PAIRED
                ];
            });
    }

    /**
     * Update status partner dari pending ke confirmed
     */
    public function markAsConfirmed(): void
    {
        $this->update([
            'status' => 'online',
            'last_seen_at' => Carbon::now()
        ]);
    }

    /**
     * Check if partner is pending (menunggu konfirmasi)
     */
    public function isPending(): bool
    {
        return $this->status === 'pending';
    }

    /**
     * Check if partner is in pending state
     * Gunakan status 'off' sebagai indikator pending karena tidak ada status 'pending'
     */
    public function isPendingClaim(): bool
    {
        return $this->status === 'offline' && $this->last_seen_at === null;
    }

    public function updateLastSeen(): void
    {
        $this->updateStatus('online', true);
    }
}