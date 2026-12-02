<?php

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PresenceChannel;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class UserApprovedEvent implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public $userId;
    public $isApproved;

    public function __construct(int $userId, bool $isApproved = true)
    {
        $this->userId = $userId;
        $this->isApproved = $isApproved;
    }

    public function broadcastOn(): array
    {
        return [
            new PrivateChannel('user.' . $this->userId),
        ];
    }

    public function broadcastAs(): string
    {
        return 'UserApprovedEvent';
    }

    public function broadcastWith(): array
    {
        return [
            'is_approved' => $this->isApproved,
            'timestamp' => now()->toIso8601String()
        ];
    }
}
