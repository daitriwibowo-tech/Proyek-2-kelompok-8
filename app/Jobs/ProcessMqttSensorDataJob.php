<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use App\Services\SensorDataService;
use App\Services\DeviceStatusService;
use App\Services\MoistureTwoPointCalibrationService;
use App\Services\RealtimeSensorSaver;
use Illuminate\Support\Facades\Log;

class ProcessMqttSensorDataJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;
    public int $timeout = 60;

    protected string $iotTypeName;
    protected string $iotDeviceId;
    protected string $iotPartnerId;
    protected string $devicePairingId;
    protected array $data;

    public function __construct(
        string $iotTypeName,
        string $iotDeviceId,
        string $iotPartnerId,
        string $devicePairingId,
        array $data
    ) {
        $this->iotTypeName     = $iotTypeName;
        $this->iotDeviceId     = $iotDeviceId;
        $this->iotPartnerId    = $iotPartnerId;
        $this->devicePairingId = $devicePairingId;
        $this->data            = $data;
    }

    public function handle(
        SensorDataService $sensorDataService,
        DeviceStatusService $deviceStatusService
    ): void {
        try {
            // 0. Cache latest SPR telemetry (adc_raw / moisture_raw) for pre-drying calibration
            MoistureTwoPointCalibrationService::cacheLatestTelemetry(
                $this->iotPartnerId,
                $this->iotTypeName,
                $this->data
            );

            // 1. Process sensor data in main service (saves to detail tables & updates dryer status)
            $sensorDataService->processSensorData(
                $this->iotTypeName,
                $this->iotDeviceId,
                $this->iotPartnerId,
                $this->devicePairingId,
                $this->data
            );

            // 2. Update device status & last seen timestamp
            $deviceStatusService->processSensorDataForStatus($this->iotPartnerId, $this->data);

            // 3. Process realtime sensor saver (ensures raw data & WebSocket broadcasts for active dryers)
            RealtimeSensorSaver::save(
                $this->devicePairingId,
                $this->iotTypeName,
                $this->data
            );
        } catch (\Throwable $e) {
            Log::error('[ProcessMqttSensorDataJob] Error processing sensor data job', [
                'error' => $e->getMessage(),
                'pairing_id' => $this->devicePairingId,
                'iot_type' => $this->iotTypeName,
            ]);
            throw $e;
        }
    }
}
