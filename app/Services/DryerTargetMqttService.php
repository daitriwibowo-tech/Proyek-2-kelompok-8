<?php

namespace App\Services;

use App\Models\Dryer;
use App\Models\IotPartner;
use App\Models\DryerDeviceTarget;
use App\Models\DryerDeviceTargetRequest;
use App\Models\BedDryer;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class DryerTargetMqttService
{
    protected MqttService $mqttService;
    protected int $timeoutSeconds = 10;

    public function __construct(MqttService $mqttService)
    {
        $this->mqttService = $mqttService;
    }

    /**
     * Check if device is online
     */
    public function isDeviceOnline(IotPartner $iotPartner): bool
    {
        return $iotPartner->isOnline($this->timeoutSeconds);
    }

    /**
     * Check if device already has the same target for this bed dryer
     * Compare only by target_moisture value, regardless of dryer session
     */
    public function hasDeviceReceivedSameTarget(BedDryer $bedDryer, IotPartner $iotPartner, float $targetMoisture): bool
    {
        // Get the most recent target sent to this device on this bed dryer
        $latestTarget = DryerDeviceTarget::whereHas('dryer', function($query) use ($bedDryer) {
            $query->where('bed_dryer_id', $bedDryer->id);
        })
        ->where('iot_partner_id', $iotPartner->id)
        ->whereNotNull('confirmed_at') // Only count confirmed targets
        ->latest('confirmed_at')
        ->first();

        if (!$latestTarget) {
            Log::info('📝 No previous target found for device', [
                'iot_partner_id' => $iotPartner->id,
                'bed_dryer_id' => $bedDryer->id
            ]);
            return false;
        }

        $dryer = $latestTarget->dryer;
        $previousTarget = (float) $dryer->target_moisture;
        $needsSend = (abs($previousTarget - $targetMoisture) > 0.01);

        Log::info('🎯 Checking if device needs target update', [
            'iot_partner_id' => $iotPartner->id,
            'bed_dryer_id' => $bedDryer->id,
            'previous_target' => $previousTarget,
            'new_target' => $targetMoisture,
            'needs_send' => $needsSend,
            'previous_dryer_id' => $latestTarget->dryer_id,
            'previous_confirmed_at' => $latestTarget->confirmed_at
        ]);

        return !$needsSend;
    }

    /**
     * Get devices that need target update (new target value or new device)
     * Returns array of devices that need to receive the target
     */
    public function getDevicesNeedingTarget(Dryer $dryer): array
    {
        $bedDryer = BedDryer::with(['activeDevicePairings.iotPartner.iotDevice.iotType'])
            ->find($dryer->bed_dryer_id);

        if (!$bedDryer) {
            return [];
        }

        $targetMoisture = (float) $dryer->target_moisture;
        
        // Get ALL active Spr devices on this bed dryer
        $sprPairings = $bedDryer->activeDevicePairings->filter(function($pairing) {
            $iotType = $pairing->iotPartner?->iotDevice?->iotType ?? null;
            return $iotType && $iotType->id == 1; // Spr type
        });

        $devicesToSend = [];
        $devicesAlreadyHaveTarget = [];

        foreach ($sprPairings as $pairing) {
            $iotPartner = $pairing->iotPartner;
            
            // Check if this device already has the same target
            $hasSameTarget = $this->hasDeviceReceivedSameTarget(
                $bedDryer, 
                $iotPartner, 
                $targetMoisture
            );

            if (!$hasSameTarget) {
                $devicesToSend[] = [
                    'pairing' => $pairing,
                    'iot_partner' => $iotPartner,
                    'reason' => 'target_changed_or_new_device'
                ];
            } else {
                $devicesAlreadyHaveTarget[] = [
                    'pairing' => $pairing,
                    'iot_partner' => $iotPartner,
                    'reason' => 'already_has_same_target'
                ];
            }
        }

        Log::info('📊 Devices needing target calculation', [
            'dryer_id' => $dryer->id,
            'bed_dryer_id' => $dryer->bed_dryer_id,
            'target_moisture' => $targetMoisture,
            'total_spr_devices' => $sprPairings->count(),
            'devices_to_send' => count($devicesToSend),
            'devices_already_have' => count($devicesAlreadyHaveTarget),
            'to_send_list' => array_map(function($d) {
                return $d['iot_partner']->iotDevice->device_name ?? 'Unknown';
            }, $devicesToSend),
            'already_have_list' => array_map(function($d) {
                return $d['iot_partner']->iotDevice->device_name ?? 'Unknown';
            }, $devicesAlreadyHaveTarget)
        ]);

        return $devicesToSend;
    }

    /**
     * Send target only to devices that need it (new target value or new device)
     * Returns array with send results and devices that were skipped
     */
    public function sendTargetToNeededDevices(Dryer $dryer): array
    {
        $results = [];
        $skippedDevices = [];
        
        // Get devices that actually need the target
        $devicesNeedingTarget = $this->getDevicesNeedingTarget($dryer);
        
        $bedDryer = BedDryer::find($dryer->bed_dryer_id);
        
        // Snapshot ALL active paired devices on this bed dryer to DryerDeviceTarget for session tracking
        if ($bedDryer) {
            foreach ($bedDryer->activeDevicePairings as $pairing) {
                if ($pairing->iot_partner_id) {
                    DryerDeviceTarget::firstOrCreate(
                        [
                            'dryer_id' => $dryer->id,
                            'iot_partner_id' => $pairing->iot_partner_id
                        ],
                        [
                            'sent_at' => now(),
                            'confirmed_at' => now()
                        ]
                    );
                }
            }
        }

        // Get ALL active Spr devices for logging purposes
        $allSprDevices = $bedDryer ? $bedDryer->activeDevicePairings->filter(function($pairing) {
            $iotType = $pairing->iotPartner?->iotDevice?->iotType ?? null;
            return $iotType && $iotType->id == 1;
        }) : collect();

        // Track which devices already have the target (skipped)
        foreach ($allSprDevices as $pairing) {
            $iotPartner = $pairing->iotPartner;
            $needsTarget = false;
            
            foreach ($devicesNeedingTarget as $needing) {
                if ($needing['iot_partner']->id === $iotPartner->id) {
                    $needsTarget = true;
                    break;
                }
            }
            
            if (!$needsTarget) {
                // Check if this device already has the same target
                $hasSameTarget = $this->hasDeviceReceivedSameTarget(
                    $bedDryer,
                    $iotPartner,
                    (float) $dryer->target_moisture
                );
                
                $skippedDevices[] = [
                    'iot_partner_id' => $iotPartner->id,
                    'iot_device_id' => $iotPartner->iot_device_id,
                    'device_name' => $iotPartner->iotDevice->device_name ?? 'Unknown',
                    'reason' => $hasSameTarget ? 'already_has_same_target' : 'no_spr_type'
                ];
            }
        }

        // Create confirmation records for all skipped devices immediately
        foreach ($skippedDevices as $skipped) {
            DryerDeviceTarget::firstOrCreate(
                [
                    'dryer_id' => $dryer->id,
                    'iot_partner_id' => $skipped['iot_partner_id']
                ],
                [
                    'sent_at' => now(),
                    'confirmed_at' => now() // Mark as confirmed immediately since it already has the target
                ]
            );
        }

        Log::info('🎯 Sending target only to needed devices', [
            'dryer_id' => $dryer->id,
            'target_moisture' => $dryer->target_moisture,
            'total_spr_devices' => $allSprDevices->count(),
            'devices_to_send' => count($devicesNeedingTarget),
            'devices_skipped' => count($skippedDevices)
        ]);

        // 🔥 FIX: Jika tidak ada device yang perlu dikirim (semua skipped), langsung return
        if (empty($devicesNeedingTarget)) {
            Log::info('✅ No devices need target update - all devices already have this target', [
                'dryer_id' => $dryer->id,
                'target_moisture' => $dryer->target_moisture
            ]);
            
            return [
                'sent' => [],
                'skipped' => $skippedDevices,
                'total_devices' => $allSprDevices->count(),
                'sent_count' => 0,
                'skipped_count' => count($skippedDevices),
                'all_skipped' => true // Tambahkan flag untuk mengetahui semua device di-skip
            ];
        }

        // Send to devices that need it
        $index = 0;
        foreach ($devicesNeedingTarget as $deviceData) {
            $index++;
            $pairing = $deviceData['pairing'];
            $iotPartner = $deviceData['iot_partner'];
            $iotDevice = $iotPartner->iotDevice;
            
            Log::info("🔄 [" . $index . "/" . count($devicesNeedingTarget) . "] Sending target to device", [
                'iot_partner_id' => $iotPartner->id,
                'iot_device_id' => $iotPartner->iot_device_id,
                'device_name' => $iotDevice->device_name ?? 'Unknown',
                'reason' => $deviceData['reason']
            ]);
            
            // Get or create DryerDeviceTarget record safely with retry
            $dryerDeviceTarget = $this->getOrCreateDryerDeviceTarget($dryer, $iotPartner);
            
            // Generate unique request ID
            $requestId = $this->generateRequestId();
            
            // Build payload
            $payload = $this->buildTargetPayload($dryer, $iotPartner, $dryerDeviceTarget, [
                'force_resend' => true
            ]);
            
            // Create request record
            $request = DryerDeviceTargetRequest::create([
                'request_id' => $requestId,
                'dryer_id' => $dryer->id,
                'iot_partner_id' => $iotPartner->id,
                'dryer_device_target_id' => $dryerDeviceTarget->id,
                'status' => DryerDeviceTargetRequest::STATUS_PENDING,
                'payload' => $payload
            ]);
            
            // Send MQTT message
            $sendResult = $this->sendTargetCommand($iotPartner, $payload, $request);
            
            if ($sendResult) {
                $results[$iotPartner->id] = [
                    'request' => $request,
                    'device_name' => $iotDevice->device_name ?? 'Unknown',
                    'iot_device_id' => $iotPartner->iot_device_id
                ];
            } else {
                $results[$iotPartner->id] = null;
            }
            
            // Small delay between devices
            if ($index < count($devicesNeedingTarget)) {
                usleep(500000);
            }
        }
        
        return [
            'sent' => $results,
            'skipped' => $skippedDevices,
            'total_devices' => $allSprDevices->count(),
            'sent_count' => count(array_filter($results)),
            'skipped_count' => count($skippedDevices),
            'all_skipped' => false
        ];
    }

    /**
     * Send target to all Spr devices (original method - kept for backward compatibility)
     */
    public function sendTargetToAllSprDevices(Dryer $dryer): array
    {
        $results = [];
        
        $bedDryer = BedDryer::with(['activeDevicePairings.iotPartner.iotDevice.iotType'])
            ->find($dryer->bed_dryer_id);

        if (!$bedDryer) {
            Log::error('❌ Bed dryer not found', ['bed_dryer_id' => $dryer->bed_dryer_id]);
            return $results;
        }

        $sprPairings = $bedDryer->activeDevicePairings->filter(function($pairing) {
            $iotType = $pairing->iotPartner?->iotDevice?->iotType ?? null;
            return $iotType && $iotType->id == 1;
        });

        $index = 0;
        foreach ($sprPairings as $pairing) {
            $index++;
            $iotPartner = $pairing->iotPartner;
            $iotDevice = $iotPartner->iotDevice;
            
            $dryerDeviceTarget = DryerDeviceTarget::firstOrCreate(
                [
                    'dryer_id' => $dryer->id,
                    'iot_partner_id' => $iotPartner->id
                ],
                [
                    'sent_at' => null,
                    'confirmed_at' => null
                ]
            );
            
            $requestId = $this->generateRequestId();
            $payload = $this->buildTargetPayload($dryer, $iotPartner, $dryerDeviceTarget, ['force_resend' => true]);
            
            $request = DryerDeviceTargetRequest::create([
                'request_id' => $requestId,
                'dryer_id' => $dryer->id,
                'iot_partner_id' => $iotPartner->id,
                'dryer_device_target_id' => $dryerDeviceTarget->id,
                'status' => DryerDeviceTargetRequest::STATUS_PENDING,
                'payload' => $payload
            ]);
            
            $sendResult = $this->sendTargetCommand($iotPartner, $payload, $request);
            
            if ($sendResult) {
                $results[$iotPartner->id] = $request;
            } else {
                $results[$iotPartner->id] = null;
            }
            
            if ($index < $sprPairings->count()) {
                usleep(500000);
            }
        }
        
        return $results;
    }

    /**
     * Build payload for target moisture
     */
    protected function buildTargetPayload(Dryer $dryer, IotPartner $iotPartner, DryerDeviceTarget $dryerDeviceTarget, array $additionalData = []): array
    {
        $expectedDeviceName = $iotPartner->iotDevice->device_name ?? '';
        
        $payload = array_merge([
            'request_id' => null,
            'action' => 'set_target',
            'target_moisture' => (float) $dryer->target_moisture,
            'dryer_id' => (string) $dryer->id,
            'timestamp' => Carbon::now()->toIso8601String(),
            'device_info' => [
                'iot_device_id' => (string) $iotPartner->iot_device_id,
                'iot_partner_id' => (string) $iotPartner->id,
                'iot_type' => $iotPartner->iotDevice->iotType->name ?? 'spr',
                'expected_device_name' => $expectedDeviceName
            ]
        ], $additionalData);

        if ($dryer->grain_length !== null && (float) $dryer->grain_length > 0) {
            $payload['grain_height_cm'] = round((float) $dryer->grain_length, 2);
        }

        return $payload;
    }

    /**
     * Send target command via MQTT
     */
    protected function sendTargetCommand(IotPartner $iotPartner, array $payload, DryerDeviceTargetRequest $request): bool
    {
        $payload['request_id'] = $request->request_id;
        
        $iotTypeName = strtolower($iotPartner->iotDevice->iotType->name ?? 'spr');
        $iotDeviceId = $iotPartner->iot_device_id;
        $iotPartnerId = $iotPartner->id;
        
        $topic = "proyek-dua/iot/target/{$iotTypeName}/{$iotDeviceId}/{$iotPartnerId}";
        
        Log::info('📤 Sending target command via MQTT', [
            'topic' => $topic,
            'request_id' => $request->request_id,
            'iot_device_id' => $iotDeviceId,
            'target_moisture' => $payload['target_moisture'] ?? 'NOT_SET'
        ]);
        
        $request->update([
            'payload' => $payload,
            'status' => DryerDeviceTargetRequest::STATUS_PENDING
        ]);
        
        $maxRetries = 3;
        $success = false;
        $lastError = null;
        
        for ($i = 0; $i < $maxRetries; $i++) {
            try {
                $result = $this->mqttService->publish($topic, $payload, 1);
                
                if ($result) {
                    $success = true;
                    Log::info("✅ MQTT publish successful for device {$iotDeviceId} on attempt " . ($i + 1));
                    break;
                } else {
                    $lastError = "MQTT publish returned false";
                }
            } catch (\Exception $e) {
                $lastError = $e->getMessage();
            }
            
            if ($i < $maxRetries - 1) {
                sleep(1);
            }
        }
        
        if ($success) {
            $request->markAsSent();
            $this->scheduleTimeoutCheck($request);
            return true;
        } else {
            Log::error('❌ Failed to send target command after ' . $maxRetries . ' attempts');
            $request->markAsFailed('Failed to send MQTT message after ' . $maxRetries . ' attempts. Last error: ' . $lastError);
            return false;
        }
    }

    /**
     * Process response from ESP32
     */
    public function processResponse(string $topic, string $message): void
    {
        try {
            $data = json_decode($message, true);
            
            if (!$data || !isset($data['request_id'])) {
                Log::warning('Invalid target response', ['message' => $message]);
                return;
            }
            
            $requestId = $data['request_id'];
            $status = $data['status'] ?? 'unknown';
            $responseData = $data['data'] ?? [];
            
            $request = DryerDeviceTargetRequest::where('request_id', $requestId)->first();
            
            if (!$request) {
                Log::warning('Target request not found', ['request_id' => $requestId]);
                return;
            }
            
            if ($status === 'success' || $status === 'confirmed') {
                $this->handleSuccessResponse($request, $responseData);
            } else if ($status === 'failed' || $status === 'error') {
                $this->handleFailureResponse($request, $responseData);
            }
            
        } catch (\Exception $e) {
            Log::error('Error processing target response', [
                'error' => $e->getMessage(),
                'topic' => $topic
            ]);
        }
    }

    protected function handleSuccessResponse(DryerDeviceTargetRequest $request, array $responseData): void
    {
        $request->markAsConfirmed($responseData);
        
        Log::info('Target confirmed by device', [
            'request_id' => $request->request_id,
            'dryer_id' => $request->dryer_id
        ]);
    }

    protected function handleFailureResponse(DryerDeviceTargetRequest $request, array $responseData): void
    {
        $errorMessage = $responseData['message'] ?? 'Device rejected the target';
        $request->markAsFailed($errorMessage);
        
        Log::warning('Target rejected by device', [
            'request_id' => $request->request_id,
            'error' => $errorMessage
        ]);
    }

    public function getPendingRequest(IotPartner $iotPartner, ?Dryer $dryer = null): ?DryerDeviceTargetRequest
    {
        $query = DryerDeviceTargetRequest::where('iot_partner_id', $iotPartner->id)
            ->whereIn('status', [DryerDeviceTargetRequest::STATUS_PENDING, DryerDeviceTargetRequest::STATUS_SENT]);
        
        if ($dryer) {
            $query->where('dryer_id', $dryer->id);
        }
        
        $query->orderBy('created_at', 'desc');
        
        return $query->first();
    }

    public function areAllTargetsConfirmed(Dryer $dryer): bool
    {
        $bedDryer = BedDryer::with(['activeDevicePairings.iotPartner.iotDevice.iotType'])
            ->find($dryer->bed_dryer_id);
        
        if (!$bedDryer) {
            return false;
        }
        
        $sprPairings = $bedDryer->activeDevicePairings->filter(function($pairing) {
            $iotType = $pairing->iotPartner?->iotDevice?->iotType ?? null;
            return $iotType && $iotType->id == 1;
        });
        
        $totalSprDevices = $sprPairings->count();
        
        if ($totalSprDevices === 0) {
            return false;
        }
        
        // Check if all devices have confirmed or sent for THIS dryer session
        $confirmedTargets = DryerDeviceTarget::where('dryer_id', $dryer->id)
            ->where(function($q) {
                $q->whereNotNull('confirmed_at')
                  ->orWhereNotNull('sent_at');
            })
            ->count();
        
        return ($confirmedTargets >= $totalSprDevices);
    }

    public function getTargetStatus(Dryer $dryer): array
    {
        $bedDryer = BedDryer::with(['activeDevicePairings.iotPartner.iotDevice.iotType'])
            ->find($dryer->bed_dryer_id);
        
        if (!$bedDryer) {
            return [
                'total_devices' => 0,
                'confirmed_count' => 0,
                'pending_count' => 0,
                'failed_count' => 0,
                'skipped_count' => 0,
                'devices' => []
            ];
        }
        
        $sprDevices = $bedDryer->activeDevicePairings->filter(function($pairing) {
            $iotType = $pairing->iotPartner?->iotDevice?->iotType ?? null;
            return $iotType && $iotType->id == 1;
        });
        
        $existingTargets = DryerDeviceTarget::where('dryer_id', $dryer->id)
            ->get()
            ->keyBy('iot_partner_id');
        
        // Check which devices already had the same target from previous dryers
        $targetMoisture = (float) $dryer->target_moisture;
        
        $status = [
            'total_devices' => $sprDevices->count(),
            'confirmed_count' => 0,
            'pending_count' => 0,
            'failed_count' => 0,
            'skipped_count' => 0,
            'devices' => []
        ];
        
        foreach ($sprDevices as $pairing) {
            $iotPartner = $pairing->iotPartner;
            $target = $existingTargets->get($iotPartner->id);
            
            // Check if this device already had the same target from previous dryer
            $alreadyHadSameTarget = $this->hasDeviceReceivedSameTarget(
                $bedDryer,
                $iotPartner,
                $targetMoisture
            );
            
            $deviceStatus = 'pending';
            $confirmedAt = null;
            $isSkipped = false;
            
            if ($alreadyHadSameTarget && !$target) {
                // Device already has this target from previous drying session
                $deviceStatus = 'skipped';
                $isSkipped = true;
                $status['skipped_count']++;
                $status['pending_count']++; // Still count as "done" for progress
            } elseif ($target) {
                if ($target->isConfirmed()) {
                    $deviceStatus = 'confirmed';
                    $confirmedAt = $target->confirmed_at;
                    $status['confirmed_count']++;
                } elseif ($target->sent_at) {
                    $deviceStatus = 'sent';
                    $status['pending_count']++;
                } else {
                    $deviceStatus = 'pending';
                    $status['pending_count']++;
                }
                
                $latestRequest = $target->getLatestRequest();
                if ($latestRequest && $latestRequest->isFailed()) {
                    $deviceStatus = 'failed';
                    $status['failed_count']++;
                    $status['pending_count']--;
                }
            } else {
                $status['pending_count']++;
            }
            
            $deviceInfo = [
                'iot_partner_id' => $iotPartner->id,
                'iot_device_id' => $iotPartner->iot_device_id,
                'device_name' => $iotPartner->iotDevice->device_name ?? 'Unknown',
                'status' => $deviceStatus,
                'confirmed_at' => $confirmedAt,
                'target_moisture' => $dryer->target_moisture,
                'is_skipped' => $isSkipped,
                'skip_reason' => $isSkipped ? 'already_has_same_target' : null,
                'has_target_record' => $target !== null,
                'is_online' => $iotPartner->isOnline(10)
            ];
            
            $status['devices'][] = $deviceInfo;
        }
        
        return $status;
    }

    public function retryRequest(DryerDeviceTargetRequest $request): bool
    {
        if (!$request->isFailed() && !$request->isTimeout()) {
            return false;
        }
        
        $maxRetries = 3;
        if ($request->retry_count >= $maxRetries) {
            return false;
        }
        
        $request->incrementRetry();
        $request->update(['status' => DryerDeviceTargetRequest::STATUS_PENDING]);
        
        $iotPartner = $request->iotPartner;
        
        if (!$this->isDeviceOnline($iotPartner)) {
            $request->markAsFailed('Device is offline');
            return false;
        }
        
        $this->sendTargetCommand($iotPartner, $request->payload, $request);
        
        return true;
    }

    protected function scheduleTimeoutCheck(DryerDeviceTargetRequest $request): void
    {
        dispatch(function() use ($request) {
            sleep($this->timeoutSeconds);
            
            $freshRequest = DryerDeviceTargetRequest::find($request->id);
            
            if ($freshRequest && $freshRequest->isPending()) {
                $freshRequest->markAsTimeout();
                
                Log::warning('Target request timeout', [
                    'request_id' => $freshRequest->request_id,
                    'dryer_id' => $freshRequest->dryer_id
                ]);
            }
        })->afterResponse();
    }

    protected function generateRequestId(): string
    {
        return 'TARGET_' . Str::upper(Str::random(16)) . '_' . Carbon::now()->timestamp;
    }

    private function getOrCreateDryerDeviceTarget(Dryer $dryer, IotPartner $iotPartner): DryerDeviceTarget
    {
        $attempts = 0;
        while ($attempts < 3) {
            try {
                return DryerDeviceTarget::firstOrCreate(
                    [
                        'dryer_id' => $dryer->id,
                        'iot_partner_id' => $iotPartner->id
                    ],
                    [
                        'sent_at' => null,
                        'confirmed_at' => null
                    ]
                );
            } catch (\Illuminate\Database\QueryException $e) {
                $attempts++;
                if ($attempts >= 3) {
                    $existing = DryerDeviceTarget::where('dryer_id', $dryer->id)
                        ->where('iot_partner_id', $iotPartner->id)
                        ->first();
                    if ($existing) {
                        return $existing;
                    }
                    throw $e;
                }
                usleep(150000);
            }
        }
        return DryerDeviceTarget::where('dryer_id', $dryer->id)
            ->where('iot_partner_id', $iotPartner->id)
            ->firstOrFail();
    }
}