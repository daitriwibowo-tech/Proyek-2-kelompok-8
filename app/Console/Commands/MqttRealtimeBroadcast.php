<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\MqttService;
use App\Services\RealtimeBroadcaster;
use App\Services\RealtimeSensorSaver;
use App\Jobs\ProcessMqttSensorDataJob;
use Illuminate\Support\Facades\Log;

/**
 * Command MQTT TERPISAH khusus mem-broadcast data realtime ke WebSocket (Reverb).
 *
 * SENGAJA dipisah dari MqttSubscriber (mqtt:subscribe) & SensorDataService agar
 * file lama TIDAK diubah. Command ini "mendengar" topik sensor lalu:
 *   1) MENYIMPAN data sensor via service BARU RealtimeSensorSaver (resolusi
 *      sesi aktif yang benar — memperbaiki bug data terbuang di service lama).
 *   2) BROADCAST event RealtimeUpdate ke channel process.{dryerId}.
 *
 * Jalankan berdampingan dengan subscriber utama:
 *   php artisan mqtt:subscribe            (subscriber lama — tetap jalan)
 *   php artisan mqtt:broadcast-realtime   (simpan + broadcast realtime ke mobile)
 */
class MqttRealtimeBroadcast extends Command
{
    protected $signature = 'mqtt:broadcast-realtime';
    protected $description = 'Subscribe topik sensor MQTT lalu broadcast data realtime ke channel process.{dryerId} (tanpa menyimpan ke DB).';

    protected $mqttService;

    public function __construct(MqttService $mqttService)
    {
        parent::__construct();
        $this->mqttService = $mqttService;
    }

    public function handle()
    {
        $this->info('Starting MQTT Realtime Broadcaster...');
        $this->info('Listening to topic:');
        $this->info('  - proyek-dua/iot/sensor/+/+/+/+ (Sensor Data → broadcast only)');
        $this->info('Press Ctrl+C to stop');

        $sensorTopic = 'proyek-dua/iot/sensor/+/+/+/+';

        // Graceful shutdown
        if (function_exists('pcntl_signal')) {
            pcntl_signal(SIGINT, function () {
                $this->info("\nShutting down...");
                $this->mqttService->disconnect();
                exit(0);
            });
        }

        try {
            // Pakai subscribeMultipleWithHandlers (SAMA seperti MqttSubscriber):
            //   arg 1 = map topik => key handler
            //   arg 2 = map key handler => callback
            $this->mqttService->subscribeMultipleWithHandlers(
                [$sensorTopic => 'sensor'],
                [
                    'sensor' => function ($topic, $message) {
                        $this->handleSensor($topic, $message);
                    },
                ]
            );
        } catch (\Exception $e) {
            $this->error('Error: ' . $e->getMessage());
            Log::error('MQTT Realtime Broadcast error: ' . $e->getMessage());
            return 1;
        }

        return 0;
    }

    /**
     * Parse topik sensor → ambil device_pairing_id → broadcast realtime.
     * Topik: proyek-dua/iot/sensor/{iot_type}/{iot_device}/{iot_partner}/{device_pairing}
     */
    protected function handleSensor($topic, $message)
    {
        try {
            // Topik: proyek-dua/iot/sensor/{iot_type}/{iot_device}/{iot_partner}/{device_pairing}
            $topicParts = explode('/', $topic);
            if (count($topicParts) !== 7) {
                return; // format tidak valid, abaikan
            }

            $iotTypeName     = strtolower($topicParts[3]);
            $iotDeviceId     = $topicParts[4];
            $iotPartnerId    = $topicParts[5];
            $devicePairingId = $topicParts[6];

            // Decode payload JSON dari device.
            $data = json_decode($message, true);
            if (!is_array($data)) {
                Log::warning('[mqtt:broadcast-realtime] Payload bukan JSON valid', ['message' => $message]);
                $data = [];
            }

            if (!empty($data)) {
                ProcessMqttSensorDataJob::dispatch(
                    $iotTypeName,
                    $iotDeviceId,
                    $iotPartnerId,
                    $devicePairingId,
                    $data
                );
            }
        } catch (\Throwable $e) {
            // Jangan sampai satu pesan gagal menghentikan listener.
            Log::warning('[mqtt:broadcast-realtime] Gagal proses: ' . $e->getMessage());
        }
    }
}
