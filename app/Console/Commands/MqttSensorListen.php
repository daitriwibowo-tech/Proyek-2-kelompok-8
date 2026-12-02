<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\MqttService;
use App\Services\SensorDataService;
use App\Services\DeviceStatusService;
use App\Jobs\ProcessMqttSensorDataJob;
use App\Jobs\ProcessMqttDeviceStatusJob;
use Illuminate\Support\Facades\Log;

/**
 * Versi pengganti `mqtt:sensor-subscribe` yang memakai API MqttService yang
 * benar: subscribeMultipleWithHandlers() (sama seperti command mqtt:subscribe).
 *
 * File lama (MqttSensorSubscribe & MqttSubscriber) TIDAK diubah.
 *
 * Jalankan: php artisan mqtt:sensor-listen
 */
class MqttSensorListen extends Command
{
    protected $signature = 'mqtt:sensor-listen';
    protected $description = 'Subscribe topic sensor & status IoT (memakai subscribeMultipleWithHandlers)';

    protected $mqttService;
    protected $sensorDataService;
    protected $deviceStatusService;

    public function __construct(
        MqttService $mqttService,
        SensorDataService $sensorDataService,
        DeviceStatusService $deviceStatusService
    ) {
        parent::__construct();
        $this->mqttService = $mqttService;
        $this->sensorDataService = $sensorDataService;
        $this->deviceStatusService = $deviceStatusService;
    }

    public function handle()
    {
        $this->info('Starting MQTT Sensor Listener...');
        $this->info('Listening to topics:');
        $this->info('  - proyek-dua/iot/sensor/+/+/+/+ (Sensor Data)');
        $this->info('  - proyek-dua/iot/status/+/+/+ (Device Status)');
        $this->info('Press Ctrl+C to stop');

        // Map: topic pattern => handler key
        $topics = [
            'proyek-dua/iot/sensor/+/+/+/+' => 'sensor',
            'proyek-dua/iot/status/+/+/+'   => 'status',
        ];

        // Register signal handlers for graceful shutdown
        if (function_exists('pcntl_signal')) {
            pcntl_signal(SIGINT, function () {
                $this->info("\nShutting down...");
                $this->mqttService->disconnect();
                exit(0);
            });
        }

        try {
            // Pakai method yang BENAR (sama seperti command mqtt:subscribe)
            $this->mqttService->subscribeMultipleWithHandlers($topics, [
                'sensor' => function ($topic, $message) {
                    $this->processSensorMessage($topic, $message);
                },
                'status' => function ($topic, $message) {
                    $this->processStatusMessage($topic, $message);
                },
            ]);
        } catch (\Exception $e) {
            $this->error('Error: ' . $e->getMessage());
            Log::error('MQTT Sensor Listen error: ' . $e->getMessage());
            return 1;
        }

        return 0;
    }

    /**
     * Process sensor data message
     */
    protected function processSensorMessage($topic, $message)
    {
        try {
            // Parse topic: proyek-dua/iot/sensor/{iot_type}/{iot_device}/{iot_partner}/{device_pairings}
            $topicParts = explode('/', $topic);

            if (count($topicParts) !== 7) {
                Log::warning('Invalid sensor topic format', ['topic' => $topic]);
                return;
            }

            if ($topicParts[0] !== 'proyek-dua' || $topicParts[1] !== 'iot' || $topicParts[2] !== 'sensor') {
                Log::warning('Invalid sensor topic prefix', ['topic' => $topic]);
                return;
            }

            $iotTypeName     = strtolower($topicParts[3]);
            $iotDeviceId     = $topicParts[4];
            $iotPartnerId    = $topicParts[5];
            $devicePairingId = $topicParts[6];

            $data = json_decode($message, true);

            if (!$data || !is_array($data)) {
                Log::warning('Invalid JSON message', ['message' => $message]);
                return;
            }

            $this->info("Dispatching sensor data job for device pairing: {$devicePairingId}");

            ProcessMqttSensorDataJob::dispatch(
                $iotTypeName,
                $iotDeviceId,
                $iotPartnerId,
                $devicePairingId,
                $data
            );

            $this->info("✓ Sensor data queued successfully");

        } catch (\Exception $e) {
            Log::error('Error processing sensor message', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'topic' => $topic,
            ]);
            $this->error('Error: ' . $e->getMessage());
        }
    }

    /**
     * Process device status message
     */
    protected function processStatusMessage($topic, $message)
    {
        try {
            // Parse topic: proyek-dua/iot/status/{iot_type}/{iot_device_id}/{iot_partner_id}
            $topicParts = explode('/', $topic);

            if (count($topicParts) !== 6) {
                Log::warning('Invalid status topic format', ['topic' => $topic]);
                return;
            }

            if ($topicParts[0] !== 'proyek-dua' || $topicParts[1] !== 'iot' || $topicParts[2] !== 'status') {
                Log::warning('Invalid status topic prefix', ['topic' => $topic]);
                return;
            }

            $iotTypeName  = $topicParts[3];
            $iotDeviceId  = $topicParts[4];
            $iotPartnerId = $topicParts[5];

            $data = json_decode($message, true);

            if (!$data || !is_array($data)) {
                Log::warning('Invalid JSON status message', ['message' => $message]);
                return;
            }

            $status = $this->extractStatus($data);

            if ($status === null) {
                Log::warning('No valid status found in message', ['data' => $data]);
                return;
            }

            $this->info("Dispatching device status job for IoT Partner: {$iotPartnerId}");

            ProcessMqttDeviceStatusJob::dispatch(
                $iotPartnerId,
                $iotDeviceId,
                $iotTypeName,
                $status,
                $data
            );

            $this->info("✓ Status queued successfully");

        } catch (\Exception $e) {
            Log::error('Error processing status message', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'topic' => $topic,
            ]);
            $this->error('Error: ' . $e->getMessage());
        }
    }

    /**
     * Extract status from various payload formats
     */
    protected function extractStatus($data): ?string
    {
        if (isset($data['status'])) {
            $status = strtolower(trim($data['status']));

            if (in_array($status, ['on', '1', 'true', 'online', 'active', 'yes'])) {
                return 'online';
            }
            if (in_array($status, ['off', '0', 'false', 'offline', 'inactive', 'no'])) {
                return 'offline';
            }
        }

        if (isset($data['online'])) {
            return $data['online'] ? 'online' : 'offline';
        }

        if (isset($data['connected'])) {
            return $data['connected'] ? 'online' : 'offline';
        }

        return null;
    }
}
