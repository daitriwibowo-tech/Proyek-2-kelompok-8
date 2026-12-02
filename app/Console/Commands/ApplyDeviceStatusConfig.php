<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\DeviceStatusConfigService;

/**
 * Mengubah status IotPartner 'on' -> 'off' berdasarkan config/device_status.php.
 *
 * Jalan sekali (default):
 *   php artisan device:apply-status-config
 *
 * Jalan terus sebagai daemon (tanpa Kernel/scheduler):
 *   php artisan device:apply-status-config --watch --interval=10
 */
class ApplyDeviceStatusConfig extends Command
{
    protected $signature = 'device:apply-status-config
                            {--watch : jalankan terus-menerus (daemon)}
                            {--interval=10 : detik antar evaluasi saat --watch}';

    protected $description = 'Ubah status IoT on->off otomatis berdasarkan config/device_status.php';

    public function handle(DeviceStatusConfigService $service): int
    {
        $watch    = (bool) $this->option('watch');
        $interval = max(1, (int) $this->option('interval'));

        if ($watch) {
            $this->info("Watch mode aktif (tiap {$interval} detik). Tekan Ctrl+C untuk berhenti.");
        }

        do {
            $changed = $service->applyAutoOff();

            if (empty($changed)) {
                // Saat watch mode, jangan terlalu berisik
                if (!$watch) {
                    $this->info('Tidak ada device yang perlu dimatikan.');
                }
            } else {
                $this->info(now()->format('H:i:s') . ' - Device dimatikan: ' . count($changed));
                foreach ($changed as $c) {
                    $this->line("  Partner {$c['iot_partner_id']} -> off ({$c['reason']})");
                }
            }

            if (!$watch) {
                break; // sekali jalan, persis seperti versi lama
            }

            sleep($interval);
        } while (true);

        return self::SUCCESS;
    }
}
