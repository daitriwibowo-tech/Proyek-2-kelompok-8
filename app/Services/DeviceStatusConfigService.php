<?php

namespace App\Services;

use App\Models\IotPartner;
use App\Models\DryerDetail;
use App\Models\BurnerTemperatureDetail;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

/**
 * DeviceStatusConfigService
 * ------------------------------------------------------------------
 * Inti dari permintaan: "mengubah otomatis isi kolom status di tabel
 * iot_partners dari 'on' -> 'off' JIKA ADA BEBERAPA KONFIGURASI".
 *
 * Aturan ada di config/device_status.php (auto_off_rules). Service ini
 * hanya membaca konfigurasi tsb, mengevaluasi tiap IotPartner yang masih
 * 'on', lalu memaksa 'off' bila salah satu aturan terpenuhi.
 *
 * Tetap memakai pola anti-duplikat log yang sama seperti
 * DeviceStatusService (cek statusLogs terakhir sebelum menulis).
 */
class DeviceStatusConfigService
{
    public function __construct(
        protected DeviceStatusService $deviceStatusService
    ) {}

    /**
     * Evaluasi semua device 'on' dan matikan yang memenuhi aturan.
     * @return array<int, array{iot_partner_id:int, reason:string}>
     */
    public function applyAutoOff(): array
    {
        $rules   = config('device_status.auto_off_rules', []);
        $changed = [];

        $partners = IotPartner::with([
                'iotDevice.iotType',
                'devicePairing.bedDryer.activeDryer',
            ])
            ->where('status', 'on')
            ->get();

        foreach ($partners as $partner) {
            $reason = $this->evaluate($partner, $rules);

            if ($reason !== null) {
                $this->forceOff($partner, $reason);
                $changed[] = [
                    'iot_partner_id' => $partner->id,
                    'reason'         => $reason,
                ];
            }
        }

        if (!empty($changed)) {
            Log::info('Auto-off by config applied', ['count' => count($changed)]);
        }

        return $changed;
    }

    /**
     * Evaluasi satu device terhadap seluruh aturan.
     * Mengembalikan "reason" string bila harus OFF, atau null bila tetap ON.
     */
    public function evaluate(IotPartner $partner, array $rules): ?string
    {
        $now = Carbon::now();

        // 1) Heartbeat timeout
        if ($rules['heartbeat_timeout']['enabled'] ?? false) {
            $timeout = (int) ($rules['heartbeat_timeout']['timeout_seconds'] ?? 5);
            if (!$partner->last_seen_at
                || $partner->last_seen_at->diffInSeconds($now) > $timeout) {
                return 'heartbeat_timeout';
            }
        }

        // 2) Idle terlalu lama
        if ($rules['idle_minutes']['enabled'] ?? false) {
            $minutes = (int) ($rules['idle_minutes']['minutes'] ?? 30);
            if ($partner->last_seen_at
                && $partner->last_seen_at->diffInMinutes($now) >= $minutes) {
                return 'idle_timeout';
            }
        }

        // 3) Target moisture tercapai pada dryer aktif
        if ($rules['target_reached']['enabled'] ?? false) {
            $dryer = $partner->devicePairing?->bedDryer?->activeDryer;
            if ($dryer) {
                $target = $dryer->target_moisture
                    ?? ($rules['target_reached']['fallback_target_moisture'] ?? null);

                // Ambil moisture_avg terbaru dari dryer_details
                $latest = DryerDetail::where('dryer_id', $dryer->id)
                    ->whereNotNull('moisture_avg')
                    ->orderByDesc('date')->orderByDesc('time')
                    ->first();

                if ($target !== null
                    && $latest
                    && $latest->moisture_avg !== null
                    && (float) $latest->moisture_avg <= (float) $target) {
                    return 'target_reached';
                }
            }
        }

        // 4) Suhu burner melewati ambang aman
        if ($rules['max_burner_temperature']['enabled'] ?? false) {
            $max     = (float) ($rules['max_burner_temperature']['value'] ?? 80.0);
            $pairing = $partner->devicePairing;
            if ($pairing) {
                $latestBurner = BurnerTemperatureDetail::where('device_pairing_id', $pairing->id)
                    ->whereNotNull('burner_temperature_value')
                    ->orderByDesc('date')->orderByDesc('time')
                    ->first();

                if ($latestBurner
                    && (float) $latestBurner->burner_temperature_value > $max) {
                    return 'over_temperature';
                }
            }
        }

        // 5) Di luar jam operasional
        if ($rules['schedule']['enabled'] ?? false) {
            $tz       = $rules['schedule']['timezone'] ?? config('app.timezone');
            $nowLocal = Carbon::now($tz);
            $offAfter = Carbon::parse($rules['schedule']['off_after'] ?? '23:59', $tz);
            $onBefore = Carbon::parse($rules['schedule']['on_before'] ?? '00:00', $tz);

            if ($nowLocal->gte($offAfter) || $nowLocal->lt($onBefore)) {
                return 'out_of_schedule';
            }
        }

        return null;
    }

    /**
     * Paksa device menjadi OFF + tulis status log (anti-duplikat).
     */
    protected function forceOff(IotPartner $partner, string $reason): void
    {
        // Jangan tulis log OFF dobel
        $lastLog = $partner->statusLogs()->latest()->first();
        if ($lastLog && $lastLog->status === 'off') {
            $partner->update(['status' => 'off']);
            return;
        }

        $partner->update(['status' => 'off']);
        $partner->statusLogs()->create([
            'status'     => 'off',
            'created_at' => Carbon::now(),
        ]);

        Log::info('Device forced OFF by config rule', [
            'iot_partner_id' => $partner->id,
            'reason'         => $reason,
        ]);
    }
}
