<?php

namespace App\Console\Commands;

use App\Services\DevicePresenceService;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use PhpMqtt\Client\ConnectionSettings;
use PhpMqtt\Client\MqttClient;

/**
 * Command TAMBAHAN (tidak mengubah command/service yang sudah ada).
 *
 * Subscribe HANYA ke topik claim ping, lalu menyegarkan timestamp keberadaan
 * device lewat DevicePresenceService. Dijalankan BERDAMPINGAN dengan
 * `php artisan mqtt:subscribe` (proses & client MQTT terpisah).
 *
 *   php artisan mqtt:presence-subscribe
 */
class MqttPresenceSubscribe extends Command
{
    protected $signature = 'mqtt:presence-subscribe';
    protected $description = 'Subscribe ke topik claim ping dan menjaga presence device (last_ping_at / last_seen_at) tetap segar';

    protected DevicePresenceService $presence;

    /** Topik claim ping: proyek-dua/iot/claim_device/{iot_type}/{iot_device_id} */
    protected string $topic = 'proyek-dua/iot/claim_device/+/+';

    public function __construct(DevicePresenceService $presence)
    {
        parent::__construct();
        $this->presence = $presence;
    }

    public function handle(): int
    {
        $broker = env('MQTT_BROKER', 'broker.hivemq.com');
        $port   = (int) env('MQTT_PORT', 1883);
        // Client id UNIK agar tidak bentrok dengan koneksi `mqtt:subscribe`.
        $clientId = 'laravel_presence_' . uniqid();

        $this->info('Starting MQTT Presence Subscriber...');
        $this->info("  Broker: {$broker}:{$port}");
        $this->info("  Client: {$clientId}");
        $this->info("  Topic : {$this->topic} (Device Claim Ping)");
        $this->info('Press Ctrl+C to stop');

        if (function_exists('pcntl_signal')) {
            pcntl_signal(SIGINT, function () {
                $this->info("\nShutting down...");
                exit(0);
            });
        }

        $settings = (new ConnectionSettings())
            ->setConnectTimeout(60)
            ->setUseTls(false)
            ->setKeepAliveInterval(60);

        $connect = function () use ($broker, $port, $clientId, $settings) {
            $client = new MqttClient($broker, $port, $clientId);
            $client->connect($settings, true);
            return $client;
        };

        try {
            $client = $connect();
            $client->subscribe($this->topic, function ($topic, $message) {
                $this->processClaimPing($topic, $message);
            }, 0);
            Log::info('MQTT Presence subscriber connected', ['client_id' => $clientId]);

            $lastPing = time();
            while (true) {
                try {
                    $client->loop(true);

                    if (time() - $lastPing > 30) {
                        $client->ping();
                        $lastPing = time();
                    }

                    usleep(100000);

                    if (!$client->isConnected()) {
                        throw new \Exception('Connection lost');
                    }
                } catch (\Throwable $e) {
                    Log::warning('MQTT Presence connection issue: ' . $e->getMessage());
                    sleep(2);
                    $client = $connect();
                    $client->subscribe($this->topic, function ($topic, $message) {
                        $this->processClaimPing($topic, $message);
                    }, 0);
                    $lastPing = time();
                    Log::info('MQTT Presence re-subscribed');
                }
            }
        } catch (\Throwable $e) {
            $this->error('Error: ' . $e->getMessage());
            Log::error('MQTT Presence subscribe error: ' . $e->getMessage());
            return 1;
        }

        return 0;
    }

    protected function processClaimPing($topic, $message): void
    {
        try {
            // proyek-dua/iot/claim_device/{iot_type}/{iot_device_id}
            $parts = explode('/', $topic);
            if (count($parts) !== 5) {
                Log::warning('Presence: invalid claim ping topic', ['topic' => $topic]);
                return;
            }

            $iotTypeName = $parts[3];
            $iotDeviceId = $parts[4];

            $data = json_decode($message, true);
            if (!is_array($data)) {
                $data = [];
            }

            $this->presence->touchFromClaimPing($iotTypeName, $iotDeviceId, $data);

            $name = $data['device_name'] ?? "device {$iotDeviceId}";
            $this->info('presence updated: ' . $name . ' @ ' . Carbon::now()->format('H:i:s'));
        } catch (\Throwable $e) {
            Log::error('Presence: error processing claim ping', [
                'error' => $e->getMessage(),
                'topic' => $topic,
            ]);
        }
    }
}
