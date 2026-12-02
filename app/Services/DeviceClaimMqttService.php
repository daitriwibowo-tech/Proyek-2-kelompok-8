<?php

namespace App\Services;

use App\Models\DeviceClaimRequest;
use App\Models\IotDevice;
use App\Models\IotPartner;
use App\Models\Client;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class DeviceClaimMqttService
{
    protected $mqttService;
    protected $timeoutSeconds = 60;

    public function __construct(MqttService $mqttService)
    {
        $this->mqttService = $mqttService;
    }

    /**
     * Proses claim ping dari ESP32
     */
    public function processClaimPing(string $iotTypeName, string $iotDeviceId, array $data): void
    {
        try {
            Log::info('Processing claim ping from device', [
                'iot_type' => $iotTypeName,
                'device_id' => $iotDeviceId,
                'data' => $data
            ]);

            $reportedDeviceName = $data['device_name'] ?? '';
            $reportedDeviceId = $data['device_id'] ?? $iotDeviceId;

            $device = IotDevice::where('device_name', $reportedDeviceName)
                ->orWhere('id', $reportedDeviceId)
                ->first();

            if (!$device) {
                Log::warning('Device not found in database', [
                    'device_name' => $reportedDeviceName,
                    'device_id' => $reportedDeviceId
                ]);
                return;
            }

            $partner = IotPartner::where('iot_device_id', $device->id)->first();

            if ($partner && !$partner->isPendingClaim()) {
                $partner->updateLastSeen();
                Log::debug('Partner last_seen updated', [
                    'partner_id' => $partner->id,
                    'device_name' => $device->device_name
                ]);
            } else {
                $device->updateLastPing();
                Log::debug('Device ping recorded', [
                    'device_id' => $device->id,
                    'device_name' => $device->device_name,
                    'last_ping_at' => $device->last_ping_at?->toDateTimeString()
                ]);
                \App\Events\DeviceClaimListUpdated::dispatch();
            }

        } catch (\Exception $e) {
            Log::error('Error processing claim ping', [
                'error' => $e->getMessage(),
                'iot_device_id' => $iotDeviceId
            ]);
        }
    }

    /**
     * Kirim claim command ke ESP32
     */
    public function sendClaimCommand(IotDevice $device, Client $client, ?string $requestId = null): ?DeviceClaimRequest
    {
        // Cek apakah device online
        if (!$device->isOnline()) {
            Log::warning('Device is offline, cannot claim', [
                'device_id' => $device->id
            ]);
            return null;
        }

        // Cek apakah sudah ada claim request pending
        $existingPending = DeviceClaimRequest::where('iot_device_id', $device->id)
            ->whereIn('status', ['pending', 'sent'])
            ->first();

        if ($existingPending) {
            Log::warning('Pending claim request exists', [
                'request_id' => $existingPending->request_id
            ]);
            return null;
        }

        // Hapus partner lama yang gagal agar perangkat dapat dialokasikan ulang
        IotPartner::where('iot_device_id', $device->id)
            ->where('status', 'failed')
            ->delete();

        // CEK APAKAH DEVICE SUDAH MEMILIKI PARTNER AKTIF
        $existingPartner = IotPartner::where('iot_device_id', $device->id)
            ->where('status', '!=', 'failed')
            ->first();
        
        if ($existingPartner) {
            Log::warning('Device already has active partner', [
                'device_id' => $device->id,
                'partner_id' => $existingPartner->id
            ]);
            return null;
        }

        // Generate unique request ID
        $requestId = $requestId ?: $this->generateRequestId();

        // 🔥 KRUSIAL: BUAT RECORD IOT_PARTNER DULU
        // Ini akan menghasilkan ID baru (misal: 6)
        $partner = IotPartner::create([
            'client_id' => $client->id,
            'iot_device_id' => $device->id, // Ini tetap device_id = 10
            'status' => 'offline', // Status pending
            'last_seen_at' => null
        ]);

        Log::info('🔥 IotPartner created with NEW ID', [
            'partner_id' => $partner->id, // Ini akan jadi ID 6 (bukan 10)
            'device_id' => $device->id,   // Ini tetap 10
            'client_id' => $client->id
        ]);

        // 🔥 KRUSIAL: Gunakan ID PARTNER yang baru dibuat, BUKAN ID DEVICE
        $partnerId = (string) $partner->id; // Ini akan jadi "6" (bukan "10")

        // Build payload dengan partner_id yang BENAR
        $payload = $this->buildClaimPayload($device, $client, $partnerId);

        // Create request record
        $request = DeviceClaimRequest::create([
            'request_id' => $requestId,
            'iot_device_id' => $device->id,
            'client_id' => $client->id,
            'iot_partner_id' => $partner->id,
            'status' => 'pending',
            'payload' => $payload
        ]);

        // Send MQTT message
        $this->sendClaimCommandMessage($device, $payload, $request, $partnerId, $partner);

        return $request;
    }

    /**
     * Build payload untuk claim command
     * 🔥 Pastikan partner_id yang dikirim adalah ID PARTNER (bukan ID DEVICE)
     */
    protected function buildClaimPayload(IotDevice $device, Client $client, string $partnerId): array
    {
        return [
            'request_id' => null,
            'action' => 'claim',
            'timestamp' => Carbon::now()->toIso8601String(),
            'device_info' => [
                'iot_device_id' => (string) $device->id, // Ini tetap ID device (10)
                'expected_device_name' => $device->device_name
            ],
            'claim_info' => [
                'partner_id' => $partnerId, // 🔥 Ini harus ID PARTNER (6), BUKAN ID DEVICE (10)
                'client_id' => (string) $client->id,
                'rmu_name' => $client->rmu_name
            ]
        ];
    }

    /**
     * Send claim command via MQTT
     */
    protected function sendClaimCommandMessage(IotDevice $device, array $payload, DeviceClaimRequest $request, string $partnerId, IotPartner $partner): void
    {
        // Add request_id to payload
        $payload['request_id'] = $request->request_id;

        // Build topic
        $iotTypeName = strtolower($device->iotType->name ?? 'unknown');
        $topic = "proyek-dua/iot/claim_command/{$iotTypeName}/{$device->id}";

        // Update request with latest payload
        $request->update([
            'payload' => $payload,
            'status' => 'pending'
        ]);

        // 🔥 DEBUG: Log payload untuk memastikan partner_id benar
        Log::info('🔥 Sending claim payload', [
            'partner_id' => $partnerId,
            'device_id' => $device->id,
            'full_payload' => $payload
        ]);

        // Send via MQTT with retry
        $maxRetries = 2;
        $success = false;

        for ($i = 0; $i < $maxRetries; $i++) {
            try {
                $result = $this->mqttService->publish($topic, $payload, 1);

                if ($result) {
                    $success = true;
                    break;
                }
            } catch (\Exception $e) {
                Log::warning("MQTT publish attempt " . ($i + 1) . " failed: " . $e->getMessage());
                sleep(1);
            }
        }

        if ($success) {
            $request->markAsSent($this->timeoutSeconds);

            Log::info('✅ Claim command sent to device', [
                'topic' => $topic,
                'request_id' => $request->request_id,
                'partner_id' => $partnerId, // 🔥 Ini harus 6
                'device_id' => $device->id   // 🔥 Ini 10
            ]);
        } else {
            Log::error('Failed to send claim command after retries', [
                'request_id' => $request->request_id,
                'topic' => $topic
            ]);

            $request->markAsFailed('Failed to send MQTT message after ' . $maxRetries . ' attempts');
            
            // Jika gagal kirim, set status partner ke failed
            $partner->update(['status' => 'failed']);
            Log::info('Marked pending partner status as failed due to send failure', [
                'partner_id' => $partner->id
            ]);
            
            // Reset status device
            $device->resetStatusAfterFailedClaim();
        }
    }

    /**
     * Process claim response from ESP32
     */
    public function processClaimResponse(string $topic, string $message): void
    {
        try {
            Log::info('Processing claim response', [
                'topic' => $topic,
                'message' => $message
            ]);

            $data = json_decode($message, true);

            if (!$data || !isset($data['request_id'])) {
                Log::warning('Invalid claim response', ['message' => $message]);
                return;
            }

            $requestId = $data['request_id'];
            $status = $data['status'] ?? 'unknown';
            $responseData = $data['data'] ?? [];

            $request = DeviceClaimRequest::where('request_id', $requestId)->first();

            if (!$request) {
                Log::warning('Claim request not found', ['request_id' => $requestId]);
                return;
            }

            if ($status === 'success') {
                $this->handleSuccessClaim($request, $responseData);
            } else {
                $this->handleFailedClaim($request, $responseData);
            }

        } catch (\Exception $e) {
            Log::error('Error processing claim response', [
                'error' => $e->getMessage(),
                'topic' => $topic,
                'message' => $message
            ]);
        }
    }

    /**
     * Handle successful claim response
     */
    /**
     * Handle successful claim response
     */
    protected function handleSuccessClaim(DeviceClaimRequest $request, array $responseData): void
    {
        $request->markAsConfirmed($responseData);

        $device = $request->iotDevice;
        $client = $request->client;

        // 🔥 Cari partner berdasarkan iot_partner_id yang ada di request
        $partner = $request->iotPartner;

        if ($partner) {
            // 🔥 Update status partner menjadi 'online'
            $partner->update([
                'client_id' => $client->id,
                'status' => 'online',
                'last_seen_at' => Carbon::now()
            ]);

            Log::info('✅ Partner updated to confirmed status', [
                'partner_id' => $partner->id,
                'device_id' => $device->id,
                'client_id' => $client->id
            ]);
        } else {
            // Fallback jika partner tidak ditemukan
            Log::warning('Partner not found on request, creating new one', [
                'device_id' => $device->id
            ]);

            $partner = IotPartner::create([
                'client_id' => $client->id,
                'iot_device_id' => $device->id,
                'status' => 'online',
                'last_seen_at' => Carbon::now()
            ]);
            $request->update(['iot_partner_id' => $partner->id]);
        }

        // Update status device menjadi claimed
        $device->markAsClaimed();

        Log::info('🎉 Device claim completed successfully', [
            'device_id' => $device->id,
            'device_name' => $device->device_name,
            'client_id' => $client->id,
            'partner_id' => $partner->id,
            'request_id' => $request->request_id
        ]);

        \App\Events\DeviceClaimRequestStatusUpdated::dispatch($request->request_id, 'confirmed');
        \App\Events\DeviceClaimListUpdated::dispatch();
    }

    /**
     * Handle failed claim response
     */
    protected function handleFailedClaim(DeviceClaimRequest $request, array $responseData): void
    {
        $errorMessage = $responseData['message'] ?? 'Device rejected the claim request';
        $request->markAsFailed($errorMessage);

        // Update status partner ke failed jika claim gagal
        $partner = $request->iotPartner;
        
        if ($partner) {
            $partner->update(['status' => 'failed']);
            Log::info('Updated pending partner status to failed due to claim rejection', [
                'partner_id' => $partner->id,
                'device_id' => $partner->iot_device_id
            ]);
        }

        // Reset status device
        if ($request->iotDevice) {
            $request->iotDevice->resetStatusAfterFailedClaim();
        }

        Log::warning('Claim request rejected by device', [
            'request_id' => $request->request_id,
            'error' => $errorMessage
        ]);

        \App\Events\DeviceClaimRequestStatusUpdated::dispatch($request->request_id, 'failed', $errorMessage);
        \App\Events\DeviceClaimListUpdated::dispatch();
    }

    /**
     * Handle timeout claim request
     */
    public function handleTimeout(DeviceClaimRequest $request): void
    {
        if (!$request->isPending()) {
            return;
        }

        $request->markAsTimeout();

        // Update status partner ke failed jika timeout
        $partner = $request->iotPartner;
        if ($partner && $partner->status === 'offline') {
            $partner->update(['status' => 'failed']);
            Log::info('Updated pending partner status to failed due to timeout', [
                'partner_id' => $partner->id,
                'request_id' => $request->request_id
            ]);
        }

        // Reset status device
        if ($request->iotDevice) {
            $request->iotDevice->resetStatusAfterFailedClaim();
        }

        Log::warning('Claim request timeout', [
            'request_id' => $request->request_id
        ]);

        \App\Events\DeviceClaimRequestStatusUpdated::dispatch($request->request_id, 'timeout', 'Waktu tunggu habis. Device tidak merespon.');
        \App\Events\DeviceClaimListUpdated::dispatch();
    }

    /**
     * Generate unique request ID
     */
    protected function generateRequestId(): string
    {
        return 'CLAIM_' . Str::upper(Str::random(16)) . '_' . Carbon::now()->timestamp;
    }

    /**
     * Retry failed claim request
     */
    public function retryClaim(DeviceClaimRequest $request): bool
    {
        if (!$request->isFailed() && $request->status !== 'timeout') {
            return false;
        }

        $maxRetries = 3;
        if ($request->retry_count >= $maxRetries) {
            Log::warning('Max retries reached for claim request', [
                'request_id' => $request->request_id
            ]);
            return false;
        }

        $request->incrementRetry();
        $request->update(['status' => 'pending']);

        $device = $request->iotDevice;

        if (!$device->isOnline()) {
            $request->markAsFailed('Device is offline');
            return false;
        }

        // Dapatkan partner dari request (tanpa global scopes)
        $partner = $request->iotPartner;
        
        if (!$partner) {
            // Buat partner baru jika tidak ada
            $partner = IotPartner::create([
                'client_id' => $request->client_id,
                'iot_device_id' => $device->id,
                'status' => 'offline',
                'last_seen_at' => null
            ]);
            $request->update(['iot_partner_id' => $partner->id]);
            
            Log::info('Created new partner for retry', [
                'partner_id' => $partner->id,
                'device_id' => $device->id
            ]);
        } else {
            // Reset status partner ke offline/pending jika statusnya failed
            $partner->update([
                'status' => 'offline',
                'last_seen_at' => null
            ]);
            Log::info('Reset partner status to offline for retry', [
                'partner_id' => $partner->id,
                'device_id' => $device->id
            ]);
        }

        // 🔥 KRUSIAL: Gunakan ID PARTNER, BUKAN ID DEVICE
        $partnerId = (string) $partner->id; 
        
        // Update payload dengan partner_id yang BENAR
        $payload = $request->payload;
        $payload['claim_info']['partner_id'] = $partnerId; 
        $payload['claim_info']['client_id'] = (string) $request->client_id;
        
        $this->sendClaimCommandMessage($device, $payload, $request, $partnerId, $partner);

        return true;
    }
}