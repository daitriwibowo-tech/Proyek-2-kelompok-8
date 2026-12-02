<?php

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class MoistureCalibrationEvent implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public $type;
    public $data;
    public $clientId;

    public function __construct(string $type, array $data, int $clientId)
    {
        $this->type = $type;
        $this->data = $data;
        $this->clientId = $clientId;
    }

    public function broadcastOn(): array
    {
        return [
            new Channel('client.' . $this->clientId),
        ];
    }

    public function broadcastAs(): string
    {
        return 'moisture.calibration';
    }

    public function broadcastWith(): array
    {
        return [
            'type' => $this->type,
            'data' => $this->data,
            'timestamp' => now()->toIso8601String()
        ];
    }
}