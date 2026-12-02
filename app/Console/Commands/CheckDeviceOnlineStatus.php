<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\IotPartner;
use App\Models\IotDevice;
use Carbon\Carbon;

class CheckDeviceOnlineStatus extends Command
{
    // protected $signature = 'device:check-online-status {--timeout=3 : Timeout in seconds}';
    // protected $description = 'Check and update device online status based on last seen timestamp';

    // public function handle()
    // {
    //     $timeoutSeconds = $this->option('timeout');
    //     $cutoffTime = Carbon::now()->subSeconds($timeoutSeconds);

    //     $this->info("Checking device online status...");
    //     $this->info("Timeout: {$timeoutSeconds} seconds");
    //     $this->info("Cutoff time: {$cutoffTime->format('Y-m-d H:i:s')}");

    //     // Get all devices that haven't sent data within timeout period
    //     $offlineDevices = IotPartner::where('last_seen_at', '<', $cutoffTime)
    //         ->orWhereNull('last_seen_at')
    //         ->where('status', 'on')
    //         ->get();

    //     $updatedCount = 0;

    //     foreach ($offlineDevices as $device) {
    //         // 🔥 PERBAIKAN: Cek log terakhir sebelum membuat log baru
    //         $lastLog = $device->statusLogs()->latest()->first();
            
    //         // Jika log terakhir sudah OFF, skip
    //         if ($lastLog && $lastLog->status === 'off') {
    //             $this->line("Device {$device->id}: Already offline (last log at {$lastLog->created_at})");
    //             continue;
    //         }
            
    //         $oldStatus = $device->status;
    //         $device->update([
    //             'status' => 'off',
    //             'last_seen_at' => $device->last_seen_at
    //         ]);

    //         // Create status log
    //         $device->statusLogs()->create([
    //             'status' => 'off'
    //         ]);

    //         $updatedCount++;
    //         $this->line("Device {$device->id} (Client: {$device->client_id}): {$oldStatus} → off");
    //     }

    //     // Also update devices that are back online
    //     $onlineDevices = IotPartner::where('last_seen_at', '>=', $cutoffTime)
    //         ->where('status', 'off')
    //         ->get();

    //     foreach ($onlineDevices as $device) {
    //         // 🔥 PERBAIKAN: Cek log terakhir sebelum membuat log ON
    //         $lastLog = $device->statusLogs()->latest()->first();
            
    //         // Jika log terakhir sudah ON, skip
    //         if ($lastLog && $lastLog->status === 'on') {
    //             $this->line("Device {$device->id}: Already online (last log at {$lastLog->created_at})");
    //             continue;
    //         }
            
    //         $device->update(['status' => 'on']);
    //         $device->statusLogs()->create(['status' => 'on']);
    //         $updatedCount++;
    //         $this->line("Device {$device->id} (Client: {$device->client_id}): off → on");
    //     }

    //     $this->info("Completed. Updated {$updatedCount} devices.");

    //     return 0;
    // }

    protected $signature = 'device:check-online-status {--timeout=3 : Timeout in seconds}';
    protected $description = 'Check and update device online status for both IotPartner and IotDevice (claim devices) based on last seen timestamp';

    public function handle()
    {
        $timeoutSeconds = (int) $this->option('timeout');
        $cutoffTime = Carbon::now()->subSeconds($timeoutSeconds);
        
        $this->info("[" . Carbon::now()->format('H:i:s') . "] Checking device online status...");
        $this->info("Timeout: {$timeoutSeconds} seconds");
        $this->info("Cutoff time: {$cutoffTime->format('Y-m-d H:i:s')}");
        
        $updatedCount = 0;
        
        // ==================== BAGIAN 1: UNTUK IOT_PARTNER (SUDAH CLAIM) ====================
        // Get all IotPartner devices that haven't sent data within timeout period
        $offlinePartners = IotPartner::where('status', '!=', 'offline')
            ->where(function($query) use ($cutoffTime) {
                $query->where('last_seen_at', '<', $cutoffTime)
                    ->orWhereNull('last_seen_at');
            })
            ->get();
        
        foreach ($offlinePartners as $partner) {
            // Cek log terakhir sebelum membuat log baru
            $lastLog = $partner->statusLogs()->latest()->first();
            $lastLogNorm = $lastLog ? (in_array(strtolower($lastLog->status), ['online', 'on', '1', 'true', 'active', 'yes']) ? 'online' : 'offline') : null;
            
            // Jika log terakhir sudah OFF, skip
            if ($lastLogNorm === 'offline') {
                $this->line("Partner {$partner->id}: Already offline (last log at {$lastLog->created_at})");
                continue;
            }
            
            $oldStatus = $partner->status;
            $partner->update([
                'status' => 'offline',
                'last_seen_at' => $partner->last_seen_at
            ]);
            
            // Create status log
            $partner->statusLogs()->create([
                'status' => 'offline'
            ]);
            
            $updatedCount++;
            $this->line("Partner {$partner->id} (Client: {$partner->client_id}): {$oldStatus} → offline");
        }
        
        // Get IotPartner devices that are back online
        $onlinePartners = IotPartner::where('last_seen_at', '>=', $cutoffTime)
            ->where('status', 'offline')
            ->get();
        
        foreach ($onlinePartners as $partner) {
            // Cek log terakhir sebelum membuat log ON
            $lastLog = $partner->statusLogs()->latest()->first();
            $lastLogNorm = $lastLog ? (in_array(strtolower($lastLog->status), ['online', 'on', '1', 'true', 'active', 'yes']) ? 'online' : 'offline') : null;
            
            // Jika log terakhir sudah ON, skip
            if ($lastLogNorm === 'online') {
                $this->line("Partner {$partner->id}: Already online (last log at {$lastLog->created_at})");
                continue;
            }
            
            $partner->update(['status' => 'online']);
            $partner->statusLogs()->create(['status' => 'online']);
            $updatedCount++;
            $this->line("Partner {$partner->id} (Client: {$partner->client_id}): offline → online");
        }
        
        // ==================== BAGIAN 2: UNTUK IOT_DEVICE (BELUM CLAIM / CLAIM PING) ====================
        // Get all IotDevice yang status 'on' (belum di claim) tapi sudah tidak mengirim ping
        $offlineDevices = IotDevice::where('status', IotDevice::STATUS_ON)
            ->where(function($query) use ($cutoffTime) {
                $query->where('last_ping_at', '<', $cutoffTime)
                    ->orWhereNull('last_ping_at');
            })
            ->get();
        
        foreach ($offlineDevices as $device) {
            // Cek apakah device ini sebenarnya sudah punya partner? (jika ya, jangan diubah di sini)
            $hasPartner = IotPartner::where('iot_device_id', $device->id)->exists();
            
            if ($hasPartner) {
                // Device sudah punya partner, skip karena akan dihandle oleh bagian 1
                $this->line("Device {$device->id} has partner, skipping IotDevice status update");
                continue;
            }
            
            $oldStatus = $device->status;
            
            // Kembalikan ke status normal (karena tidak ada ping)
            $device->update([
                'status' => IotDevice::STATUS_NORMAL,
                'last_ping_at' => null
            ]);
            
            $updatedCount++;
            $this->line("Device {$device->id} ({$device->device_name}): {$oldStatus} → normal (no ping)");
        }
        
        // Get IotDevice yang kembali online (mengirim ping)
        $onlineDevices = IotDevice::where('status', IotDevice::STATUS_NORMAL)
            ->where('last_ping_at', '>=', $cutoffTime)
            ->get();
        
        foreach ($onlineDevices as $device) {
            // Cek apakah device ini sebenarnya sudah punya partner?
            $hasPartner = IotPartner::where('iot_device_id', $device->id)->exists();
            
            if ($hasPartner) {
                // Device sudah punya partner, status harusnya 'claimed', bukan 'on'
                if ($device->status !== IotDevice::STATUS_CLAIMED) {
                    $device->update(['status' => IotDevice::STATUS_CLAIMED]);
                    $this->line("Device {$device->id}: status corrected to claimed");
                }
                continue;
            }
            
            $device->update(['status' => IotDevice::STATUS_ON]);
            $updatedCount++;
            $this->line("Device {$device->id} ({$device->device_name}): normal → on (ping received)");
        }
        
        // ==================== BAGIAN 3: UPDATE IOT_DEVICE STATUS BERDASARKAN CLAIM ====================
        // Pastikan device yang sudah punya partner statusnya 'claimed'
        $devicesWithPartner = IotDevice::whereHas('iotPartner')
            ->where('status', '!=', IotDevice::STATUS_CLAIMED)
            ->get();
        
        foreach ($devicesWithPartner as $device) {
            $device->update(['status' => IotDevice::STATUS_CLAIMED]);
            $this->line("Device {$device->id} ({$device->device_name}): synced to claimed status");
            $updatedCount++;
        }
        
        if ($updatedCount > 0) {
            \App\Events\DeviceClaimListUpdated::dispatch();
        }
        
        $this->info("Completed. Updated {$updatedCount} records.");
        
        return 0;
    }
}