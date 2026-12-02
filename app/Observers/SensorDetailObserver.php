<?php

namespace App\Observers;

use App\Services\RealtimeBroadcaster;
use App\Services\DryingPredictionService;
use Illuminate\Support\Facades\Log;

/**
 * Observer generik untuk ke-6 model *_detail (MoistureDetail,
 * GrainTemperatureDetail, RoomTemperatureDetail, HumidityDetail,
 * BurnerTemperatureDetail, AgitatorStatusDetail).
 *
 * DIBUAT agar broadcast realtime.update jalan otomatis TANPA mengubah
 * SensorDataService.php maupun MqttSubscriber.php sama sekali — Eloquent
 * sudah menembakkan event "saved" setiap kali updateOrCreate() dipanggil,
 * jadi kita cukup "menyadap" event itu dari luar.
 *
 * Dibungkus try/catch agar kegagalan broadcast TIDAK PERNAH mengganggu
 * proses penyimpanan sensor yang sedang berjalan di SensorDataService.
 *
 * TAMBAHAN: Setelah broadcast sensor biasa, panggil DryingPredictionService
 * agar prediksi ML (estimasi sisa durasi) ikut diperbarui dan di-broadcast
 * ke frontend (React & Flutter) secara otomatis setiap kali sensor baru masuk.
 */
class SensorDetailObserver
{
    public function saved($model): void
    {
        $pairingId = $model->device_pairing_id ?? null;

        if ($pairingId === null) {
            return;
        }

        // ── Broadcast 1: Data sensor real-time (sudah ada sebelumnya) ────────────
        try {
            RealtimeBroadcaster::broadcastForPairing($pairingId);
        } catch (\Throwable $e) {
            Log::warning('[SensorDetailObserver] Gagal broadcast sensor: ' . $e->getMessage());
        }

        // ── Broadcast 2: Prediksi ML via FastAPI ──────────────────────────────────
        // Dipanggil hanya jika model yang berubah adalah MoistureDetail,
        // karena moisture adalah fitur paling krusial untuk prediksi durasi.
        // Untuk model lain (suhu, kelembaban, dll.) prediksi di-skip agar
        // tidak membanjiri FastAPI dengan request yang tidak signifikan.
        try {
            if ($model instanceof \App\Models\MoistureDetail) {
                DryingPredictionService::handleForPairing((int) $pairingId);
            }
        } catch (\Throwable $e) {
            Log::warning('[SensorDetailObserver] Gagal panggil DryingPredictionService: ' . $e->getMessage());
        }
    }
}
