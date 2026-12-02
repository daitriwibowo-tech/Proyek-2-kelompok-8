<?php

namespace App\Observers;

use App\Events\DryerTargetConfirmed;
use App\Models\DryerDeviceTarget;
use App\Models\Dryer;
use Illuminate\Support\Facades\Log;

/**
 * Observer untuk DryerDeviceTarget.
 *
 * Ketika DryerTargetMqttService (yang TIDAK diubah) memanggil
 * markAsConfirmed() → model updated → observer ini otomatis dipanggil
 * → broadcast DryerTargetConfirmed ke Flutter via Reverb WebSocket.
 *
 * Tidak ada perubahan pada service MQTT apapun.
 */
class DryerDeviceTargetObserver
{
    public function updated(DryerDeviceTarget $target): void
    {
        // Hanya broadcast saat confirmed_at baru saja diisi
        // (sebelumnya null, sekarang ada nilainya)
        $wasConfirmed = $target->wasChanged('confirmed_at')
            && $target->confirmed_at !== null
            && $target->getOriginal('confirmed_at') === null;

        if (!$wasConfirmed) {
            return;
        }

        $dryer      = Dryer::find($target->dryer_id);
        $iotPartner = $target->iotPartner;
        $deviceName = $iotPartner?->iotDevice?->device_name ?? 'Unknown';

        if (!$dryer) {
            return;
        }

        // Cari request terbaru untuk data request_id
        $latestRequest = $target->getLatestRequest();

        try {
            broadcast(new DryerTargetConfirmed($dryer, $latestRequest, $deviceName));

            Log::info('📡 DryerTargetConfirmed broadcast (via observer)', [
                'dryer_id'   => $dryer->id,
                'device'     => $deviceName,
                'confirmed_at' => $target->confirmed_at,
            ]);
        } catch (\Exception $e) {
            Log::error('❌ DryerTargetConfirmed broadcast failed: ' . $e->getMessage());
        }
    }
}
