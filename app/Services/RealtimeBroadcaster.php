<?php

namespace App\Services;

use App\Events\RealtimeUpdate;
use App\Models\Dryer;
use App\Models\MoistureDetail;
use App\Models\GrainTemperatureDetail;
use App\Models\RoomTemperatureDetail;
use App\Models\RoomHumidityDetail;
use App\Models\InletTemperatureDetail;
use App\Models\InletHumidityDetail;
use App\Models\AgitatorDetail;
use App\Models\AgitatorStatusDetail;
use App\Models\BlowerDetail;
use App\Models\AirFlowDetail;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;
use App\Models\DeviceToken;
use App\Models\OperatorTask;
use App\Services\FcmService;

/**
 * Service untuk mem-broadcast data realtime pengeringan ke channel
 * process.{dryerId} setiap kali data sensor baru masuk dari MQTT.
 */
class RealtimeBroadcaster
{
    /**
     * Cari sesi pengeringan AKTIF berdasarkan device_pairing_id, lalu broadcast.
     * Dipanggil dari MQTT subscriber setelah data sensor tersimpan.
     */
    public static function broadcastForPairing($devicePairingId): void
    {
        $pairingId = (int) $devicePairingId;

        // 1. Prioritaskan sesi pengeringan AKTIF (on going / pending) terbaru
        $dryer = Dryer::with('bedDryer.devicePairings')
            ->whereIn('status', [Dryer::STATUS_PENDING, Dryer::STATUS_ONGOING, 'ongoing'])
            ->whereHas('bedDryer.devicePairings', function ($q) use ($pairingId) {
                $q->where('device_pairings.id', $pairingId);
            })
            ->latest('id')
            ->first();

        // 2. Jika tidak ada sesi aktif, cari sesi yang sedang dalam tahap finalisasi
        if (!$dryer) {
            $dryer = Dryer::with('bedDryer.devicePairings')
                ->where('status', Dryer::STATUS_ON_FINALIZATION)
                ->whereHas('bedDryer.devicePairings', function ($q) use ($pairingId) {
                    $q->where('device_pairings.id', $pairingId);
                })
                ->latest('id')
                ->first();
        }

        if (!$dryer) {
            Log::info('[RealtimeBroadcaster] Tidak ada sesi aktif untuk pairing ' . $pairingId . ' → skip broadcast.');
            return;
        }

        self::broadcastForDryer($dryer);
    }

    /**
     * Bangun payload realtime untuk satu dryer & broadcast event RealtimeUpdate.
     */
    public static function broadcastForDryer(Dryer $dryer): void
    {
        $readings = self::latestDeviceReadings($dryer);

        // $moisture = $readings['moisture'];
        // $targetReached = $moisture !== null
        //     && $dryer->target_moisture !== null
        $moisture = $readings['moisture'];
        $isSessionValidForNotif = $dryer->created_at ? ($dryer->created_at->diffInSeconds(now()) >= 15) : false;
        $targetReached = $moisture !== null
            && $dryer->target_moisture !== null
            && $moisture <= $dryer->target_moisture
            && $isSessionValidForNotif; // Tambahkan syarat waktu di sini

        // --- TAMBAHAN PELACAK (LOG) ---
        Log::info("[DEBUG FCM] Cek Target | Live Moisture: {$moisture} | Target DB: {$dryer->target_moisture} | Kondisi Terpenuhi? " . ($targetReached ? 'YA' : 'TIDAK'));
        $payload = [
            'dryer_id'           => $dryer->id,
            'status'             => $dryer->status,
            'target_moisture'    => $dryer->target_moisture !== null ? (float) $dryer->target_moisture : 14.0,
            'moisture'           => $moisture,
            'grain_temperature'  => $readings['grain_temperature'],
            'room_temperature'   => $readings['room_temperature'],
            'humidity'           => $readings['humidity'],
            'room_humidity'      => $readings['room_humidity'],
            'inlet_temperature'  => $readings['inlet_temperature'],
            'inlet_humidity'     => $readings['inlet_humidity'],
            'burner_temperature' => $readings['inlet_temperature'],
            'burner_humidity'    => $readings['inlet_humidity'],
            'agitator_status'    => $readings['agitator_status'],
            'blower_status'      => $readings['blower_status'],
            'air_flow'           => $readings['air_flow'],
            'devices'            => $readings['devices'] ?? [],
            'remaining_seconds'  => self::remainingSeconds($dryer),
            'target_reached'     => $targetReached,
            'updated_at'         => now()->toDateTimeString(),
        ];

        try {
            broadcast(new RealtimeUpdate($dryer->id, $payload));
        } catch (\Throwable $e) {
            Log::warning('[RealtimeBroadcaster] Gagal broadcast RealtimeUpdate: ' . $e->getMessage());
        }

        // if ($targetReached) {
        //     $cacheKey = "dryer_target_notified_{$dryer->id}";
        //     if (!Cache::has($cacheKey)) {
        //         // Ubah menjadi 5 menit saja selama masa development/testing
        //         Cache::put($cacheKey, true, now()->addMinutes(5));
        //         self::sendTargetReachedFcm($dryer, $moisture);
        //     }
        // }
        if ($targetReached) {
            $cacheKey = "dryer_target_notified_{$dryer->id}";
            if (!Cache::has($cacheKey)) {
                // Kunci notifikasi 24 jam agar hanya terkirim SEKALI saja per sesi pengeringan
                Cache::put($cacheKey, true, now()->addHours(24));
                Log::info("[DEBUG FCM] Memanggil fungsi pengirim notifikasi...");
                self::sendTargetReachedFcm($dryer, $moisture);
            } else {
                Log::info("[DEBUG FCM] Notifikasi ditahan karena sudah dikirim untuk sesi dryer ini.");
            }
        }

        Log::info('[RealtimeBroadcaster] ✅ Broadcast process.' . $dryer->id, $payload);
    }

    private static function sendTargetReachedFcm(Dryer $dryer, ?float $moisture): void
    {
        try {
            $bedName = $dryer->bedDryer->name ?? ("Bed Dryer #" . $dryer->bed_dryer_id);
            $client = $dryer->bedDryer?->warehouse?->address?->client ?? null;
            $targetVal = $dryer->target_moisture ?? 14;

            $payload = [
                'title' => 'Target Kadar Air Tercapai',
                'body'  => "{$bedName} telah mencapai target kadar air ({$moisture}% / target {$targetVal}%).",
                'data'  => [
                    'type'             => 'target_reached',
                    'dryer_id'         => (string) $dryer->id,
                    'bed_name'         => (string) $bedName,
                    'target_moisture'  => (string) $targetVal,
                    'current_moisture' => (string) $moisture,
                ]
            ];

            // 1. Buat Notifikasi DB & Broadcast WebSocket Live (Lonceng Header React)
            $recipientUserIds = collect();
            if ($client && $client->user_id) {
                $recipientUserIds->push($client->user_id);
            }

            try {
                $opUserIds = \App\Models\OperatorTask::where('bed_dryer_id', $dryer->bed_dryer_id)
                    ->whereIn('status', ['assigned', 'in_progress'])
                    ->with(['operator.user'])
                    ->get()
                    ->map(fn($t) => $t->operator?->user?->id)
                    ->filter();

                $recipientUserIds = $recipientUserIds->merge($opUserIds)->unique();
            } catch (\Throwable $e) {}

            foreach ($recipientUserIds as $userId) {
                try {
                    $notif = \App\Models\Notification::create([
                        'user_id'              => $userId,
                        'notification_type_id' => 1,
                        'title'                => 'Target Kadar Air Tercapai!',
                        'message'              => "Target Kadar Air Tercapai! Gabah pada mesin {$bedName} sudah mencapai target {$targetVal}% (Kadar air saat ini: {$moisture}%).",
                        'is_read'              => false,
                    ]);

                    // Broadcast WebSocket NewNotificationEvent agar lonceng di header React bertambah secara live
                    broadcast(new \App\Events\NewNotificationEvent($notif));
                } catch (\Throwable $e) {
                    Log::warning("[WebSocket] Gagal simpan/broadcast notifikasi ke user {$userId}: " . $e->getMessage());
                }
            }

            // 2. EKSEKUSI FCM PUSH NOTIFICATION (Fungsi Original FCM)
            try {
                $fcm = app(FcmService::class);

                // 1. KIRIM KE CLIENT (Pemilik Gudang/Alat)
                if ($client && $client->user_id) {
                    $fcm->sendToClient($client->user_id, $payload);
                    \Illuminate\Support\Facades\Log::info('[FCM] Terkirim ke Client: ' . $client->user_id);
                }

                // 2. KIRIM KE OPERATOR (Yang sedang di-assign ke mesin ini)
                $opIds = \App\Models\OperatorTask::where('bed_dryer_id', $dryer->bed_dryer_id)
                    ->whereIn('status', ['assigned', 'in_progress'])
                    ->with(['operator.user'])
                    ->get()
                    ->map(fn($t) => $t->operator?->user?->id)
                    ->filter()
                    ->unique()
                    ->values();

                foreach ($opIds as $opId) {
                    $fcm->sendToOperator($opId, $payload);
                }

                if ($opIds->isNotEmpty()) {
                    \Illuminate\Support\Facades\Log::info('[FCM] Terkirim ke Operator', ['recipients' => $opIds->all()]);
                }
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning('[FCM] Gagal kirim notifikasi: ' . $e->getMessage());
            }
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('[FCM] Exception sendTargetReachedFcm: ' . $e->getMessage());
        }
    }

    private static function sendTargetReachedNotification(Dryer $dryer, ?float $moisture): void
    {
        self::sendTargetReachedFcm($dryer, $moisture);
    }

    private static function latestDeviceReadings(Dryer $dryer): array
    {
        $result = [
            'moisture'           => null,
            'grain_temperature'  => null,
            'room_temperature'   => null,
            'humidity'           => null,
            'room_humidity'      => null,
            'inlet_temperature'  => null,
            'inlet_humidity'     => null,
            'burner_temperature' => null,
            'burner_humidity'    => null,
            'agitator_status'    => null,
            'blower_status'      => null,
            'air_flow'           => null,
            'devices'            => [],
        ];

        $bed = $dryer->bedDryer;
        if (!$bed) return $result;

        $activePartnerIds = \App\Models\PairedDevice::where('bed_dryer_id', $dryer->bed_dryer_id)
            ->pluck('iot_partner_id')
            ->toArray();

        $pairingsQuery = \App\Models\DevicePairing::with(['iotPartner.iotDevice.iotType'])
            ->where('bed_dryer_id', $dryer->bed_dryer_id);

        if (!empty($activePartnerIds)) {
            $pairingsQuery->whereIn('iot_partner_id', $activePartnerIds);
        }

        $pairings = $pairingsQuery->get();

        if ($pairings->isEmpty()) return $result;

        $latestAny = function ($modelClass, int $pairingId, ?int $partnerId, string $col) {
            try {
                $ids = array_filter([$pairingId, $partnerId]);
                return $modelClass::whereIn('device_pairing_id', $ids)
                    ->whereNotNull($col)
                    ->latest('date')->latest('time')->first();
            } catch (\Throwable $e) {
                return null;
            }
        };
        // Tambahkan "use ($dryer)" agar kita bisa membandingkan waktunya
        // $latestAny = function ($modelClass, int $pairingId, ?int $partnerId, string $col) use ($dryer) {
        //     try {
        //         $ids = array_filter([$pairingId, $partnerId]);
        //         return $modelClass::whereIn('device_pairing_id', $ids)
        //             ->whereNotNull($col)
        //             // KUNCI UTAMA: Hanya baca data sensor yang masuk SETELAH tombol "Mulai" ditekan
        //             ->where('created_at', '>=', $dryer->created_at)
        //             ->latest('date')->latest('time')->first();
        //     } catch (\Throwable $e) {
        //         return null;
        //     }
        // };

        $moistureVals = $grainVals = $roomVals = $humidityVals = $roomHumidityVals = $inletVals = $inletHumidityVals = $airFlowVals = [];
        $devicesList = [];

        foreach ($pairings as $pairing) {
            $pid = $pairing->id;
            $partnerId = $pairing->iot_partner_id;
            $partner = $pairing->iotPartner;
            $device = $partner?->iotDevice;
            $type = $device?->iotType;

            $deviceName = $device?->device_name ?? ('Perangkat IoT #' . $pid);
            $deviceType = $type?->name ?? ($device?->device_type ?? 'IoT');
            $deviceSerial = $device?->serial_number ?? ($partnerId ? (string)$partnerId : '-');

            $m = $latestAny(MoistureDetail::class, $pid, $partnerId, 'moisture_value');
            $mVal = ($m && $m->moisture_value !== null) ? (float) $m->moisture_value : null;
            if ($mVal !== null) $moistureVals[] = $mVal;

            $g = $latestAny(GrainTemperatureDetail::class, $pid, $partnerId, 'grain_temperature_value');
            $gVal = ($g && $g->grain_temperature_value !== null) ? (float) $g->grain_temperature_value : null;
            if ($gVal !== null) $grainVals[] = $gVal;

            $r = $latestAny(RoomTemperatureDetail::class, $pid, $partnerId, 'room_temperature_value');
            $rVal = ($r && $r->room_temperature_value !== null) ? (float) $r->room_temperature_value : null;
            if ($rVal !== null) $roomVals[] = $rVal;

            $rh = $latestAny(RoomHumidityDetail::class, $pid, $partnerId, 'room_humidity_value');
            $rhVal = ($rh && $rh->room_humidity_value !== null) ? (float) $rh->room_humidity_value : null;
            if ($rhVal !== null) $roomHumidityVals[] = $rhVal;

            $inlet = $latestAny(InletTemperatureDetail::class, $pid, $partnerId, 'inlet_temperature_value');
            $inletVal = ($inlet && $inlet->inlet_temperature_value !== null) ? (float) $inlet->inlet_temperature_value : null;
            if ($inletVal !== null) $inletVals[] = $inletVal;

            $inletHum = $latestAny(InletHumidityDetail::class, $pid, $partnerId, 'inlet_humidity_value');
            $inletHumVal = ($inletHum && $inletHum->inlet_humidity_value !== null) ? (float) $inletHum->inlet_humidity_value : null;
            if ($inletHumVal !== null) $inletHumidityVals[] = $inletHumVal;

            $af = $latestAny(AirFlowDetail::class, $pid, $partnerId, 'air_flow_value');
            $afVal = ($af && $af->air_flow_value !== null) ? (float) $af->air_flow_value : null;
            if ($afVal !== null) $airFlowVals[] = $afVal;

            $agStatus = null;
            try {
                $ag = $latestAny(AgitatorDetail::class, $pid, $partnerId, 'agitator_value');
                if ($ag && $ag->agitator_status !== null) {
                    $agStatus = $ag->agitator_status ? 'on' : 'off';
                }
            } catch (\Throwable $e) {
            }

            $blStatus = null;
            try {
                $bl = $latestAny(BlowerDetail::class, $pid, $partnerId, 'blower_value');
                if ($bl && $bl->blower_status !== null) {
                    $blStatus = $bl->blower_status ? 'on' : 'off';
                }
            } catch (\Throwable $e) {
            }

            if ($result['agitator_status'] === null && $agStatus !== null) {
                $result['agitator_status'] = $agStatus;
            }
            if ($result['blower_status'] === null && $blStatus !== null) {
                $result['blower_status'] = $blStatus;
            }

            $isOnline = $partner ? $partner->isOnline(15) : false;

            $devicesList[] = [
                'device_pairing_id'  => $pid,
                'id'                 => $pid,
                'iot_partner_id'     => $pairing->iot_partner_id,
                'device_name'        => $deviceName,
                'device_type'        => $deviceType,
                'iot_type_name'      => $deviceType,
                'device_serial'      => $deviceSerial,
                'serial_number'      => $deviceSerial,
                'is_online'          => $isOnline,
                'moisture'           => $mVal,
                'grain_temperature'  => $gVal,
                'room_temperature'   => $rVal,
                'humidity'           => $rhVal,
                'room_humidity'      => $rhVal,
                'inlet_temperature'  => $inletVal,
                'inlet_humidity'     => $inletHumVal,
                'burner_temperature' => $inletVal,
                'burner_humidity'    => $inletHumVal,
                'agitator_status'    => $agStatus,
                'blower_status'      => $blStatus,
                'air_flow'           => $afVal,
            ];
        }

        $avg = fn(array $v) => count($v) ? round(array_sum($v) / count($v), 2) : null;

        $result['moisture']           = $avg($moistureVals);
        $result['grain_temperature']  = $avg($grainVals);
        $result['room_temperature']   = $avg($roomVals);
        $result['humidity']           = $avg($roomHumidityVals);
        $result['room_humidity']      = $avg($roomHumidityVals);
        $result['inlet_temperature']  = $avg($inletVals);
        $result['inlet_humidity']     = $avg($inletHumidityVals);
        $result['burner_temperature'] = $result['inlet_temperature'];
        $result['burner_humidity']    = $result['inlet_humidity'];
        $result['air_flow']           = $avg($airFlowVals);
        $result['devices']            = $devicesList;

        return $result;
    }

    private static function remainingSeconds(Dryer $dryer): ?int
    {
        if ($dryer->status !== Dryer::STATUS_ONGOING) return 0;
        if (!$dryer->start_date) return null;

        $estMin = $dryer->estimated_duration;
        $startStr = $dryer->start_date instanceof Carbon ? $dryer->start_date->format('Y-m-d') : (string) $dryer->start_date;
        $timeStr  = $dryer->start_time instanceof Carbon ? $dryer->start_time->format('H:i:s') : (string) ($dryer->start_time ?? '00:00:00');
        $start    = Carbon::parse("{$startStr} {$timeStr}");

        if ($estMin && $estMin > 0) {
            $target = $start->copy()->addMinutes($estMin);
            $diff   = now()->diffInSeconds($target, false);
            return max(0, (int) $diff);
        }

        $elapsedMin = (int) $start->diffInMinutes(now());
        $roughEst   = max(120, $elapsedMin + 60);
        $target     = $start->copy()->addMinutes($roughEst);
        $diff       = now()->diffInSeconds($target, false);
        return max(0, (int) $diff);
    }
}
