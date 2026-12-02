<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use App\Models\IotPartner;
use App\Services\SensorDataService;
use App\Services\DeviceStatusService;
use App\Jobs\ProcessMqttSensorDataJob;
use PhpMqtt\Client\MqttClient;
use PhpMqtt\Client\ConnectionSettings;

class MqttGuardian extends Command
{
    protected $signature = 'mqtt:guardian';
    protected $description = 'Command Penyelamat: Auto-Heal Split Brain, Rekonsiliasi Sensor, Presence Tracker, dan Offline Sweeper.';

    public function handle(SensorDataService $sensorService, DeviceStatusService $statusService)
    {
        $server   = env('MQTT_HOST', 'broker.hivemq.com');
        $port     = env('MQTT_PORT', 1883);

        $this->info("Memulai MQTT Guardian Daemon (Ultimate Mode)...");

        while (true) {
            try {
                $clientId = 'sripintar_guardian_' . uniqid();
                $mqtt = new MqttClient($server, $port, $clientId);

                $settings = (new ConnectionSettings)
                    ->setKeepAliveInterval(60)
                    ->setConnectTimeout(10)
                    ->setUseTls(env('MQTT_TLS', false));

                $mqtt->connect($settings, true);
                $this->info("\n✓ Terhubung ke broker: {$server}");

                // 1. PRESENCE TRACKER: Mendengarkan sinyal "Ping" agar alat tidak divonis Offline
                $statusTopic = 'proyek-dua/iot/status/+/+/+';
                $mqtt->subscribe($statusTopic, function (string $topic, string $message) {
                    $parts = explode('/', $topic);
                    $partnerId = $parts[5] ?? null;
                    if ($partnerId) {
                        IotPartner::withoutGlobalScopes()->where('id', $partnerId)->update([
                            'last_seen_at' => now(),
                            'status' => 'online'
                        ]);
                    }
                }, 0);
                $this->info("✓ Mendengarkan sinyal kehadiran (Ping): {$statusTopic}");

                // 2. SENSOR RECONCILER & SPLIT-BRAIN HEALER
                $sensorTopic = 'proyek-dua/iot/sensor/+/+/+/+';
                // Passing $mqtt agar Guardian bisa menembak balik perintah ke alat
                $mqtt->subscribe($sensorTopic, function (string $topic, string $message) use ($sensorService, $statusService, $mqtt) {
                    $this->processReconciliation($topic, $message, $sensorService, $statusService, $mqtt);
                }, 0);
                $this->info("✓ Mendengarkan anomali sensor: {$sensorTopic}");

                // 3. OFFLINE SWEEPER
                $lastSweepTime = time();
                $mqtt->registerLoopEventHandler(function (MqttClient $client, float $elapsedTime) use (&$lastSweepTime, $statusService) {
                    if (time() - $lastSweepTime >= 15) {
                        $lastSweepTime = time();
                        $this->sweepOfflineDevices($statusService);
                    }
                });
                $this->info("✓ Menjadwalkan pembersihan offline tiap 15 detik.");

                $mqtt->loop(true);
            } catch (\Exception $e) {
                $this->error("\n[!] Koneksi MQTT terputus: " . $e->getMessage());
                Log::warning("[MqttGuardian] Terputus. Auto-reconnect: " . $e->getMessage());
                $this->warn("Mencoba menghubungkan ulang dalam 5 detik...");
                sleep(5);
            }
        }
    }

    private function processReconciliation($topic, $message, SensorDataService $sensorService, DeviceStatusService $statusService, MqttClient $mqtt)
    {
        $topicParts = explode('/', $topic);
        if (count($topicParts) < 7) return;

        $iotType        = strtolower($topicParts[3]);
        $deviceId       = $topicParts[4];
        $partnerId      = $topicParts[5];
        $stalePairingId = $topicParts[6];

        $partner = IotPartner::withoutGlobalScopes()->with('iotDevice')->find($partnerId);
        if (!$partner) return;

        $correctPairing = $partner->devicePairing;

        // ========================================================
        // FITUR BARU: PENYEMBUHAN SPLIT BRAIN OTOMATIS
        // ========================================================
        if (!$correctPairing) {
            $this->error("Split Brain Terdeteksi! ESP32 (ID: {$deviceId}) nyangkut di mode Paired.");
            $this->warn("Menembakkan obat: Memaksa ESP32 untuk Unpair...");

            // Pura-pura update last_seen_at agar UI di HP langsung berubah dari Offline -> Online
            $partner->update(['last_seen_at' => now(), 'status' => 'online']);

            // Tembak MQTT Unpair langsung ke otak ESP32
            $unpairTopic = "proyek-dua/iot/pairing/{$iotType}/{$deviceId}/{$partnerId}";
            $unpairPayload = json_encode([
                'request_id' => 'guardian_heal_' . time(),
                'action' => 'unpair',
                'device_info' => [
                    'expected_device_name' => $partner->iotDevice->device_name ?? ''
                ]
            ]);
            $mqtt->publish($unpairTopic, $unpairPayload, 0);
            return;
        }

        $correctPairingId = (string) $correctPairing->id;

            $payload = json_decode($message, true);
            if ($payload) {
                $this->warn("Mismatch dikoreksi! Topic ID: {$stalePairingId} -> DB ID: {$correctPairingId}");

                try {
                    ProcessMqttSensorDataJob::dispatch(
                        $iotType,
                        $deviceId,
                        $partnerId,
                        $correctPairingId,
                        $payload
                    );
                } catch (\Exception $e) {
                    \Illuminate\Support\Facades\Log::error("[MqttGuardian] Gagal antrikan data: " . $e->getMessage());
                }
            }
        }
    }

    private function sweepOfflineDevices(DeviceStatusService $statusService)
    {
        try {
            $timeoutSeconds = 15;
            $stalePartners = IotPartner::withoutGlobalScopes()
                ->where('status', '!=', 'offline')
                ->where(function ($query) use ($timeoutSeconds) {
                    $query->whereNull('last_seen_at')
                        ->orWhere('last_seen_at', '<', now()->subSeconds($timeoutSeconds));
                })
                ->get();

            foreach ($stalePartners as $partner) {
                $this->info("Device {$partner->id} terdeteksi offline. Memperbarui status DB...");
                $statusService->checkAndSetOffline($partner->id, $partner->last_seen_at ?? now());
            }
        } catch (\Exception $e) {
        }
    }
}
