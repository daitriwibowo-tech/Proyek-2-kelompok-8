<?php

namespace App\Services;

use App\Models\DevicePairing;
use App\Models\DevicePairingRequest;
use App\Models\IotPartner;
use App\Models\BedDryer;
use App\Events\DevicePairingEvent;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class DevicePairingMqttService
{
    protected $mqttService;
    protected $timeoutSeconds = 10;

    public function __construct(MqttService $mqttService)
    {
        $this->mqttService = $mqttService;
    }

    /**
     * Broadcast event to client
     */
    protected function broadcastToClient($clientId, string $type, array $data): void
    {
        if (!$clientId) {
            return;
        }

        try {
            broadcast(new DevicePairingEvent($type, $data, $clientId));
            Log::info('Broadcast sent', [
                'type' => $type,
                'client_id' => $clientId,
                'data' => array_keys($data)
            ]);
        } catch (\Exception $e) {
            Log::error('Broadcast failed: ' . $e->getMessage());
        }
    }

    /**
     * Check if device is online
     */
    public function isDeviceOnline(IotPartner $iotPartner): bool
    {
        return $iotPartner->isOnline($this->timeoutSeconds);
    }

    /**
     * Get pending request for device
     */
    public function getPendingRequest(IotPartner $iotPartner): ?DevicePairingRequest
    {
        return DevicePairingRequest::where('iot_partner_id', $iotPartner->id)
            ->whereIn('status', ['pending', 'sent'])
            ->first();
    }

    /**
     * Request pair device ke ESP32
     */
    public function requestPair(IotPartner $iotPartner, BedDryer $bedDryer, array $additionalData = []): ?DevicePairingRequest
    {
        // Cek apakah device online
        if (!$this->isDeviceOnline($iotPartner)) {
            Log::warning('Device is offline, cannot pair', [
                'iot_partner_id' => $iotPartner->id
            ]);
            return null;
        }

        // Cek apakah sudah ada request pending
        $existingPending = $this->getPendingRequest($iotPartner);
        if ($existingPending) {
            Log::warning('Pending request exists', ['request_id' => $existingPending->request_id]);
            return null;
        }

        // Cek apakah device sudah terpasang di paired_devices
        $alreadyPaired = \App\Models\PairedDevice::where('iot_partner_id', $iotPartner->id)->exists();
        if ($alreadyPaired) {
            Log::warning('Device is already paired', ['iot_partner_id' => $iotPartner->id]);
            return null;
        }

        // Generate unique request ID
        $requestId = $this->generateRequestId();

        // ALWAYS CREATE NEW RECORD - STATUS PENDING (HANYA JADI PAIRED SETELAH ESP32 MENGONFIRMASI)
        $devicePairing = DevicePairing::create([
            'iot_partner_id' => $iotPartner->id,
            'bed_dryer_id' => $bedDryer->id,
            'pairing_status' => 'pending',
            'is_success' => null
        ]);

        // Build payload dengan device_pairing_id
        $payload = $this->buildPairPayload($iotPartner, $bedDryer, $devicePairing, $additionalData);

        // Create request record
        $request = DevicePairingRequest::create([
            'request_id' => $requestId,
            'iot_partner_id' => $iotPartner->id,
            'bed_dryer_id' => $bedDryer->id,
            'device_pairing_id' => $devicePairing->id,
            'status' => 'pending',
            'payload' => $payload
        ]);

        // Broadcast request created
        if ($iotPartner->client_id) {
            $this->broadcastToClient($iotPartner->client_id, 'request_created', [
                'device_id' => $iotPartner->id,
                'device_name' => $iotPartner->iotDevice->device_name ?? 'Unknown',
                'request_id' => $requestId,
                'action' => 'pair',
                'status' => 'pending'
            ]);
        }

        // Send MQTT message
        $this->sendPairingCommand($iotPartner, $payload, $request);

        return $request;
    }

    /**
     * Request unpair device ke ESP32
     */
    public function requestUnpair(IotPartner $iotPartner, ?DevicePairing $devicePairing = null): ?DevicePairingRequest
    {
        // Cek apakah device online
        if (!$this->isDeviceOnline($iotPartner)) {
            Log::warning('Device is offline, cannot unpair', [
                'iot_partner_id' => $iotPartner->id
            ]);
            return null;
        }

        // Cek apakah sudah ada request pending
        $existingPending = $this->getPendingRequest($iotPartner);
        if ($existingPending) {
            Log::warning('Pending request exists', ['request_id' => $existingPending->request_id]);
            return null;
        }

        // Cek active paired device record
        $pairedDevice = \App\Models\PairedDevice::where('iot_partner_id', $iotPartner->id)->first();

        if (!$pairedDevice) {
            Log::warning('No active pairing found in paired_devices for unpair', [
                'iot_partner_id' => $iotPartner->id
            ]);
            return null;
        }

        // Generate unique request ID
        $requestId = $this->generateRequestId();

        // ALWAYS CREATE NEW DevicePairing RECORD for unpairing (sebagai histori baru)
        $unpairPairing = DevicePairing::create([
            'iot_partner_id' => $iotPartner->id,
            'bed_dryer_id' => $pairedDevice->bed_dryer_id,
            'pairing_status' => DevicePairing::STATUS_UNPAIRED,
            'is_success' => null
        ]);

        // Build payload
        $payload = $this->buildUnpairPayload($iotPartner, $unpairPairing);

        // Create request record untuk pairing histori yang baru
        $request = DevicePairingRequest::create([
            'request_id' => $requestId,
            'iot_partner_id' => $iotPartner->id,
            'bed_dryer_id' => $pairedDevice->bed_dryer_id,
            'device_pairing_id' => $unpairPairing->id,
            'status' => 'pending',
            'payload' => $payload
        ]);

        // Broadcast request created
        if ($iotPartner->client_id) {
            $this->broadcastToClient($iotPartner->client_id, 'request_created', [
                'device_id' => $iotPartner->id,
                'device_name' => $iotPartner->iotDevice->device_name ?? 'Unknown',
                'request_id' => $requestId,
                'action' => 'unpair',
                'status' => 'pending'
            ]);
        }

        // Send MQTT message
        $this->sendPairingCommand($iotPartner, $payload, $request);

        return $request;
    }

    /**
     * Build payload untuk pair
     */
    protected function buildPairPayload(IotPartner $iotPartner, BedDryer $bedDryer, DevicePairing $devicePairing, array $additionalData = []): array
    {
        $warehouse = $bedDryer->warehouse;

        return array_merge([
            'request_id' => null,
            'action' => 'pair',
            'timestamp' => Carbon::now()->toIso8601String(),
            'device_info' => [
                'iot_device_id' => $iotPartner->iot_device_id,
                'iot_partner_id' => $iotPartner->id,
                'iot_type' => $iotPartner->iotDevice->iotType->name ?? 'unknown',
                'expected_device_name' => $iotPartner->iotDevice->device_name ?? ''
            ],
            'pairing_info' => [
                'device_pairing_id' => $devicePairing->id,
                'bed_dryer_id' => $bedDryer->id,
                'warehouse_id' => $warehouse->id,
                'warehouse_name' => $warehouse->name
            ]
        ], $additionalData);
    }

    /**
     * Build payload untuk unpair
     */
    protected function buildUnpairPayload(IotPartner $iotPartner, DevicePairing $devicePairing): array
    {
        $bedDryer = $devicePairing->bedDryer;
        $warehouse = $bedDryer->warehouse;

        return [
            'request_id' => null,
            'action' => 'unpair',
            'timestamp' => Carbon::now()->toIso8601String(),
            'device_info' => [
                'iot_device_id' => $iotPartner->iot_device_id,
                'iot_partner_id' => $iotPartner->id,
                'iot_type' => $iotPartner->iotDevice->iotType->name ?? 'unknown'
            ],
            'pairing_info' => [
                'bed_dryer_id' => $bedDryer->id,
                'warehouse_id' => $warehouse->id,
                'warehouse_name' => $warehouse->name,
                'pairing_id' => $devicePairing->id
            ]
        ];
    }

    /**
     * Send pairing command via MQTT
     */
    protected function sendPairingCommand(IotPartner $iotPartner, array $payload, DevicePairingRequest $request): void
    {
        // Add request_id to payload
        $payload['request_id'] = $request->request_id;

        // Build topic
        $iotTypeName = strtolower($iotPartner->iotDevice->iotType->name ?? 'unknown');
        $topic = "proyek-dua/iot/pairing/{$iotTypeName}/{$iotPartner->iot_device_id}/{$iotPartner->id}";

        // Update request with latest payload
        $request->update([
            'payload' => $payload,
            'status' => 'pending'
        ]);

        // Broadcast request status update
        if ($iotPartner->client_id) {
            $this->broadcastToClient($iotPartner->client_id, 'request_status_update', [
                'device_id' => $iotPartner->id,
                'request_id' => $request->request_id,
                'status' => 'pending',
                'action' => $request->action
            ]);
        }

        // Send via MQTT with retry mechanism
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

            // Broadcast request sent
            if ($iotPartner->client_id) {
                $this->broadcastToClient($iotPartner->client_id, 'request_status_update', [
                    'device_id' => $iotPartner->id,
                    'request_id' => $request->request_id,
                    'status' => 'sent',
                    'action' => $request->action
                ]);
            }

            Log::info('Pairing command sent to device', [
                'topic' => $topic,
                'request_id' => $request->request_id,
                'action' => $payload['action']
            ]);
        } else {
            $errorMessage = 'Failed to send MQTT message after ' . $maxRetries . ' attempts';
            $request->markAsFailed($errorMessage);

            // Update device_pairing to success = false and status = failed
            $devicePairing = $request->devicePairing;
            if ($devicePairing) {
                $devicePairing->update(['pairing_status' => 'failed', 'is_success' => false]);
            }

            // Broadcast failure
            if ($iotPartner->client_id) {
                $this->broadcastToClient($iotPartner->client_id, 'pair_failed', [
                    'device_id' => $iotPartner->id,
                    'device_name' => $iotPartner->iotDevice->device_name ?? 'Unknown',
                    'action' => $request->action,
                    'error' => $errorMessage
                ]);
            }

            Log::error('Failed to send pairing command after retries', [
                'request_id' => $request->request_id,
                'topic' => $topic
            ]);
        }
    }

    /**
     * Process response from ESP32
     */
    public function processResponse(string $topic, string $message): void
    {
        try {
            Log::info('Processing pairing response', [
                'topic' => $topic,
                'message' => $message
            ]);

            $data = json_decode($message, true);

            if (!$data || !isset($data['request_id'])) {
                Log::warning('Invalid pairing response', ['message' => $message]);
                return;
            }

            $requestId = $data['request_id'];
            $status = $data['status'] ?? 'unknown';
            $responseData = $data['data'] ?? [];

            Log::info('Processing response', [
                'request_id' => $requestId,
                'status' => $status,
                'response_data' => $responseData
            ]);

            // Find the request
            $request = DevicePairingRequest::where('request_id', $requestId)->first();

            if (!$request) {
                Log::warning('Pairing request not found', ['request_id' => $requestId]);
                return;
            }

            // Process based on response status
            if ($status === 'success' || $status === 'paired' || $status === 'unpaired') {
                $this->handleSuccessResponse($request, $responseData);
            } else if ($status === 'failed' || $status === 'error') {
                $this->handleFailureResponse($request, $responseData);
            } else {
                Log::warning('Unknown response status', [
                    'request_id' => $requestId,
                    'status' => $status
                ]);
            }
        } catch (\Exception $e) {
            Log::error('Error processing pairing response', [
                'error' => $e->getMessage(),
                'topic' => $topic,
                'message' => $message,
                'trace' => $e->getTraceAsString()
            ]);
        }
    }

    /**
     * Handle success response from ESP32
     */
    protected function handleSuccessResponse(DevicePairingRequest $request, array $responseData): void
    {
        $request->markAsConfirmed($responseData);

        $iotPartner = $request->iotPartner;
        $clientId = $iotPartner->client_id ?? null;

        // Broadcast confirmation received
        if ($clientId) {
            $this->broadcastToClient($clientId, 'request_status_update', [
                'device_id' => $iotPartner->id,
                'request_id' => $request->request_id,
                'status' => 'confirmed',
                'action' => $request->action
            ]);
        }

        if ($request->action === 'pair') {
            $pairing = $this->completePairing($request);

            // Broadcast pairing success
            if ($clientId) {
                $this->broadcastToClient($clientId, 'pair_completed', [
                    'device_id' => $iotPartner->id,
                    'device_name' => $iotPartner->iotDevice->device_name ?? 'Unknown',
                    'pairing_id' => $pairing?->id,
                    'bed_dryer_id' => $request->bed_dryer_id,
                    'warehouse_name' => $responseData['warehouse_name'] ?? ($pairing?->bedDryer?->warehouse?->name ?? null),
                    'message' => 'Device berhasil dipair'
                ]);
            }
        } else if ($request->action === 'unpair') {
            $this->completeUnpairing($request);

            // Broadcast unpairing success
            if ($clientId) {
                $this->broadcastToClient($clientId, 'unpair_completed', [
                    'device_id' => $iotPartner->id,
                    'device_name' => $iotPartner->iotDevice->device_name ?? 'Unknown',
                    'message' => 'Device berhasil diunpair'
                ]);
            }
        }

        Log::info('Pairing request confirmed by device', [
            'request_id' => $request->request_id,
            'action' => $request->action,
            'response_data' => $responseData
        ]);
    }

    /**
     * Handle failure response from ESP32
     */
    protected function handleFailureResponse(DevicePairingRequest $request, array $responseData): void
    {
        $errorMessage = $responseData['message'] ?? 'Device rejected the request';
        $request->markAsFailed($errorMessage);

        // Update device_pairing to success = false
        $devicePairing = $request->devicePairing;
        if ($devicePairing) {
            $devicePairing->update(['pairing_status' => 'failed', 'is_success' => false]);
        }

        $iotPartner = $request->iotPartner;
        $clientId = $iotPartner->client_id ?? null;

        // Broadcast failure
        if ($clientId) {
            $this->broadcastToClient($clientId, 'pair_failed', [
                'device_id' => $iotPartner->id,
                'device_name' => $iotPartner->iotDevice->device_name ?? 'Unknown',
                'action' => $request->action,
                'error' => $errorMessage
            ]);
        }

        Log::warning('Pairing request rejected by device', [
            'request_id' => $request->request_id,
            'error' => $errorMessage
        ]);
    }

    /**
     * Complete pairing after device confirmation
     */
    protected function completePairing(DevicePairingRequest $request): ?DevicePairing
    {
        try {
            $devicePairing = $request->devicePairing;

            if (!$devicePairing) {
                Log::warning('Device pairing not found for completion', [
                    'request_id' => $request->request_id
                ]);
                return null;
            }

            // Update pairing_status and is_success to true
            $devicePairing->update([
                'pairing_status' => DevicePairing::STATUS_PAIRED,
                'is_success' => true
            ]);

            // Add/update record in paired_devices
            \App\Models\PairedDevice::updateOrCreate(
                ['iot_partner_id' => $request->iot_partner_id],
                ['bed_dryer_id' => $request->bed_dryer_id]
            );

            // Update IoT device status
            $iotPartner = $request->iotPartner;
            if ($iotPartner && $iotPartner->iotDevice) {
                $iotPartner->iotDevice->update(['status' => 'taken']);
            }

            Log::info('Device pairing completed', [
                'device_pairing_id' => $devicePairing->id,
                'iot_partner_id' => $request->iot_partner_id,
                'bed_dryer_id' => $devicePairing->bed_dryer_id
            ]);

            return $devicePairing;
        } catch (\Exception $e) {
            Log::error('Failed to complete pairing', [
                'error' => $e->getMessage(),
                'request_id' => $request->request_id
            ]);
            return null;
        }
    }

    /**
     * Complete unpairing after device confirmation
     */
    protected function completeUnpairing(DevicePairingRequest $request): void
    {
        try {
            $devicePairing = $request->devicePairing;

            if (!$devicePairing) {
                Log::warning('Device pairing not found for unpair completion', [
                    'request_id' => $request->request_id
                ]);
                return;
            }

            // Update status to unpaired, and is_success to true
            $devicePairing->update([
                'pairing_status' => DevicePairing::STATUS_UNPAIRED,
                'is_success' => true
            ]);

            // Delete entry from paired_devices table
            \App\Models\PairedDevice::where('iot_partner_id', $request->iot_partner_id)->delete();

            // Update IoT device status back to claimed (available for pairing again)
            $iotPartner = $request->iotPartner;
            if ($iotPartner && $iotPartner->iotDevice) {
                $iotPartner->iotDevice->update(['status' => \App\Models\IotDevice::STATUS_CLAIMED]);
            }

            Log::info('Device unpairing completed successfully', [
                'device_pairing_id' => $devicePairing->id,
                'iot_partner_id' => $request->iot_partner_id,
                'bed_dryer_id' => $devicePairing->bed_dryer_id,
                'request_id' => $request->request_id
            ]);
        } catch (\Exception $e) {
            Log::error('Failed to complete unpairing', [
                'error' => $e->getMessage(),
                'request_id' => $request->request_id,
                'trace' => $e->getTraceAsString()
            ]);
        }
    }

    /**
     * Handle timeout claim request (non-blocking)
     */
    public function handleTimeout(DevicePairingRequest $request): void
    {
        if (!$request->isPending() && !$request->isSent()) {
            return;
        }

        $request->markAsTimeout();

        // Update device_pairing to success = false
        $devicePairing = $request->devicePairing;
        if ($devicePairing) {
            $devicePairing->update(['pairing_status' => 'failed', 'is_success' => false]);
        }

        // Broadcast timeout
        $iotPartner = $request->iotPartner;
        if ($iotPartner && $iotPartner->client_id) {
            $this->broadcastToClient($iotPartner->client_id, 'pair_failed', [
                'device_id' => $iotPartner->id,
                'device_name' => $iotPartner->iotDevice->device_name ?? 'Unknown',
                'action' => $request->action,
                'error' => 'Request timeout - Device tidak merespon'
            ]);
        }

        Log::warning('Pairing request timeout', [
            'request_id' => $request->request_id,
            'action' => $request->action
        ]);
    }

    /**
     * Retry failed request
     */
    public function retryRequest(DevicePairingRequest $request): bool
    {
        if (!$request->isFailed() && !$request->isTimeout()) {
            return false;
        }

        $maxRetries = 3;
        if ($request->retry_count >= $maxRetries) {
            Log::warning('Max retries reached for request', [
                'request_id' => $request->request_id
            ]);
            return false;
        }

        $request->incrementRetry();
        $request->update(['status' => 'pending']);

        $iotPartner = $request->iotPartner;

        if (!$this->isDeviceOnline($iotPartner)) {
            $request->markAsFailed('Device is offline');
            return false;
        }

        $this->sendPairingCommand($iotPartner, $request->payload, $request);

        return true;
    }

    /**
     * Generate unique request ID
     */
    protected function generateRequestId(): string
    {
        return 'INST_' . Str::upper(Str::random(16)) . '_' . Carbon::now()->timestamp;
    }
}
