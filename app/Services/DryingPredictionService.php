<?php

namespace App\Services;

use App\Events\PredictionUpdated;
use App\Models\Dryer;
use App\Models\DryerDetail;
use App\Models\DryerDetailEstimation;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * DryingPredictionService
 *
 * Service inti yang dipanggil setiap kali data sensor IoT baru masuk.
 * Alur kerja:
 *  1. Ambil data konfigurasi dryer (initial_weight, target_moisture, dll.)
 *  2. Ambil data sensor terbaru dari dryer_details
 *  3. Hitung moisture_delta = initial_moisture - current_moisture
 *  4. Bangun payload sesuai format GabahInput FastAPI
 *  5. Kirim Http::post ke FastAPI /predict
 *  6. Broadcast PredictionUpdated ke channel process.{dryerId} via Reverb
 *  7. Simpan estimasi ke dryer_detail_estimations & update dryers.avg_estimated_duration
 */
class DryingPredictionService
{
    /** URL endpoint FastAPI Machine Learning */
    protected string $fastApiUrl;

    /** Timeout HTTP request ke FastAPI (detik) */
    protected int $httpTimeout;

    public function __construct()
    {
        $this->fastApiUrl  = env('ML_API_URL', 'http://127.0.0.1:8001/predict');
        $this->httpTimeout = (int) config('services.fastapi.timeout', 3);
    }

    /**
     * Entry point utama — dipanggil dari SensorDetailObserver setiap kali
     * data sensor baru tersimpan ke database.
     *
     * @param  int  $pairingId  device_pairing_id yang baru menyimpan data sensor
     */
    public static function handleForPairing(int $pairingId): void
    {
        try {
            // Cari sesi pengeringan AKTIF yang menggunakan device pairing ini
            $dryer = Dryer::whereIn('status', [Dryer::STATUS_ONGOING, 'ongoing'])
                ->whereHas('bedDryer.devicePairings', function ($q) use ($pairingId) {
                    $q->where('device_pairings.id', $pairingId);
                })
                ->latest('id')
                ->first();

            if (!$dryer) {
                return; // Tidak ada sesi aktif — skip prediksi
            }

            app(\App\Http\Controllers\Api\DryingPredictionController::class)->predict(request(), $dryer->id);

        } catch (Throwable $e) {
            Log::warning('[DryingPrediction] handleForPairing gagal: ' . $e->getMessage(), [
                'pairing_id' => $pairingId,
            ]);
        }
    }

    /**
     * Jalankan prediksi ML untuk satu sesi pengeringan (Dryer).
     * Dapat dipanggil langsung dari controller untuk trigger manual.
     *
     * @param  Dryer  $dryer
     * @return array|null  Hasil prediksi ['estimasi_menit', 'estimasi_jam'] atau null jika gagal
     */
    public function predict(Dryer $dryer): ?array
    {
        try {
            // ── 1. Ambil data sensor terbaru ──────────────────────────────────────
            $latestDetail = DryerDetail::where('dryer_id', $dryer->id)
                ->latest('date')
                ->latest('time')
                ->first();

            if (!$latestDetail) {
                Log::info('[DryingPrediction] Belum ada data sensor untuk dryer #' . $dryer->id);
                return null;
            }

            $currentMoisture = (float) ($latestDetail->moisture_avg ?? 0);

            // ── 2. Ambil data konfigurasi awal dari tabel dryers ─────────────────
            // initial_moisture ada langsung di field dryers (bukan dryer_details)
            $initialMoisture     = (float) ($dryer->initial_moisture    ?? $currentMoisture);
            $initialWeight       = (float) ($dryer->initial_weight       ?? 0);
            $targetMoisture      = (float) ($dryer->target_moisture      ?? 14.0);
            $grainLength         = (float) ($dryer->grain_length         ?? 45.0);

            // ── 3. Ambil data sensor pada awal pengeringan (dryer_details pertama) ─
            $firstDetail = DryerDetail::where('dryer_id', $dryer->id)
                ->oldest('date')
                ->oldest('time')
                ->first();

            // Gunakan data awal dari detail pertama jika tersedia, fallback ke latest
            $initialGrainTemp   = (float) ($firstDetail?->grain_temperature_avg  ?? $latestDetail->grain_temperature_avg  ?? 0);
            $initialRoomTemp    = (float) ($firstDetail?->room_temperature_avg   ?? $latestDetail->room_temperature_avg   ?? 0);
            $initialBurnerTemp  = (float) ($firstDetail?->inlet_temperature_avg  ?? $latestDetail->inlet_temperature_avg  ?? 0);

            // ── 4. Hitung moisture_delta ──────────────────────────────────────────
            // moisture_delta = kadar air awal (konfigurasi) - kadar air saat ini (sensor)
            $moistureDelta = round($initialMoisture - $currentMoisture, 4);

            // Jika delta negatif (sensor anomali / sudah di bawah target), set ke 0
            if ($moistureDelta < 0) {
                $moistureDelta = 0.0;
            }

            // ── 5. Hitung pct_jenis_gabah_A ───────────────────────────────────────
            // Nilai merupakan persentase komposisi gabah utama (index 0) dalam campuran.
            // Dataset training menggunakan nilai 50 (campuran 2 jenis) atau 100 (1 jenis).
            $pctGabahA = $this->getPctGabahA($dryer);

            // ── 6. Ambil status aktuator terbaru ─────────────────────────────────
            $agitatorStatus = (int) ($latestDetail->or_agitator_status ?? 0);
            $blowerStatus   = (int) ($latestDetail->or_blower_status   ?? 0);

            // ── 7. Bangun payload untuk FastAPI ───────────────────────────────────
            $payload = [
                'initial_weight'         => $initialWeight,
                'target_moisture'        => $targetMoisture,
                'grain_length'           => $grainLength,
                'pct_jenis_gabah_A'      => $pctGabahA,
                'initial_moisture_avg'   => $initialMoisture,
                'initial_grain_temp_avg' => $initialGrainTemp,
                'initial_room_temp_avg'  => $initialRoomTemp,
                'initial_burner_temp_avg'=> $initialBurnerTemp,
                'agitator_status'        => $agitatorStatus,
                'blower_status'          => $blowerStatus,
                'moisture_delta'         => $moistureDelta,
            ];

            Log::debug('[DryingPrediction] Payload ke FastAPI', [
                'dryer_id' => $dryer->id,
                'payload'  => $payload,
            ]);

            // ── 8. Kirim ke FastAPI /predict ──────────────────────────────────────
            try {
                $response = Http::timeout($this->httpTimeout)
                    ->withoutVerifying()
                    ->post($this->fastApiUrl, $payload);
            } catch (Throwable $e) {
                Log::error('[DryingPrediction] Exception HTTP request ke FastAPI ML: ' . $e->getMessage(), [
                    'dryer_id' => $dryer->id,
                ]);
                return null;
            }

            if (!$response->successful()) {
                Log::error('[DryingPrediction] FastAPI error', [
                    'dryer_id' => $dryer->id,
                    'status'   => $response->status(),
                    'body'     => $response->body(),
                ]);
                return null;
            }

            $result = $response->json();

            if (($result['status'] ?? '') !== 'success') {
                Log::warning('[DryingPrediction] Respons FastAPI tidak sukses', [
                    'dryer_id' => $dryer->id,
                    'result'   => $result,
                ]);
                return null;
            }

            $estimasiMenit = (float) $result['estimasi_menit'];
            $estimasiJam   = (float) $result['estimasi_jam'];

            Log::info(
                "[DryingPrediction] ✅ Prediksi berhasil: {$estimasiMenit} menit ({$estimasiJam} jam) untuk dryer #{$dryer->id}",
                ['moisture_delta' => $moistureDelta, 'current_moisture' => $currentMoisture]
            );

            // ── 9. Simpan estimasi ke dryer_detail_estimations ────────────────────
            $this->saveEstimation($dryer, $latestDetail->id, (int) round($estimasiMenit));

            // ── 10. Update avg_estimated_duration di tabel dryers ─────────────────
            $this->updateDryerAvgEstimation($dryer, (int) round($estimasiMenit));

            // ── 11. Broadcast PredictionUpdated ke Reverb → React & Flutter ───────
            $this->broadcastPrediction(
                $dryer->id,
                $estimasiMenit,
                $estimasiJam,
                $moistureDelta,
                $currentMoisture,
                $targetMoisture
            );

            return [
                'estimasi_menit' => $estimasiMenit,
                'estimasi_jam'   => $estimasiJam,
            ];

        } catch (Throwable $e) {
            Log::error('[DryingPrediction] Prediksi gagal untuk dryer #' . $dryer->id . ': ' . $e->getMessage(), [
                'file'  => $e->getFile(),
                'line'  => $e->getLine(),
            ]);
            return null;
        }
    }

    // ── Private helpers ───────────────────────────────────────────────────────

    /**
     * Hitung pct_jenis_gabah_A:
     * Persentase komposisi gabah pertama (index 0) dari dryer_grain_types pivot.
     *
     * Aturan:
     * - Jika hanya 1 jenis gabah → 100
     * - Jika lebih dari 1 jenis → ambil percent_composition gabah pertama (dibulatkan)
     * - Fallback → 100
     *
     * Dataset training menggunakan nilai diskrit: 50 atau 100.
     */
    protected function getPctGabahA(Dryer $dryer): float
    {
        try {
            // Eager load grain types dengan pivot percent_composition
            $grainTypes = $dryer->grainTypes()
                ->withPivot('percent_composition')
                ->orderBy('dryer_grain_types.id')
                ->get();

            if ($grainTypes->isEmpty()) {
                return 100.0; // Tidak ada data → asumsi 1 jenis = 100%
            }

            if ($grainTypes->count() === 1) {
                return 100.0; // Hanya 1 jenis gabah
            }

            // Ambil komposisi gabah pertama (index 0 = "gabah A")
            $firstGrain = $grainTypes->first();
            $pct = (float) ($firstGrain->pivot->percent_composition ?? 100.0);

            return round($pct, 2);

        } catch (Throwable $e) {
            Log::warning('[DryingPrediction] Gagal hitung pct_jenis_gabah_A: ' . $e->getMessage());
            return 100.0;
        }
    }

    /**
     * Simpan atau update record estimasi di tabel dryer_detail_estimations.
     */
    protected function saveEstimation(Dryer $dryer, int $detailId, int $estimatedMinutes): void
    {
        try {
            DryerDetailEstimation::updateOrCreate(
                [
                    'dryer_id'        => $dryer->id,
                    'dryer_detail_id' => $detailId,
                ],
                [
                    'estimated_duration' => $estimatedMinutes,
                ]
            );
        } catch (Throwable $e) {
            Log::warning('[DryingPrediction] Gagal simpan DryerDetailEstimation: ' . $e->getMessage());
        }
    }

    /**
     * Update kolom avg_estimated_duration di tabel dryers dengan nilai terbaru.
     */
    protected function updateDryerAvgEstimation(Dryer $dryer, int $estimatedMinutes): void
    {
        try {
            $dryer->avg_estimated_duration = $estimatedMinutes;
            $dryer->saveQuietly(); // saveQuietly() mencegah observer observer lain terpicu
        } catch (Throwable $e) {
            Log::warning('[DryingPrediction] Gagal update dryer avg_estimated_duration: ' . $e->getMessage());
        }
    }

    /**
     * Broadcast hasil prediksi ke channel process.{dryerId} via Laravel Reverb.
     * Menggunakan ShouldBroadcastNow → langsung dikirim tanpa queue worker.
     */
    protected function broadcastPrediction(
        int   $dryerId,
        float $estimasiMenit,
        float $estimasiJam,
        float $moistureDelta,
        float $currentMoisture,
        float $targetMoisture
    ): void {
        try {
            broadcast(new PredictionUpdated(
                $dryerId,
                $estimasiMenit,
                $estimasiJam,
                $moistureDelta,
                $currentMoisture,
                $targetMoisture
            ));

            Log::info("[DryingPrediction] 📡 Broadcast PredictionUpdated → channel process.{$dryerId}");

        } catch (Throwable $e) {
            Log::warning('[DryingPrediction] Gagal broadcast PredictionUpdated: ' . $e->getMessage());
        }
    }
}
