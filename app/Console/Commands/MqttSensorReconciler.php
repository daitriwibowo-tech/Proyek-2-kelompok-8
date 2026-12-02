<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use App\Models\IotPartner;
use App\Services\SensorDataService;
use PhpMqtt\Client\MqttClient;
use PhpMqtt\Client\ConnectionSettings;

class MqttSensorReconciler extends Command
{
    // Nama command yang akan dipanggil di terminal
    protected $signature = 'mqtt:sensor-reconciler';

    protected $description = 'Menangkap data sensor dari topic mismatch dan meneruskannya ke pairing yang benar tanpa mengubah service lama.';

    public function handle(SensorDataService $sensorDataService)
    {
        // Konfigurasi koneksi (Bisa disesuaikan jika menggunakan facade/config yang berbeda)
        $server   = env('MQTT_HOST', 'broker.hivemq.com');
        $port     = env('MQTT_PORT', 1883);
        $clientId = 'sripintar_reconciler_' . uniqid();

        $this->info("Memulai MQTT Sensor Reconciler...");
        $this->info("Menghubungkan ke broker: {$server}:{$port}");

        $mqtt = new MqttClient($server, $port, $clientId);

        $settings = (new ConnectionSettings)
            ->setKeepAliveInterval(60)
            ->setConnectTimeout(10)
            ->setUseTls(env('MQTT_TLS', false));

        try {
            $mqtt->connect($settings, true);
            $this->info("Berhasil terhubung ke broker MQTT!");

            // Subscribe ke wildcard: mengabaikan device_pairing_id yang basi di belakang
            $wildcardTopic = 'proyek-dua/iot/sensor/+/+/+/+';

            $mqtt->subscribe($wildcardTopic, function (string $topic, string $message) use ($sensorDataService) {
                $this->processReconciliation($topic, $message, $sensorDataService);
            }, 0);

            $this->info("Mendengarkan topic: {$wildcardTopic}");
            $mqtt->loop(true);

        } catch (\Exception $e) {
            $this->error("Koneksi MQTT terputus: " . $e->getMessage());
            Log::error("[MqttSensorReconciler] Terputus: " . $e->getMessage());
        }
    }

    private function processReconciliation($topic, $message, SensorDataService $sensorDataService)
    {
        // Format Topic: proyek-dua/iot/sensor/{iot_type}/{device_id}/{partner_id}/{pairing_id_basi}
        $topicParts = explode('/', $topic);

        if (count($topicParts) < 7) {
            return; // Format topic tidak valid, abaikan.
        }

        $iotType        = strtolower($topicParts[3]);
        $deviceId       = $topicParts[4];
        $partnerId      = $topicParts[5];
        $stalePairingId = $topicParts[6]; // ID ini yang kita curigai basi dari NVS ESP32

        // 1. Cari partner (tanpa scope, berjaga-jaga jika ada soft-delete/status filter)
        $partner = IotPartner::withoutGlobalScopes()->find($partnerId);

        if (!$partner) {
            return; // Partner memang sudah tidak ada di DB, abaikan.
        }

        // 2. Ambil Device Pairing yang BENAR dan AKTIF langsung dari database
        $correctPairing = $partner->devicePairing;

        if ($correctPairing) {
            $correctPairingId = (string) $correctPairing->id;

            // 3. Jika terjadi mismatch, panggil SensorDataService dengan ID yang BENAR
            $payload = json_decode($message, true);

            if ($payload) {
                if ($stalePairingId !== $correctPairingId) {
                    $this->info("Mismatch dikoreksi! Topic ID: {$stalePairingId} -> DB ID: {$correctPairingId}");
                }

                try {
                    // Kita oper data ke service asli (TIDAK ADA KODE SERVICE LAMA YANG DIUBAH)
                    $sensorDataService->processSensorData(
                        $iotType,
                        $deviceId,
                        $partnerId,
                        $correctPairingId, // <-- INI SOLUSINYA: Timpa dengan ID valid
                        $payload
                    );
                } catch (\Exception $e) {
                    Log::error("[MqttSensorReconciler] Gagal menyimpan data: " . $e->getMessage());
                }
            }
        }
    }
}
