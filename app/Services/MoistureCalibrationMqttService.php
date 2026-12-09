<?php

namespace App\Services;

use App\Models\IotPartner;
use App\Models\MoistureCalibrationRequest;
use App\Models\MoistureSensorCalibration;
use App\Events\MoistureCalibrationEvent;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class MoistureCalibrationMqttService
{
    protected $mqttService;
    protected $timeoutSeconds = 5;

    public function __construct(MqttService $mqttService)
    {
        $this->mqttService = $mqttService;
    }

    protected function broadcastNow($clientId, $type, $data)
    {
        try {
            broadcast(new MoistureCalibrationEvent($type, $data, $clientId));
            Log::info('Calibration broadcast sent', ['type' => $type, 'client_id' => $clientId]);
        } catch (\Exception $e) {
            Log::error('Calibration broadcast failed: ' . $e->getMessage());
        }
    }

    public function isDeviceOnline(IotPartner $iotPartner): bool
    {
        return $iotPartner->isOnline($this->timeoutSeconds);
    }

    public function getPendingRequest(IotPartner $iotPartner): ?MoistureCalibrationRequest
    {
        return MoistureCalibrationRequest::where('iot_partner_id', $iotPartner->id)
            ->whereIn('status', ['pending', 'sent'])
            ->first();
    }

    public function isDryerActive(IotPartner $iotPartner): bool
    {
        return $iotPartner->isDryerActive();
    }

    public function requestCalibration(
        IotPartner $iotPartner,
        float $calibrationOffset,
        ?int $userId = null
    ): ?MoistureCalibrationRequest {
        
        if (!$this->isDeviceOnline($iotPartner)) {
            Log::warning('Device is offline, cannot calibrate', [
                'iot_partner_id' => $iotPartner->id
            ]);
            return null;
        }

        $existingPending = $this->getPendingRequest($iotPartner);
        if ($existingPending) {
            Log::warning('Pending calibration request exists', [
                'request_id' => $existingPending->request_id
            ]);
            return null;
        }

        if ($this->isDryerActive($iotPartner)) {
            Log::warning('Device is currently drying, cannot calibrate', [
                'iot_partner_id' => $iotPartner->id
            ]);
            return null;
        }

        // Tentukan user_id
        $effectiveUserId = $userId ?: Auth::id();
        if (!$effectiveUserId && $iotPartner->client) {
            $effectiveUserId = $iotPartner->client->user_id;
        }

        if (!$effectiveUserId) {
            Log::error('No user_id found for moisture calibration creation', [
                'iot_partner_id' => $iotPartner->id
            ]);
            return null;
        }

        $requestId = $this->generateRequestId();

        // 1. Buat record MoistureSensorCalibration terlebih dahulu (status is_success = null)
        $calibration = MoistureSensorCalibration::create([
            'user_id' => $effectiveUserId,
            'iot_partner_id' => $iotPartner->id,
            'calibration_mode' => MoistureSensorCalibration::MODE_OFFSET,
            'calibration_phase' => MoistureSensorCalibration::PHASE_MANUAL,
            'calibration_offset' => $calibrationOffset,
            'is_success' => null
        ]);

        $payload = $this->buildCalibrationPayload($iotPartner, $calibrationOffset, $requestId);

        // 2. Buat record MoistureCalibrationRequest yang mereferensikan calibration_id
        $request = MoistureCalibrationRequest::create([
            'request_id' => $requestId,
            'iot_partner_id' => $iotPartner->id,
            'moisture_sensor_calibration_id' => $calibration->id,
            'status' => 'pending',
            'payload' => $payload
        ]);

        Log::info('Calibration request and calibration record created', [
            'request_id' => $requestId,
            'calibration_id' => $calibration->id,
            'user_id' => $effectiveUserId,
            'iot_partner_id' => $iotPartner->id,
            'calibration_offset' => $calibrationOffset
        ]);

        // Broadcast request created
        if ($iotPartner->client_id) {
            $this->broadcastNow($iotPartner->client_id, 'calibration_request_created', [
                'device_id' => $iotPartner->id,
                'device_name' => $iotPartner->iotDevice->device_name ?? 'Unknown',
                'request_id' => $requestId,
                'calibration_offset' => $calibrationOffset,
                'status' => 'pending'
            ]);
        }

        $this->sendCalibrationCommand($iotPartner, $payload, $request);

        return $request;
    }

    /**
     * Persist and send a two-point ADC linear calibration (slope_m, intercept_c) via MQTT.
     * Records the calibration even if the device is currently offline so history & defaults remain consistent.
     */
    public function requestTwoPointCalibration(
        IotPartner $iotPartner,
        ?int $dryerId,
        string $phase,
        float $wetAdc,
        float $wetMoistureAr,
        float $dryAdc,
        float $dryMoistureAr,
        float $slopeM,
        float $interceptC,
        bool $usedDefaultDryPoint,
        ?int $userId = null,
        bool $allowWhileDrying = false
    ): ?MoistureCalibrationRequest {
        if (! $allowWhileDrying && $this->isDryerActive($iotPartner)) {
            Log::warning('Device is currently drying, cannot run two-point calibration', [
                'iot_partner_id' => $iotPartner->id,
                'phase' => $phase,
            ]);

            return null;
        }

        $effectiveUserId = $userId ?: Auth::id();
        if (! $effectiveUserId && $iotPartner->client) {
            $effectiveUserId = $iotPartner->client->user_id;
        }

        if (! $effectiveUserId) {
            Log::error('No user_id found for two-point calibration creation', [
                'iot_partner_id' => $iotPartner->id,
            ]);

            return null;
        }

        $requestId = $this->generateRequestId();

        $calibration = MoistureSensorCalibration::create([
            'user_id' => $effectiveUserId,
            'iot_partner_id' => $iotPartner->id,
            'dryer_id' => $dryerId,
            'calibration_mode' => MoistureSensorCalibration::MODE_TWO_POINT,
            'calibration_phase' => $phase,
            'wet_adc' => $wetAdc,
            'wet_moisture_ar' => $wetMoistureAr,
            'dry_adc' => $dryAdc,
            'dry_moisture_ar' => $dryMoistureAr,
            'slope_m' => $slopeM,
            'intercept_c' => $interceptC,
            'used_default_dry_point' => $usedDefaultDryPoint,
            'calibration_offset' => null,
            'is_success' => null,
        ]);

        $payload = $this->buildTwoPointCalibrationPayload(
            iotPartner: $iotPartner,
            requestId: $requestId,
            phase: $phase,
            slopeM: $slopeM,
            interceptC: $interceptC
        );

        $request = MoistureCalibrationRequest::create([
            'request_id' => $requestId,
            'iot_partner_id' => $iotPartner->id,
            'moisture_sensor_calibration_id' => $calibration->id,
            'status' => 'pending',
            'payload' => $payload,
        ]);

        if (! $this->isDeviceOnline($iotPartner)) {
            Log::warning('Device offline during two-point calibration; record saved, MQTT skipped', [
                'iot_partner_id' => $iotPartner->id,
                'request_id' => $requestId,
                'phase' => $phase,
            ]);
            $request->markAsFailed('Device is offline');
            $calibration->update(['is_success' => false]);

            return $request;
        }

        $this->sendCalibrationCommand($iotPartner, $payload, $request);

        return $request;
    }

    protected function buildTwoPointCalibrationPayload(
        IotPartner $iotPartner,
        string $requestId,
        string $phase,
        float $slopeM,
        float $interceptC
    ): array {
        return [
            'request_id' => $requestId,
            'action' => 'calibrate_two_point',
            'timestamp' => Carbon::now()->toIso8601String(),
            'device_info' => [
                'iot_device_id' => $iotPartner->iot_device_id,
                'iot_partner_id' => $iotPartner->id,
                'expected_device_name' => $iotPartner->iotDevice->device_name ?? '',
            ],
            'calibration_info' => [
                'sensor_type' => 'moisture',
                'mode' => MoistureSensorCalibration::MODE_TWO_POINT,
                'phase' => $phase,
                'slope_m' => $slopeM,
                'intercept_c' => $interceptC,
                'unit' => 'percent',
            ],
        ];
    }

    protected function buildCalibrationPayload(
        IotPartner $iotPartner,
        float $calibrationOffset,
        string $requestId
    ): array {
        return [
            'request_id' => $requestId,
            'action' => 'calibrate_moisture',
            'timestamp' => Carbon::now()->toIso8601String(),
            'device_info' => [
                'iot_device_id' => $iotPartner->iot_device_id,
                'iot_partner_id' => $iotPartner->id,
                'expected_device_name' => $iotPartner->iotDevice->device_name ?? ''
            ],
            'calibration_info' => [
                'sensor_type' => 'moisture',
                'calibration_offset' => $calibrationOffset,
                'unit' => 'percent'
            ]
        ];
    }

    protected function sendCalibrationCommand(
        IotPartner $iotPartner,
        array $payload,
        MoistureCalibrationRequest $request
    ): void {
        
        $iotTypeName = strtolower($iotPartner->iotDevice->iotType->name ?? 'unknown');
        $topic = "proyek-dua/iot/calibration/{$iotTypeName}/{$iotPartner->iot_device_id}/{$iotPartner->id}";

        $request->update([
            'payload' => $payload,
            'status' => 'pending'
        ]);

        // Broadcast status sent
        if ($iotPartner->client_id) {
            $this->broadcastNow($iotPartner->client_id, 'calibration_status_update', [
                'device_id' => $iotPartner->id,
                'request_id' => $request->request_id,
                'status' => 'pending',
                'calibration_offset' => $request->calibration_offset
            ]);
        }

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
            
            // Broadcast sent
            if ($iotPartner->client_id) {
                $this->broadcastNow($iotPartner->client_id, 'calibration_status_update', [
                    'device_id' => $iotPartner->id,
                    'request_id' => $request->request_id,
                    'status' => 'sent',
                    'calibration_offset' => $request->calibration_offset
                ]);
            }
            
            Log::info('Calibration command sent to device', [
                'topic' => $topic,
                'request_id' => $request->request_id,
                'request_db_id' => $request->id
            ]);
            
            $this->scheduleTimeoutCheck($request);
        } else {
            Log::error('Failed to send calibration command after retries', [
                'request_id' => $request->request_id,
                'topic' => $topic
            ]);
            $request->markAsFailed('Failed to send MQTT message after ' . $maxRetries . ' attempts');
            $request->moistureSensorCalibration?->update(['is_success' => false]);
            
            // Broadcast failed
            if ($iotPartner->client_id) {
                $this->broadcastNow($iotPartner->client_id, 'calibration_failed', [
                    'device_id' => $iotPartner->id,
                    'device_name' => $iotPartner->iotDevice->device_name ?? 'Unknown',
                    'error' => 'Failed to send MQTT message'
                ]);
            }
        }
    }

    public function processCalibrationResponse(string $topic, string $message): void
    {
        try {
            Log::info('Processing calibration response', [
                'topic' => $topic,
                'message' => $message
            ]);
            
            $data = json_decode($message, true);
            
            if (!$data || !isset($data['request_id'])) {
                Log::warning('Invalid calibration response', ['message' => $message]);
                return;
            }
            
            $requestId = $data['request_id'];
            $status = $data['status'] ?? 'unknown';
            $responseData = $data['data'] ?? [];
            
            $request = MoistureCalibrationRequest::where('request_id', $requestId)->first();
            
            if (!$request) {
                // Fallback by iot_partner_id
                if (isset($responseData['iot_partner_id'])) {
                    $iotPartnerId = $responseData['iot_partner_id'];
                    $request = MoistureCalibrationRequest::where('iot_partner_id', $iotPartnerId)
                        ->whereIn('status', ['pending', 'sent'])
                        ->latest()
                        ->first();
                }
            }
            
            if (!$request) {
                Log::error('Calibration request not found for response', ['request_id' => $requestId]);
                return;
            }

            // Cegah pemrosesan ganda jika request sudah tidak pending
            if ($request->isConfirmed()) {
                Log::info('Calibration request already confirmed, skipping duplicate response', [
                    'request_id' => $request->request_id
                ]);
                return;
            }
            
            if ($status === 'success' || $status === 'confirmed') {
                $this->handleSuccessCalibration($request, $responseData);
            } else if ($status === 'failed' || $status === 'error') {
                $this->handleFailedCalibration($request, $responseData);
            } else {
                Log::warning('Unknown calibration response status', [
                    'request_id' => $requestId,
                    'status' => $status
                ]);
            }
        } catch (\Exception $e) {
            Log::error('Error processing calibration response', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'topic' => $topic,
                'message' => $message
            ]);
        }
    }

    protected function handleSuccessCalibration(
        MoistureCalibrationRequest $request,
        array $responseData
    ): void {
        try {
            Log::info('Handling success calibration', [
                'request_id' => $request->request_id,
                'request_db_id' => $request->id,
                'response_data' => $responseData
            ]);
            
            $request->markAsConfirmed($responseData);
            
            $calibration = $request->moistureSensorCalibration;
            if ($calibration) {
                $updateData = ['is_success' => true];
                if (isset($responseData['calibration_offset'])) {
                    $updateData['calibration_offset'] = (float) $responseData['calibration_offset'];
                }
                if (isset($responseData['slope_m'])) {
                    $updateData['slope_m'] = (float) $responseData['slope_m'];
                }
                if (isset($responseData['intercept_c'])) {
                    $updateData['intercept_c'] = (float) $responseData['intercept_c'];
                }
                $calibration->update($updateData);
            }
            
            $iotPartner = $request->iotPartner;
            
            // Broadcast success
            if ($iotPartner && $iotPartner->client_id) {
                $this->broadcastNow($iotPartner->client_id, 'calibration_completed', [
                    'device_id' => $iotPartner->id,
                    'device_name' => $iotPartner->iotDevice->device_name ?? 'Unknown',
                    'calibration_offset' => $request->calibration_offset,
                    'calibration_id' => $calibration?->id,
                    'message' => 'Kalibrasi moisture berhasil'
                ]);
            }
            
            Log::info('Moisture calibration completed successfully', [
                'calibration_id' => $calibration?->id,
                'iot_partner_id' => $request->iot_partner_id,
                'request_id' => $request->request_id
            ]);
            
        } catch (\Exception $e) {
            Log::error('Failed to handle success calibration', [
                'error' => $e->getMessage(),
                'request_id' => $request->request_id
            ]);
        }
    }

    protected function handleFailedCalibration(
        MoistureCalibrationRequest $request,
        array $responseData
    ): void {
        $errorMessage = $responseData['message'] ?? 'Device rejected the calibration request';
        $request->markAsFailed($errorMessage);

        if ($request->moistureSensorCalibration) {
            $request->moistureSensorCalibration->update(['is_success' => false]);
        }
        
        $iotPartner = $request->iotPartner;
        
        if ($iotPartner && $iotPartner->client_id) {
            $this->broadcastNow($iotPartner->client_id, 'calibration_failed', [
                'device_id' => $iotPartner->id,
                'device_name' => $iotPartner->iotDevice->device_name ?? 'Unknown',
                'error' => $errorMessage
            ]);
        }
        
        Log::warning('Calibration request rejected by device', [
            'request_id' => $request->request_id,
            'error' => $errorMessage
        ]);
    }

    protected function scheduleTimeoutCheck(MoistureCalibrationRequest $request): void
    {
        dispatch(function() use ($request) {
            sleep($this->timeoutSeconds);
            
            $freshRequest = MoistureCalibrationRequest::find($request->id);
            
            if ($freshRequest && ($freshRequest->isPending())) {
                $freshRequest->markAsTimeout();
                if ($freshRequest->moistureSensorCalibration) {
                    $freshRequest->moistureSensorCalibration->update(['is_success' => false]);
                }
                
                $iotPartner = $freshRequest->iotPartner;
                if ($iotPartner && $iotPartner->client_id) {
                    $this->broadcastNow($iotPartner->client_id, 'calibration_failed', [
                        'device_id' => $iotPartner->id,
                        'device_name' => $iotPartner->iotDevice->device_name ?? 'Unknown',
                        'error' => 'Request timeout'
                    ]);
                }
                
                Log::warning('Calibration request timeout', [
                    'request_id' => $freshRequest->request_id
                ]);
            }
        })->afterResponse();
    }

    protected function generateRequestId(): string
    {
        return 'CALIB_' . Str::upper(Str::random(16)) . '_' . Carbon::now()->timestamp;
    }

    public function retryCalibration(MoistureCalibrationRequest $request): bool
    {
        if (!$request->isFailed() && !$request->isTimeout()) {
            return false;
        }
        
        $maxRetries = 3;
        if ($request->retry_count >= $maxRetries) {
            Log::warning('Max retries reached for calibration request', [
                'request_id' => $request->request_id
            ]);
            return false;
        }
        
        $request->incrementRetry();
        $request->update(['status' => 'pending']);

        if ($request->moistureSensorCalibration) {
            $request->moistureSensorCalibration->update(['is_success' => null]);
        }
        
        $iotPartner = $request->iotPartner;
        
        if (!$this->isDeviceOnline($iotPartner)) {
            $request->markAsFailed('Device is offline');
            $request->moistureSensorCalibration?->update(['is_success' => false]);
            return false;
        }
        
        if ($this->isDryerActive($iotPartner)) {
            $request->markAsFailed('Device is currently drying');
            $request->moistureSensorCalibration?->update(['is_success' => false]);
            return false;
        }
        
        $this->sendCalibrationCommand($iotPartner, $request->payload, $request);
        
        return true;
    }
}