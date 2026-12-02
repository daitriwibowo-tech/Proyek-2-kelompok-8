<?php

namespace App\Events;

use App\Models\Dryer;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class DryerSensorUpdated implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public int     $dryerId;
    public string  $status;
    public ?float  $moisture;
    public ?float  $grainTemperature;
    public ?float  $roomTemperature;
    public ?float  $humidity;
    public ?float  $burnerTemperature;
    public ?string $agitatorStatus;
    public ?int    $remainingSeconds;
    public bool    $targetReached;

    public function __construct(Dryer $dryer, array $sensorData)
    {
        $moisture = $sensorData['moisture'] ?? null;
        $target   = $dryer->target_moisture;
        $reached  = $moisture !== null && $target !== null
            && (float) $moisture <= (float) $target;

        $this->dryerId           = $dryer->id;
        $this->status            = $dryer->status;
        $this->moisture          = $moisture !== null ? (float) $moisture : null;
        $this->grainTemperature  = isset($sensorData['grain_temperature'])  ? (float) $sensorData['grain_temperature']  : null;
        $this->roomTemperature   = isset($sensorData['room_temperature'])   ? (float) $sensorData['room_temperature']   : null;
        $this->humidity          = isset($sensorData['humidity'])           ? (float) $sensorData['humidity']           : null;
        $this->burnerTemperature = isset($sensorData['burner_temperature']) ? (float) $sensorData['burner_temperature'] : null;
        $this->agitatorStatus    = $sensorData['agitator_status'] ?? null;
        $this->remainingSeconds  = isset($sensorData['remaining_seconds'])
            ? (int) $sensorData['remaining_seconds'] : null;
        $this->targetReached     = $reached;
    }

    public function broadcastOn(): Channel
    {
        return new Channel("process.{$this->dryerId}");
    }

    public function broadcastAs(): string
    {
        return 'realtime.update';
    }

    public function broadcastWith(): array
    {
        return [
            'dryer_id'           => $this->dryerId,
            'status'             => $this->status,
            'moisture'           => $this->moisture,
            'grain_temperature'  => $this->grainTemperature,
            'room_temperature'   => $this->roomTemperature,
            'humidity'           => $this->humidity,
            'burner_temperature' => $this->burnerTemperature,
            'agitator_status'    => $this->agitatorStatus,
            'remaining_seconds'  => $this->remainingSeconds,
            'target_reached'     => $this->targetReached,
            'updated_at'         => now()->toDateTimeString(),
        ];
    }
}
