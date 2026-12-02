<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\MqttService;
use App\Services\SensorDataService;
use App\Services\DeviceStatusService;
use App\Services\DevicePairingMqttService;
use App\Services\DeviceClaimMqttService;
use App\Services\MoistureCalibrationMqttService;
use App\Services\DryerTargetMqttService;
use App\Models\DevicePairing;
use App\Models\IotPartner;
use App\Models\IotDevice;
use App\Jobs\ProcessMqttSensorDataJob;
use App\Jobs\ProcessMqttDeviceStatusJob;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class MqttSubscriber extends Command
{
    protected $signature = 'mqtt:subscribe';
    protected $description = 'Subscribe to all MQTT topics (sensor data, device status, pairing responses)';
    
    protected $mqttService;
    protected $sensorDataService;
    protected $deviceStatusService;
    protected $pairingMqttService;
    protected $claimMqttService;
    protected $calibrationMqttService;
    protected $targetMqttService;
    
    public function __construct(
        MqttService $mqttService,
        SensorDataService $sensorDataService,
        DeviceStatusService $deviceStatusService,
        DevicePairingMqttService $pairingMqttService,
        DeviceClaimMqttService $claimMqttService,
        MoistureCalibrationMqttService $calibrationMqttService,
        DryerTargetMqttService $targetMqttService

    ) {
        parent::__construct();
        $this->mqttService = $mqttService;
        $this->sensorDataService = $sensorDataService;
        $this->deviceStatusService = $deviceStatusService;
        $this->pairingMqttService = $pairingMqttService;
        $this->claimMqttService = $claimMqttService;
        $this->calibrationMqttService = $calibrationMqttService;
        $this->targetMqttService = $targetMqttService;

    }
    
    public function handle()
    {
        $this->info('Starting Dynamic MQTT Subscriber...');
        $this->info('Subscribing dynamically to topics based on database records:');
        $this->info('  - claim_device & claim_response: Only for unclaimed devices');
        $this->info('  - status, pairing/response, pairing/status, calibration/response, target/response: Only for claimed devices');
        $this->info('  - sensor: Only for active device pairings');
        $this->info('Press Ctrl+C to stop');
        
        // Register signal handlers for graceful shutdown
        if (function_exists('pcntl_signal')) {
            pcntl_signal(SIGINT, function() {
                $this->info("\nShutting down...");
                $this->mqttService->disconnect();
                exit(0);
            });
        }
        
        try {
            // Subscribe dynamically with handlers
            $this->mqttService->subscribeDynamicWithHandlers(
                [$this, 'generateDynamicTopics'],
                [
                    'claim_ping' => function ($topic, $message) {
                        $this->processClaimPing($topic, $message);
                    },
                    'claim_response' => function ($topic, $message) {
                        $this->processClaimResponse($topic, $message);
                    },
                    'sensor' => function ($topic, $message) {
                        $this->processSensorMessage($topic, $message);
                    },
                    'status' => function ($topic, $message) {
                        $this->processStatusMessage($topic, $message);
                    },
                    'pairing_response' => function ($topic, $message) {
                        $this->processPairingResponse($topic, $message);
                    },
                    'pairing_status' => function ($topic, $message) {
                        $this->processPairingStatus($topic, $message);
                    },
                    'calibration_response' => function ($topic, $message) {
                        $this->processCalibrationResponse($topic, $message);
                    },
                    'target_response' => function ($topic, $message) {
                        $this->processTargetResponse($topic, $message);
                    }
                ],
                5 // Evaluasi database setiap 5 detik
            );
        } catch (\Exception $e) {
            $this->error('Error: ' . $e->getMessage());
            Log::error('MQTT Subscribe error: ' . $e->getMessage());
            return 1;
        }
        
        return 0;
    }
    
    protected function processClaimPing($topic, $message)
    {
        try {
            // Parse topic: proyek-dua/iot/claim_device/{iot_type}/{iot_device_id}
            $topicParts = explode('/', $topic);
            
            if (count($topicParts) !== 5) {
                Log::warning('Invalid claim ping topic format', ['topic' => $topic]);
                return;
            }
            
            $iotTypeName = $topicParts[3];
            $iotDeviceId = $topicParts[4];
            
            $data = json_decode($message, true);
            
            if (!$data || !is_array($data)) {
                Log::warning('Invalid JSON claim ping message', ['message' => $message]);
                return;
            }
            
            $this->info("Processing claim ping from device: {$iotDeviceId}");
            $this->info("  Device Name: " . ($data['device_name'] ?? 'unknown'));
            
            $this->claimMqttService->processClaimPing($iotTypeName, $iotDeviceId, $data);
            
            $this->info("✓ Claim ping processed");
            
        } catch (\Exception $e) {
            Log::error('Error processing claim ping', [
                'error' => $e->getMessage(),
                'topic' => $topic
            ]);
        }
    }

    protected function processClaimResponse($topic, $message)
    {
        try {
            $this->info("Processing claim response...");
            $this->claimMqttService->processClaimResponse($topic, $message);
            $this->info("✓ Claim response processed");
        } catch (\Exception $e) {
            Log::error('Error processing claim response', [
                'error' => $e->getMessage(),
                'topic' => $topic
            ]);
        }
    }

    protected function processCalibrationResponse($topic, $message)
    {
        try {
            $this->info("Processing calibration response...");
            $this->calibrationMqttService->processCalibrationResponse($topic, $message);
            $this->info("✓ Calibration response processed successfully");
            $this->info("✓ ==================================================================");
        } catch (\Exception $e) {
            Log::error('Error processing calibration response', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'topic' => $topic
            ]);
            $this->error('Error: ' . $e->getMessage());
        }
    }

    /**
     * Process sensor data message
     */
    protected function processSensorMessage($topic, $message)
    {
        try {
            // Parse topic: proyek-dua/iot/sensor/{iot_type_name}/{iot_device}/{iot_partner}/{device_pairings}
            $topicParts = explode('/', $topic);
            
            if (count($topicParts) !== 7) {
                Log::warning('Invalid sensor topic format', ['topic' => $topic]);
                return;
            }
            
            if ($topicParts[0] !== 'proyek-dua' || $topicParts[1] !== 'iot' || $topicParts[2] !== 'sensor') {
                Log::warning('Invalid sensor topic prefix', ['topic' => $topic]);
                return;
            }
            
            $iotTypeName = strtolower($topicParts[3]);
            $iotDeviceId = $topicParts[4];
            $iotPartnerId = $topicParts[5];
            $devicePairingId = $topicParts[6];
            
            // Decode JSON message
            $data = json_decode($message, true);
            
            if (!$data || !is_array($data)) {
                Log::warning('Invalid JSON message', ['message' => $message]);
                return;
            }
            
            $this->info("Dispatching sensor data job for pairing: {$devicePairingId}");
            
            // Push to Queue asynchronously to keep MQTT loop non-blocking
            ProcessMqttSensorDataJob::dispatch(
                $iotTypeName,
                $iotDeviceId,
                $iotPartnerId,
                $devicePairingId,
                $data
            );
            
            $this->info("✓ Sensor data queued successfully");
            
        } catch (\Exception $e) {
            Log::error('Error processing sensor message', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'topic' => $topic
            ]);
            $this->error('Error: ' . $e->getMessage());
        }
    }
    
    /**
     * Process device status message
     */
    protected function processStatusMessage($topic, $message)
    {
        try {
            // Parse topic: proyek-dua/iot/status/{iot_type_name}/{iot_device_id}/{iot_partner_id}
            $topicParts = explode('/', $topic);
            
            if (count($topicParts) !== 6) {
                Log::warning('Invalid status topic format', ['topic' => $topic]);
                return;
            }
            
            if ($topicParts[0] !== 'proyek-dua' || $topicParts[1] !== 'iot' || $topicParts[2] !== 'status') {
                Log::warning('Invalid status topic prefix', ['topic' => $topic]);
                return;
            }
            
            $iotTypeName = $topicParts[3];
            $iotDeviceId = $topicParts[4];
            $iotPartnerId = $topicParts[5];
            
            $data = json_decode($message, true);
            
            if (!$data || !is_array($data)) {
                Log::warning('Invalid JSON status message', ['message' => $message]);
                return;
            }
            
            $status = $this->extractStatus($data);
            
            if ($status === null) {
                Log::warning('No valid status found in message', ['data' => $data]);
                return;
            }
            
            $this->info("Dispatching status job for IoT Partner: {$iotPartnerId}");
            
            // Push to Queue asynchronously to keep MQTT loop non-blocking
            ProcessMqttDeviceStatusJob::dispatch(
                $iotPartnerId,
                $iotDeviceId,
                $iotTypeName,
                $status,
                $data
            );
            
            $this->info("✓ Status queued successfully");
            
        } catch (\Exception $e) {
            Log::error('Error processing status message', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'topic' => $topic
            ]);
            $this->error('Error: ' . $e->getMessage());
        }
    }
    
    /**
     * Process pairing response from ESP32
     */
    protected function processPairingResponse($topic, $message)
    {
        try {
            $this->info("Processing pairing response...");
            $this->pairingMqttService->processResponse($topic, $message);
            $this->info("✓ Pairing response processed successfully");
            $this->info("✓ ==================================================================");
            
        } catch (\Exception $e) {
            Log::error('Error processing pairing response', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'topic' => $topic
            ]);
            $this->error('Error: ' . $e->getMessage());
        }
    }
    
    /**
     * Process pairing status from ESP32 (for unsolicited status updates)
     */
    protected function processPairingStatus($topic, $message)
    {
        try {
            // Parse topic: proyek-dua/iot/pairing/status/{iot_type}/{iot_device_id}/{iot_partner_id}
            $topicParts = explode('/', $topic);
            
            if (count($topicParts) !== 7) {
                Log::warning('Invalid pairing status topic format', ['topic' => $topic]);
                return;
            }
            
            $data = json_decode($message, true);
            
            if (!$data || !is_array($data)) {
                Log::warning('Invalid JSON pairing status message', ['message' => $message]);
                return;
            }
            
            $this->info("Processing pairing status from device");
            $this->info("  Device ID: {$topicParts[5]}");
            $this->info("  Installed: " . ($data['paired'] ?? 'unknown'));
            
            // Sync pairing status with database
            $this->syncPairingStatus($topicParts[5], $topicParts[6], $data);
            
            $this->info("✓ Pairing status synced successfully");
            $this->info("✓ ==================================================================");
            
        } catch (\Exception $e) {
            Log::error('Error processing pairing status', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'topic' => $topic
            ]);
            $this->error('Error: ' . $e->getMessage());
        }
    }
    
    /**
     * Sync pairing status from ESP32 to database
     */
    protected function syncPairingStatus($iotDeviceId, $iotPartnerId, $data)
    {
        $iotPartner = IotPartner::find($iotPartnerId);
        
        if (!$iotPartner) {
            Log::warning('IoT Partner not found for status sync', ['iot_partner_id' => $iotPartnerId]);
            return;
        }
        
        // HANYA jika field 'paired' dikirim secara eksplisit dalam data JSON
        if (!isset($data['paired'])) {
            return;
        }

        $isPairedFromDevice = (bool)$data['paired'];
        $existingPairing = $iotPartner->devicePairing;
        
        // Sync if mismatch
        if ($isPairedFromDevice && !$existingPairing) {
            // Device says paired but database doesn't have active record
            $this->warning("Mismatch detected: Device claims paired but database doesn't have active record");
            if (isset($data['bed_dryer_id'])) {
                DevicePairing::create([
                    'iot_partner_id' => $iotPartnerId,
                    'bed_dryer_id' => $data['bed_dryer_id'],
                    'pairing_status' => 'paired',
                    'is_paired' => true,
                    'is_success' => true
                ]);
                $this->info("  Created pairing record to sync with device");
            }
        } elseif (!$isPairedFromDevice && $existingPairing) {
            // Device says not paired but database has active record
            $this->warning("Mismatch detected: Device claims not paired but database has active record");
            $existingPairing->update([
                'pairing_status' => DevicePairing::STATUS_UNPAIRED,
                'is_paired' => false,
                'is_success' => true
            ]);
            $this->info("  Updated active pairing record to unpaired status");
        }
    }
    
    /**
     * Extract status from various payload formats
     */
    protected function extractStatus($data): ?string
    {
        // Check for status field
        if (isset($data['status'])) {
            $status = strtolower(trim($data['status']));
            
            if (in_array($status, ['on', '1', 'true', 'online', 'active', 'yes'])) {
                return 'online';
            }
            if (in_array($status, ['off', '0', 'false', 'offline', 'inactive', 'no'])) {
                return 'offline';
            }
        }
        
        // Check for specific fields
        if (isset($data['online'])) {
            return $data['online'] ? 'online' : 'offline';
        }
        
        if (isset($data['connected'])) {
            return $data['connected'] ? 'online' : 'offline';
        }
        
        return null;
    }

    protected function processTargetResponse($topic, $message)
    {
        try {
            $this->info("📨 Processing target response...");
            
            // Parse topic untuk mendapatkan device info
            $topicParts = explode('/', $topic);
            // proyek-dua/iot/target/response/spr/1/1
            // 0= proyek-dua, 1= iot, 2= target, 3= response, 4= iot_type, 5= iot_device_id, 6= iot_partner_id
            
            $iotType = $topicParts[4] ?? 'unknown';
            $iotDeviceId = $topicParts[5] ?? 'unknown';
            $iotPartnerId = $topicParts[6] ?? 'unknown';
            
            $this->info("📱 Target response from device:");
            $this->info("   - IoT Type: {$iotType}");
            $this->info("   - Device ID: {$iotDeviceId}");
            $this->info("   - Partner ID: {$iotPartnerId}");
            
            // Decode message
            $data = json_decode($message, true);
            if ($data) {
                $this->info("   - Request ID: " . ($data['request_id'] ?? 'unknown'));
                $this->info("   - Status: " . ($data['status'] ?? 'unknown'));
            }
            
            $this->targetMqttService->processResponse($topic, $message);
            
            $this->info("✅ Target response processed successfully");
            $this->info("✅ ==================================================================");
        } catch (\Exception $e) {
            Log::error('Error processing target response', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'topic' => $topic
            ]);
            $this->error('Error: ' . $e->getMessage());
        }
    }

    /**
     * Generate list of topics to subscribe based on database status
     */
    public function generateDynamicTopics(): array
    {
        $topics = [];
        
        try {
            // 1. Claim Ping & Claim Response topics untuk semua IotDevice yang terdaftar di database
            $allDevices = IotDevice::with('iotType')->get();
                
            foreach ($allDevices as $device) {
                $iotTypeName = strtolower($device->iotType->name ?? 'unknown');
                
                // claim_ping: proyek-dua/iot/claim_device/{iot_type}/{iot_device_id}
                $claimPingTopic = "proyek-dua/iot/claim_device/{$iotTypeName}/{$device->id}";
                $topics[$claimPingTopic] = 'claim_ping';
                
                // claim_response: proyek-dua/iot/claim_response/{iot_type}/{iot_device_id}
                $claimResponseTopic = "proyek-dua/iot/claim_response/{$iotTypeName}/{$device->id}";
                $topics[$claimResponseTopic] = 'claim_response';
            }
            
            // 2. Active partner topics (status, pairing_response, pairing_status, calibration_response, target_response)
            // Get all IotPartners without global scope restrictions
            $activePartners = IotPartner::withoutGlobalScopes()->with(['iotDevice.iotType', 'devicePairing'])->get();
            
            foreach ($activePartners as $partner) {
                if (!$partner->iotDevice) {
                    continue;
                }
                
                $iotTypeName = strtolower($partner->iotDevice->iotType->name ?? 'unknown');
                $iotDeviceId = $partner->iot_device_id;
                $partnerId = $partner->id;
                
                // status: proyek-dua/iot/status/{iot_type_name}/{iot_device_id}/{iot_partner_id}
                $statusTopic = "proyek-dua/iot/status/{$iotTypeName}/{$iotDeviceId}/{$partnerId}";
                $topics[$statusTopic] = 'status';
                
                // pairing_response: proyek-dua/iot/pairing/response/{iot_type}/{iot_device_id}/{iot_partner_id}
                $pairingResponseTopic = "proyek-dua/iot/pairing/response/{$iotTypeName}/{$iotDeviceId}/{$partnerId}";
                $topics[$pairingResponseTopic] = 'pairing_response';
                
                // pairing_status: proyek-dua/iot/pairing/status/{iot_type}/{iot_device_id}/{iot_partner_id}
                $pairingStatusTopic = "proyek-dua/iot/pairing/status/{$iotTypeName}/{$iotDeviceId}/{$partnerId}";
                $topics[$pairingStatusTopic] = 'pairing_status';
                
                // calibration_response: proyek-dua/iot/calibration/response/{iot_type}/{iot_device_id}/{iot_partner_id}
                $calibrationResponseTopic = "proyek-dua/iot/calibration/response/{$iotTypeName}/{$iotDeviceId}/{$partnerId}";
                $topics[$calibrationResponseTopic] = 'calibration_response';
                
                // target_response: proyek-dua/iot/target/response/{iot_type}/{iot_device_id}/{iot_partner_id}
                $targetResponseTopic = "proyek-dua/iot/target/response/{$iotTypeName}/{$iotDeviceId}/{$partnerId}";
                $topics[$targetResponseTopic] = 'target_response';
                
                // 3. Sensor data topics for active pairings
                // sensor: proyek-dua/iot/sensor/{iot_type_name}/{iot_device}/{iot_partner}/{device_pairings}
                $activePairing = $partner->devicePairing;
                if ($activePairing) {
                    $sensorTopic = "proyek-dua/iot/sensor/{$iotTypeName}/{$iotDeviceId}/{$partnerId}/{$activePairing->id}";
                    $topics[$sensorTopic] = 'sensor';
                }
            }
        } catch (\Exception $e) {
            Log::error('Error generating dynamic MQTT topics: ' . $e->getMessage());
        }
        
        return $topics;
    }
}