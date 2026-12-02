<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use App\Services\DeviceStatusService;
use Illuminate\Support\Facades\Log;

class ProcessMqttDeviceStatusJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;
    public int $timeout = 60;

    protected string $iotPartnerId;
    protected string $iotDeviceId;
    protected string $iotTypeName;
    protected string $status;
    protected array $data;

    public function __construct(
        string $iotPartnerId,
        string $iotDeviceId,
        string $iotTypeName,
        string $status,
        array $data
    ) {
        $this->iotPartnerId = $iotPartnerId;
        $this->iotDeviceId  = $iotDeviceId;
        $this->iotTypeName  = $iotTypeName;
        $this->status       = $status;
        $this->data         = $data;
    }

    public function handle(DeviceStatusService $deviceStatusService): void
    {
        try {
            $deviceStatusService->processStatusUpdate(
                $this->iotPartnerId,
                $this->iotDeviceId,
                $this->iotTypeName,
                $this->status,
                $this->data
            );
        } catch (\Throwable $e) {
            Log::error('[ProcessMqttDeviceStatusJob] Error processing status job', [
                'error' => $e->getMessage(),
                'partner_id' => $this->iotPartnerId,
                'device_id' => $this->iotDeviceId,
            ]);
            throw $e;
        }
    }
}
