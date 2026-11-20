<?php

namespace App\Services;

use PhpMqtt\Client\MqttClient;
use PhpMqtt\Client\ConnectionSettings;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * FILE BARU - tidak mengubah MqttService / DevicePairingMqttService yang ada.
 *
 * Masalah yang diselesaikan:
 *  - Error "[65] Transferring data over socket failed" + hang ~30 detik
 *    (Maximum execution time exceeded di MqttClient.php) saat publish.
 *  - Penyebab: MQTT_CLIENT_ID statis (laravel_mqtt_client_sri_pintar_kafabi5)
 *    dipakai bersama banyak koneksi di broker publik. Broker hanya mengizinkan
 *    SATU koneksi per Client ID, sehingga koneksi saling menendang.
 *
 * Solusi:
 *  - Setiap publish memakai CLIENT ID UNIK -> tidak ada tabrakan.
 *  - Connect & socket timeout pendek -> gagal cepat, request tidak menggantung.
 *  - Clean session, publish, lalu langsung disconnect.
 */
class ResilientMqttPublisher
{
    private string $host;
    private int $port;
    private int $timeout;

    public function __construct()
    {
        // Pakai config bila ada; fallback ke env; fallback terakhir ke nilai broker Anda.
        // (Aman walau config:cache aktif karena ada default eksplisit.)
        $this->host    = (string) (config('mqtt.broker')
            ?? config('mqtt.host')
            ?? env('MQTT_BROKER')
            ?: 'broker.hivemq.com');
        $this->port    = (int) (config('mqtt.port') ?? env('MQTT_PORT') ?: 1883);
        $this->timeout = (int) (env('MQTT_PUBLISH_TIMEOUT') ?: 5);
    }

    /** Bangun Client ID yang selalu unik per koneksi. */
    private function uniqueClientId(): string
    {
        return 'sri_pub_' . substr((string) getmypid(), 0, 6) . '_' . Str::lower(Str::random(10));
    }

    /**
     * Publish satu pesan (string) dengan koneksi sekali pakai ber-Client-ID unik.
     * Return true bila terkirim tanpa exception.
     */
    public function publish(string $topic, string $message, int $qos = 1, bool $retain = true): bool
    {
        $settings = (new ConnectionSettings())
            ->setConnectTimeout($this->timeout)
            ->setSocketTimeout($this->timeout)
            ->setKeepAliveInterval(10);

        $client = null;
        try {
            $client = new MqttClient($this->host, $this->port, $this->uniqueClientId());
            $client->connect($settings, true); // clean session
            $client->publish($topic, $message, $qos, $retain);
            $client->disconnect();
            return true;
        } catch (\Throwable $e) {
            Log::warning('ResilientMqttPublisher gagal publish', [
                'topic' => $topic,
                'error' => $e->getMessage(),
            ]);
            try { $client?->disconnect(); } catch (\Throwable $ignored) {}
            return false;
        }
    }

    /** Publish payload array sebagai JSON. */
    public function publishJson(string $topic, array $payload, int $qos = 1, bool $retain = true): bool
    {
        return $this->publish($topic, json_encode($payload), $qos, $retain);
    }

    /**
     * Hapus retained pada sekumpulan topik (payload kosong + retain = broker hapus).
     * Tidak akan menggantung walau broker lambat (timeout pendek per topik).
     */
    public function clearRetained(array $topics): int
    {
        $n = 0;
        foreach ($topics as $t) {
            if ($this->publish($t, '', 1, true)) {
                $n++;
            }
        }
        return $n;
    }
}
