<?php

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class OperatorListUpdated implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public int $userId;
    public array $payload;

    public function __construct(int $userId, array $payload = [])
    {
        $this->userId = $userId;
        $this->payload = $payload;
    }

    public function broadcastOn(): Channel
    {
        return new Channel('users.' . $this->userId);
    }

    public function broadcastAs(): string
    {
        return 'operator.list_updated';
    }

    public function broadcastWith(): array
    {
        return $this->payload;
    }
}
