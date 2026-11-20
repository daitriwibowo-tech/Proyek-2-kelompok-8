<?php

namespace App\Services;

use App\Models\IotDevice;
use App\Models\IotPartner;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

/**
 * Service TAMBAHAN (tidak mengubah service mana pun yang sudah ada).
 *
 * Memperbaiki akar masalah "device tidak pernah terlihat online" untuk device
 * yang belum paired. Handler claim ping bawaan
 * (DeviceClaimMqttService::processClaimPing) tidak menyegarkan timestamp
 * keberadaan device, sehingga IotPartner::isOnline() selalu false dan pairing
 * tidak pernah bisa dilakukan (deadlock).
 *
 * Service ini dipanggil command baru `mqtt:presence-subscribe` setiap kali
 * claim ping masuk, lalu menulis:
 *   - iot_devices.last_ping_at  = now()
 *   - iot_partners.last_seen_at = now()  (jika device sudah punya partner)
 *
 * Dengan begitu status online akurat di SELURUH aplikasi, bukan hanya saat
 * instalasi.
 */
class DevicePresenceService
{
    /**
     * Tandai bahwa device $iotDeviceId baru saja mengirim claim ping.
     *
     * @param  string|int  $iotDeviceId
     */
    public function touchFromClaimPing($iotTypeName, $iotDeviceId, array $data = []): void
    {
        $now = Carbon::now();

        // 1) Segarkan keberadaan IotDevice (dipakai untuk device yang BELUM paired).
        $deviceRows = IotDevice::where('id', $iotDeviceId)
            ->update(['last_ping_at' => $now]);

        // 2) Jika device sudah dipasangkan ke partner, segarkan juga last_seen_at
        //    partner-nya via Eloquent Model agar IotPartnerObserver menembakkan broadcast event WebSocket.
        $partners = IotPartner::where('iot_device_id', $iotDeviceId)->get();
        $partnerRows = $partners->count();
        foreach ($partners as $partner) {
            $partner->last_seen_at = $now;
            $partner->save();
        }

        Log::debug('Presence touched from claim ping', [
            'iot_type'      => $iotTypeName,
            'iot_device_id' => $iotDeviceId,
            'device_rows'   => $deviceRows,
            'partner_rows'  => $partnerRows,
            'device_name'   => $data['device_name'] ?? null,
        ]);
    }
}
