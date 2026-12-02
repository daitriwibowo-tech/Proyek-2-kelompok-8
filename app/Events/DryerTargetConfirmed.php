<?php

namespace App\Events;

use App\Models\Dryer;
use App\Models\DryerDeviceTargetRequest;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class DryerTargetConfirmed implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public int    $dryerId;
    public float  $targetMoisture;
    public string $deviceName;
    public string $requestId;
    public string $confirmedAt;

    public function __construct(
        Dryer $dryer,
        ?DryerDeviceTargetRequest $request,
        string $deviceName = ''
    ) {
        $this->dryerId        = $dryer->id;
        $this->targetMoisture = (float) $dryer->target_moisture;
        $this->deviceName     = $deviceName;
        $this->requestId      = $request?->request_id ?? '-';
        $this->confirmedAt    = now()->toDateTimeString();
    }

    public function broadcastOn(): Channel
    {
        return new Channel("process.{$this->dryerId}");
    }

    public function broadcastAs(): string
    {
        return 'target.confirmed';
    }

    public function broadcastWith(): array
    {
        return [
            'dryer_id'        => $this->dryerId,
            'target_moisture' => $this->targetMoisture,
            'device_name'     => $this->deviceName,
            'request_id'      => $this->requestId,
            'confirmed_at'    => $this->confirmedAt,
        ];
    }
}
