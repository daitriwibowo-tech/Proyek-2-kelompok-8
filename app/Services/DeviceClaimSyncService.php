<?php

namespace App\Services;

use App\Models\Client;
use App\Models\DeviceClaimRequest;
use App\Models\IotPartner;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Service TAMBAHAN (tidak mengubah DeviceClaimMqttService / DevicePairingMqttService
 * yang sudah ada).
 *
 * Dipakai untuk dua kasus:
 *  1. registerDevice() di DeviceInstallationController -- supaya firmware
 *     langsung disinkronkan (isClaimed=true + subscribe topik pairing) tepat
 *     setelah IotPartner dibuat di database.
 *  2. Endpoint force-claim -- untuk menyamakan firmware device yang sudah
 *     punya IotPartner di database tapi belum pernah menerima claim_command
 *     (misalnya karena dulu dibuat lewat jalur lama sebelum perbaikan ini).
 *
 * Memakai ResilientMqttPublisher (koneksi sekali pakai, Client ID unik,
 * timeout pendek) -- BUKAN MqttService bawaan DeviceClaimMqttService yang
 * connect sekali saat konstruksi dan bisa hang/timeout per-request.
 */
class DeviceClaimSyncService
{
    public function __construct(
        protected ResilientMqttPublisher $publisher
    ) {}

    /**
     * Kirim claim_command ke firmware untuk partner yang SUDAH ADA di
     * database. Tidak membuat/menghapus IotPartner -- hanya mengirim sinyal
     * ke device supaya firmware menyimpan partner_id-nya dan mulai subscribe
     * ke topik pairing.
     *
     * @return array{request_id:string, published:bool, topic:string}
     */
    public function sendClaimCommand(IotPartner $partner, ?Client $client = null): array
    {
        $partner->loadMissing('iotDevice.iotType', 'client');
        $client = $client ?? $partner->client;

        $type   = strtolower(optional(optional($partner->iotDevice)->iotType)->name ?? 'unknown');
        $device = $partner->iot_device_id;
        $topic  = "SriPintar/IOT/claim_command/{$type}/{$device}";

        $requestId = 'CLAIM_' . Str::upper(Str::random(16)) . '_' . Carbon::now()->timestamp;

        $payload = [
            'request_id' => $requestId,
            'action'     => 'claim',
            'timestamp'  => Carbon::now()->toIso8601String(),
            'device_info' => [
                'iot_device_id'        => (string) $device,
                'expected_device_name' => optional($partner->iotDevice)->device_name ?? '',
            ],
            'claim_info' => [
                'partner_id' => (string) $partner->id,
                'client_id'  => (string) $partner->client_id,
                'rmu_name'   => optional($client)->rmu_name ?? '',
            ],
        ];

        // Catat sebagai DeviceClaimRequest (model yang sudah ada) supaya kalau
        // firmware membalas, processClaimResponse() bawaan tetap bisa
        // menemukan request ini lewat request_id -- tanpa mengubah service itu.
        try {
            DeviceClaimRequest::create([
                'request_id'    => $requestId,
                'iot_device_id' => $device,
                'client_id'     => $partner->client_id,
                'action'        => 'claim',
                'status'        => 'pending',
                'payload'       => $payload,
            ]);
        } catch (\Throwable $e) {
            // Non-fatal -- record tracking gagal tidak boleh menghalangi publish.
            Log::warning('DeviceClaimSyncService: gagal membuat DeviceClaimRequest', [
                'iot_partner_id' => $partner->id,
                'error'          => $e->getMessage(),
            ]);
        }

        $published = $this->publisher->publishJson($topic, $payload, 1, true);

        if ($published) {
            DeviceClaimRequest::where('request_id', $requestId)->update(['status' => 'sent']);
        }

        Log::info('DeviceClaimSyncService: claim_command dikirim', [
            'iot_partner_id' => $partner->id,
            'iot_device_id'  => $device,
            'topic'          => $topic,
            'published'      => $published,
        ]);

        return [
            'request_id' => $requestId,
            'published'  => $published,
            'topic'      => $topic,
        ];
    }
}
