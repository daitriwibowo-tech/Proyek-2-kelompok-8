<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\IotPartner;
use App\Services\DeviceStatusService;
use Illuminate\Support\Facades\Log;

class DeviceOfflineSweeper extends Command
{
    // Nama command yang akan dipanggil di terminal
    protected $signature = 'device:offline-sweeper';

    protected $description = 'Menyapu status device yang stuck online dan mengembalikannya ke offline jika timeout.';

    public function handle(DeviceStatusService $statusService)
    {
        $this->info("Memulai Device Offline Sweeper...");

        // Timeout disamakan dengan controller MyDeviceController (15 detik)
        // agar logika 'online' di UI dan di database selaras.
        $timeoutSeconds = 15;

        while (true) {
            try {
                // Cari partner yang statusnya di DB masih 'online' (bukan offline),
                // TETAPI last_seen_at-nya sudah kedaluwarsa atau null.
                $stalePartners = IotPartner::withoutGlobalScopes()
                    ->where('status', '!=', 'offline')
                    ->where(function($query) use ($timeoutSeconds) {
                        $query->whereNull('last_seen_at')
                              ->orWhere('last_seen_at', '<', now()->subSeconds($timeoutSeconds));
                    })
                    ->get();

                foreach ($stalePartners as $partner) {
                    $this->warn("Device {$partner->id} terdeteksi mati. Mengubah status ke offline...");

                    // Kita memanggil method public dari service lama tanpa mengeditnya sama sekali
                    $statusService->checkAndSetOffline($partner->id, $partner->last_seen_at ?? now());
                }

            } catch (\Exception $e) {
                Log::error("[DeviceOfflineSweeper] Terjadi error saat sweep: " . $e->getMessage());
                $this->error("Error: " . $e->getMessage());
            }

            // Jeda 5 detik sebelum siklus penyapuan berikutnya (mencegah beban CPU 100%)
            sleep(5);
        }
    }
}
