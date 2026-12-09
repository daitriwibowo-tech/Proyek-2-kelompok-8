<?php

namespace App\Services;

use App\Models\DevicePairing;
use App\Models\Dryer;
use App\Models\MoistureDetail;
use App\Models\GrainTemperatureDetail;
use App\Models\RoomTemperatureDetail;
use App\Models\HumidityDetail;
use App\Models\BurnerTemperatureDetail;
use App\Models\AgitatorStatusDetail;
use App\Events\RealtimeUpdate;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

/**
 * Service BARU (terpisah dari SensorDataService) untuk menyimpan data sensor
 * mentah ke tabel *_details.
 *
 * DIBUAT karena SensorDataService lama membuang data ketika relasi
 * BedDryer::activeDryer mengembalikan null (relasi itu memfilter status dengan
 * string yang tidak cocok dengan nilai DB 'on going'). Service ini me-resolve
 * sesi aktif lewat query LANGSUNG dengan string status yang benar, sehingga
 * data 1 Juli dst. ikut tersimpan.
 *
 * Tidak mengubah SensorDataService maupun MqttSubscriber. Dipanggil dari command
 * baru mqtt:broadcast-realtime. Memakai updateOrCreate sehingga aman bila
 * kebetulan ada penyimpanan ganda (idempotent).
 */
class RealtimeSensorSaver
{
    /**
     * Simpan data sensor untuk satu device pairing (jika ada sesi aktif).
     * Mengembalikan dryer_id bila tersimpan, atau null bila tidak ada sesi aktif.
     */
    public static function save(string $devicePairingId, string $iotTypeName, array $data): ?int
    {
        try {
            $date = $data['date'] ?? Carbon::now()->format('Y-m-d');
            $rawTime = $data['time'] ?? Carbon::now()->format('H:i:s');
            $time = self::roundTimeTo5Seconds($rawTime);

            $devicePairing = DevicePairing::with('bedDryer')->find($devicePairingId);
            if (!$devicePairing || !$devicePairing->bedDryer) {
                Log::info('[RealtimeSensorSaver] Pairing/bed tidak ditemukan', [
                    'device_pairing_id' => $devicePairingId,
                ]);
                return null;
            }

            $bedDryer = $devicePairing->bedDryer;

            // Resolve sesi AKTIF via query LANGSUNG (status DB: 'on going' / 'pending').
            $activeDryer = Dryer::where('bed_dryer_id', $bedDryer->id)
                ->whereIn('status', ['on going', 'pending'])
                ->latest('id')
                ->first();

            if (!$activeDryer) {
                Log::info('[RealtimeSensorSaver] Tidak ada sesi aktif', [
                    'device_pairing_id' => $devicePairingId,
                    'bed_dryer_id'      => $bedDryer->id,
                ]);
                return null;
            }

            self::saveRaw((int) $devicePairing->id, strtolower(trim($iotTypeName)), $data, $date, $time);

            // Broadcast realtime ke channel process.{dryerId} (event realtime.update)
            // memakai RealtimeUpdate (ShouldBroadcastNow -> instan, tanpa queue worker).
            // Bentuk payload = kunci polos, cocok dgn _applyRealtimeData() di Flutter.
            self::broadcastRealtime((int) $activeDryer->id, $data);

            Log::info('[RealtimeSensorSaver] ✅ Tersimpan', [
                'device_pairing_id' => $devicePairingId,
                'dryer_id'          => $activeDryer->id,
                'iot_type'          => $iotTypeName,
                'date'              => $date,
                'time'              => $time,
                'moisture'          => $data['moisture'] ?? null,
            ]);

            return (int) $activeDryer->id;
        } catch (\Throwable $e) {
            Log::warning('[RealtimeSensorSaver] Gagal simpan: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Kirim data sensor ke WebSocket (channel process.{dryerId}, event
     * realtime.update) memakai event RealtimeUpdate yang ShouldBroadcastNow,
     * sehingga langsung terkirim TANPA perlu queue worker. Hanya kunci yang ada
     * di pesan yang disertakan; Flutter memakai nilai sebelumnya untuk kunci
     * yang tak ada (partial update aman).
     */
    protected static function broadcastRealtime(int $dryerId, array $data): void
    {
        try {
            $payload = ['status' => 'on going'];
            if (isset($data['moisture']))           $payload['moisture'] = (float) $data['moisture'];
            if (isset($data['grain_temperature']))  $payload['grain_temperature'] = (float) $data['grain_temperature'];
            if (isset($data['room_temperature']))   $payload['room_temperature'] = (float) $data['room_temperature'];
            if (isset($data['humidity']))           $payload['humidity'] = (float) $data['humidity'];
            if (isset($data['burner_temperature'])) $payload['burner_temperature'] = (float) $data['burner_temperature'];
            if (isset($data['agitator_status']))    $payload['agitator_status'] = $data['agitator_status'];

            broadcast(new RealtimeUpdate($dryerId, $payload));

            Log::debug('[RealtimeSensorSaver] 📡 Broadcast realtime.update', [
                'dryer_id' => $dryerId,
                'keys'     => array_keys($payload),
            ]);
        } catch (\Throwable $e) {
            Log::warning('[RealtimeSensorSaver] Broadcast gagal: ' . $e->getMessage());
        }
    }

    /**
     * Tulis nilai sensor ke tabel *_details. Tiap tabel dibungkus try/catch agar
     * skema yang berbeda (mis. burner_temperature_details tanpa device_pairing_id)
     * tidak menggagalkan penyimpanan tabel lain.
     */
    protected static function saveRaw(int $devicePairingId, string $iotType, array $data, string $date, string $time): void
    {
        // SPR / Sensor All-in-One
        if (in_array($iotType, ['spr', 'sensor all-in-one', 'sensor kadar air', 'allinone', 'all-in-one'])) {
            $moistureUpdate = [];
            if (isset($data['moisture']) && is_numeric($data['moisture']) && (float) $data['moisture'] > 0) {
                $moistureUpdate['moisture_value'] = (float) $data['moisture'];
            }
            if (isset($data['adc_raw']) && is_numeric($data['adc_raw'])) {
                $moistureUpdate['adc_raw'] = (float) $data['adc_raw'];
            }
            if (isset($data['moisture_raw']) && is_numeric($data['moisture_raw'])) {
                $moistureUpdate['moisture_raw'] = (float) $data['moisture_raw'];
            }

            if (! empty($moistureUpdate)) {
                try {
                    MoistureDetail::updateOrCreate(
                        ['device_pairing_id' => $devicePairingId, 'date' => $date, 'time' => $time],
                        $moistureUpdate
                    );
                } catch (\Throwable $e) {
                    Log::warning('[RealtimeSensorSaver] Upsert gagal untuk MoistureDetail: ' . $e->getMessage());
                }
            }

            self::upsert(
                GrainTemperatureDetail::class,
                $devicePairingId,
                $date,
                $time,
                'grain_temperature_value',
                $data['grain_temperature'] ?? null
            );

            self::upsert(
                RoomTemperatureDetail::class,
                $devicePairingId,
                $date,
                $time,
                'room_temperature_value',
                $data['room_temperature'] ?? null
            );

            self::upsert(
                HumidityDetail::class,
                $devicePairingId,
                $date,
                $time,
                'humidity_value',
                $data['humidity'] ?? null
            );
        }

        // SPHA / Burner
        if (in_array($iotType, ['spha', 'burner', 'pemanas'])) {
            self::upsert(
                BurnerTemperatureDetail::class,
                $devicePairingId,
                $date,
                $time,
                'burner_temperature_value',
                $data['burner_temperature'] ?? null
            );

            if (isset($data['agitator_status'])) {
                try {
                    AgitatorStatusDetail::updateOrCreate(
                        ['device_pairing_id' => $devicePairingId, 'date' => $date, 'time' => $time],
                        ['agitator_status' => self::parseAgitatorStatus($data['agitator_status'])]
                    );
                } catch (\Throwable $e) {
                    Log::warning('[RealtimeSensorSaver] Agitator gagal: ' . $e->getMessage());
                }
            }
        }
    }

    /**
     * updateOrCreate satu nilai numerik > 0, dibungkus try/catch.
     */
    protected static function upsert(string $modelClass, int $devicePairingId, string $date, string $time, string $column, $value): void
    {
        if (!isset($value) || !is_numeric($value) || $value <= 0) {
            return;
        }
        try {
            $modelClass::updateOrCreate(
                ['device_pairing_id' => $devicePairingId, 'date' => $date, 'time' => $time],
                [$column => (float) $value]
            );
        } catch (\Throwable $e) {
            Log::warning('[RealtimeSensorSaver] Upsert gagal untuk ' . $modelClass . ': ' . $e->getMessage());
        }
    }

    protected static function parseAgitatorStatus($value): bool
    {
        if (is_bool($value)) return $value;
        if (is_string($value)) {
            return in_array(strtolower($value), ['true', '1', 'on', 'jalan', 'active', 'yes']);
        }
        if (is_numeric($value)) return (bool) $value;
        return false;
    }

    public static function roundTimeTo5Seconds(string $time): string
    {
        $cleaned = preg_replace('/\.[0-9]+.*/', '', trim($time));
        try {
            $c = Carbon::parse($cleaned);
            $sec = (int) $c->second;
            $roundedSec = (int) (floor($sec / 5) * 5);
            return $c->second($roundedSec)->format('H:i:s');
        } catch (\Throwable $e) {
            $sec = (int) date('s');
            $roundedSec = (int) (floor($sec / 5) * 5);
            return Carbon::now()->second($roundedSec)->format('H:i:s');
        }
    }
}
