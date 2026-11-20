<?php

namespace App\Services;

use App\Models\IotPartner;
use App\Models\IotDevice;
use App\Models\IotType;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class DeviceStatusService
{
    // Timeout dalam detik (5 detik)
    const TIMEOUT_SECONDS = 5;
    
    /**
     * Process device status update from MQTT
     */
    public function processStatusUpdate(
        string $iotPartnerId,
        string $iotDeviceId,
        string $iotTypeName,
        string $status,
        array $data = []
    ): void {
        try {
            $iotPartner = IotPartner::find($iotPartnerId);
            
            if (!$iotPartner) {
                $iotPartner = $this->createOrUpdateIotPartner($iotPartnerId, $iotDeviceId, $iotTypeName);
            }
            
            if (!$iotPartner) {
                Log::error('Failed to create or find IoT Partner', [
                    'iot_partner_id' => $iotPartnerId
                ]);
                return;
            }
            
            $currentTime = Carbon::now();
            $this->updateLastSeen($iotPartner, $currentTime);
            
            // Update status ke ON (karena menerima data)
            $this->updateDeviceStatus($iotPartner, 'online', $currentTime);
            
            // Schedule pengecekan offline (3 detik kemudian)
            $this->scheduleOfflineCheck($iotPartner, $currentTime);
            
        } catch (\Exception $e) {
            Log::error('Error processing status update', [
                'error' => $e->getMessage(),
                'iot_partner_id' => $iotPartnerId
            ]);
        }
    }
    
    /**
     * Update last seen time
     */
    protected function updateLastSeen(IotPartner $iotPartner, Carbon $timestamp): void
    {
        $iotPartner->update([
            'last_seen_at' => $timestamp
        ]);
    }
    
    /**
     * Update device status with logging (only on status change)
     */
    protected function updateDeviceStatus(IotPartner $iotPartner, string $newStatus, Carbon $timestamp): void
    {
        $normalizedStatus = in_array(strtolower($newStatus), ['online', 'on', '1', 'true', 'active', 'yes']) ? 'online' : 'offline';
        $oldStatus = $iotPartner->status;

        // Hanya update jika status berubah
        if ($oldStatus !== $normalizedStatus) {
            // 🔥 CEK: Jangan buat log jika status terakhir sama (setelah disamakan ke online/offline)
            $lastLog = $iotPartner->statusLogs()->latest()->first();
            $lastLogNormalized = $lastLog ? (in_array(strtolower($lastLog->status), ['online', 'on', '1', 'true', 'active', 'yes']) ? 'online' : 'offline') : null;
            
            if ($lastLogNormalized === $normalizedStatus) {
                Log::debug('Status already logged, skipping duplicate', [
                    'iot_partner_id' => $iotPartner->id,
                    'status' => $normalizedStatus
                ]);
            } else {
                $iotPartner->update([
                    'status' => $normalizedStatus,
                    'last_seen_at' => $timestamp
                ]);

                // Buat log status
                $iotPartner->statusLogs()->create([
                    'status' => $normalizedStatus,
                    'created_at' => $timestamp
                ]);

                Log::info('Device status changed', [
                    'iot_partner_id' => $iotPartner->id,
                    'old_status' => $oldStatus,
                    'new_status' => $normalizedStatus,
                    'timestamp' => $timestamp->format('Y-m-d H:i:s')
                ]);
            }
        }
    }
    
    /**
     * Schedule offline check after timeout period
     */
    protected function scheduleOfflineCheck(IotPartner $iotPartner, Carbon $lastSeenTime): void
    {
        // Gunakan sleep sederhana (untuk development)
        // Untuk production, gunakan queue job
        $timeoutSeconds = self::TIMEOUT_SECONDS;
        
        // Simpan di database last_seen untuk dibandingkan nanti
        $iotPartner->update([
            'last_seen_at' => $lastSeenTime
        ]);
        
        // Dispatch job untuk check offline
        dispatch(function() use ($iotPartner, $lastSeenTime, $timeoutSeconds) {
            sleep($timeoutSeconds); // Tunggu 3 detik
            $this->checkAndSetOffline($iotPartner->id, $lastSeenTime);
        })->afterResponse();
    }
    
    /**
     * Check and set device offline if no new messages
     */
    public function checkAndSetOffline(int $iotPartnerId, Carbon $lastSeenTime): void
    {
        try {
            $iotPartner = IotPartner::find($iotPartnerId);

            if (!$iotPartner) {
                return;
            }

            // Jika status sudah OFF, jangan tambahkan lagi
            if ($iotPartner->status === 'offline') {
                Log::debug('Device already offline, skipping duplicate', [
                    'iot_partner_id' => $iotPartnerId
                ]);
                return;
            }

            // Cek apakah last_seen_at masih sama dengan saat schedule
            $currentLastSeen = $iotPartner->last_seen_at;

            // Jika last_seen_at berubah (ada data baru), berarti device masih online
            if ($currentLastSeen && $currentLastSeen->gt($lastSeenTime)) {
                Log::debug('Device still online, new data received', [
                    'iot_partner_id' => $iotPartnerId,
                    'old_last_seen' => $lastSeenTime->format('Y-m-d H:i:s'),
                    'new_last_seen' => $currentLastSeen->format('Y-m-d H:i:s')
                ]);
                return;
            }

            // 🔥 PERBAIKAN: Cek log terakhir, jangan tambah jika terakhir sudah OFF
            $lastLog = $iotPartner->statusLogs()->latest()->first();
            
            // Jika log terakhir sudah OFF, skip
            if ($lastLog && $lastLog->status === 'offline') {
                Log::debug('Last log already OFF, skipping duplicate', [
                    'iot_partner_id' => $iotPartnerId,
                    'last_log_time' => $lastLog->created_at->format('Y-m-d H:i:s')
                ]);
                return;
            }

            // Set device offline
            $iotPartner->update([
                'status' => 'offline'
            ]);

            // Buat log offline
            $iotPartner->statusLogs()->create([
                'status' => 'offline',
                'created_at' => Carbon::now()
            ]);

            Log::info('Device set offline (timeout reached)', [
                'iot_partner_id' => $iotPartnerId,
                'last_seen' => $lastSeenTime->format('Y-m-d H:i:s')
            ]);

        } catch (\Exception $e) {
            Log::error('Error checking offline status', [
                'error' => $e->getMessage(),
                'iot_partner_id' => $iotPartnerId
            ]);
        }
    }
    
    /**
     * Create or update IoT Partner record
     */
    protected function createOrUpdateIotPartner(string $iotPartnerId, string $iotDeviceId, string $iotTypeName): ?IotPartner
    {
        try {
            $iotType = IotType::firstOrCreate(
                ['name' => $iotTypeName],
                ['name' => $iotTypeName]
            );
            
            $iotDevice = IotDevice::firstOrCreate(
                ['id' => $iotDeviceId],
                [
                    'iot_type_id' => $iotType->id,
                    'device_name' => "Device {$iotDeviceId}",
                    'status' => 'normal'
                ]
            );
            
            $iotPartner = IotPartner::updateOrCreate(
                ['id' => $iotPartnerId],
                [
                    'client_id' => null,
                    'iot_device_id' => $iotDevice->id,
                    'status' => 'offline',
                    'last_seen_at' => null
                ]
            );
            
            return $iotPartner;
            
        } catch (\Exception $e) {
            Log::error('Error creating IoT Partner', [
                'error' => $e->getMessage(),
                'iot_partner_id' => $iotPartnerId
            ]);
            return null;
        }
    }
    
    /**
     * Process sensor data and also update device status
     */
    public function processSensorDataForStatus(string $iotPartnerId, array $data = []): void
    {
        try {
            $iotPartner = IotPartner::find($iotPartnerId);
            
            if ($iotPartner) {
                $currentTime = Carbon::now();
                $this->updateLastSeen($iotPartner, $currentTime);
                $this->updateDeviceStatus($iotPartner, 'online', $currentTime);
                
                // Schedule ulang pengecekan offline
                $this->scheduleOfflineCheck($iotPartner, $currentTime);
            }
        } catch (\Exception $e) {
            Log::error('Error processing sensor data for status', [
                'error' => $e->getMessage(),
                'iot_partner_id' => $iotPartnerId
            ]);
        }
    }
    
    /**
     * Get device status with history
     */
    public function getDeviceStatusHistory(int $iotPartnerId, ?Carbon $startDate = null, ?Carbon $endDate = null): array
    {
        $iotPartner = IotPartner::find($iotPartnerId);
        
        if (!$iotPartner) {
            return [];
        }
        
        $query = $iotPartner->statusLogs()->orderBy('created_at', 'asc');
        
        if ($startDate) {
            $query->where('created_at', '>=', $startDate);
        }
        
        if ($endDate) {
            $query->where('created_at', '<=', $endDate);
        }
        
        $logs = $query->get();
        
        // Filter out duplicate consecutive OFF status
        $filteredLogs = [];
        $lastStatus = null;
        
        foreach ($logs as $log) {
            // Skip jika status sama dengan sebelumnya (duplicate OFF setelah OFF)
            if ($lastStatus === $log->status && $log->status === 'offline') {
                continue;
            }
            $filteredLogs[] = $log;
            $lastStatus = $log->status;
        }
        
        // Calculate actual online/offline periods
        $periods = [];
        $lastTimestamp = $startDate ?? $filteredLogs[0]->created_at ?? null;
        $lastStatusLog = null;
        
        foreach ($filteredLogs as $log) {
            if ($lastTimestamp && $lastStatusLog) {
                $periods[] = [
                    'status' => $lastStatusLog,
                    'start' => $lastTimestamp,
                    'end' => $log->created_at,
                    'duration_seconds' => $log->created_at->diffInSeconds($lastTimestamp)
                ];
            }
            $lastStatusLog = $log->status;
            $lastTimestamp = $log->created_at;
        }
        
        // Add current period
        if ($lastStatusLog && $lastTimestamp) {
            $periods[] = [
                'status' => $lastStatusLog,
                'start' => $lastTimestamp,
                'end' => $endDate ?? Carbon::now(),
                'duration_seconds' => ($endDate ?? Carbon::now())->diffInSeconds($lastTimestamp),
                'is_current' => true
            ];
        }
        
        // Calculate uptime
        $totalSeconds = 0;
        $onlineSeconds = 0;
        
        foreach ($periods as $period) {
            $duration = $period['duration_seconds'];
            $totalSeconds += $duration;
            if ($period['status'] === 'online') {
                $onlineSeconds += $duration;
            }
        }
        
        return [
            'logs' => $filteredLogs,
            'periods' => $periods,
            'current_status' => $iotPartner->status,
            'last_seen' => $iotPartner->last_seen_at,
            'is_online' => $iotPartner->status === 'online' && $iotPartner->last_seen_at && 
                          $iotPartner->last_seen_at->diffInSeconds(now()) <= self::TIMEOUT_SECONDS,
            'uptime_percentage' => $totalSeconds > 0 ? round(($onlineSeconds / $totalSeconds) * 100, 2) : 0,
            'total_status_changes' => count($filteredLogs)
        ];
    }
    
    /**
     * Get all devices with their current status (real-time)
     */
    public function getAllDevicesStatus(): array
    {
        $devices = IotPartner::with(['iotDevice.iotType', 'client'])
            ->orderBy('last_seen_at', 'desc')
            ->get();
        
        return $devices->map(function($device) {
            $lastSeen = $device->last_seen_at;
            $isOnline = $lastSeen && $lastSeen->diffInSeconds(now()) <= self::TIMEOUT_SECONDS;
            
            // Jika seharusnya online tapi status off, perbaiki
            if ($isOnline && $device->status === 'offline') {
                $device->update(['status' => 'online']);
                $device->statusLogs()->create(['status' => 'online']);
            }
            
            return [
                'id' => $device->id,
                'device_name' => $device->iotDevice->device_name ?? 'Unknown',
                'iot_type' => $device->iotDevice->iotType->name ?? 'Unknown',
                'status' => $device->status,
                'is_online' => $isOnline,
                'last_seen' => $lastSeen,
                'last_seen_text' => $lastSeen ? $lastSeen->diffForHumans() : 'Never',
                'last_seen_exact' => $lastSeen ? $lastSeen->format('Y-m-d H:i:s') : null,
                'client_name' => $device->client->rmu_name ?? 'Not Assigned',
                'is_paired' => $device->is_paired
            ];
        })->toArray();
    }
    
    /**
     * Clean duplicate offline logs (run once to clean existing data)
     */
    public function cleanDuplicateOfflineLogs(): void
    {
        $devices = IotPartner::all();
        
        foreach ($devices as $device) {
            $logs = $device->statusLogs()->orderBy('id', 'asc')->get();
            $toDelete = [];
            $lastStatus = null;
            $lastId = null;
            
            foreach ($logs as $log) {
                if ($lastStatus === 'offline' && $log->status === 'offline') {
                    $toDelete[] = $log->id;
                }
                $lastStatus = $log->status;
                $lastId = $log->id;
            }
            
            if (!empty($toDelete)) {
                $device->statusLogs()->whereIn('id', $toDelete)->delete();
                Log::info('Cleaned duplicate offline logs', [
                    'iot_partner_id' => $device->id,
                    'deleted_count' => count($toDelete)
                ]);
            }
        }
    }
}