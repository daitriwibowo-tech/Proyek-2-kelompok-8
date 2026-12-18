<?php

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class DryerDataEvent implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public $type;
    public $data;
    public $dryerId;
    public $clientId;

    public function __construct(string $type, array $data, int $dryerId, int $clientId)
    {
        $this->type = $type;
        $this->data = $data;
        $this->dryerId = $dryerId;
        $this->clientId = $clientId;
    }

    public function broadcastOn(): array
    {
        return [
            new Channel('dryer.' . $this->dryerId),
        ];
    }

    public function broadcastAs(): string
    {
        return 'dryer.data';
    }

    public function broadcastWith(): array
    {
        return [
            'type' => $this->type,
            'data' => $this->data,
            'dryer_id' => $this->dryerId,
            'timestamp' => now()->toIso8601String()
        ];
    }
}