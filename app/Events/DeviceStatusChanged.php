<?php

namespace App\Events;

use App\Models\IotPartner;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class DeviceStatusChanged implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(public IotPartner $partner) {}

    public function broadcastOn(): array
    {
        $channels = [new Channel('device.' . $this->partner->id)];

        if ($this->partner->client_id) {
            $channels[] = new Channel('client.' . $this->partner->client_id);
        }

        return $channels;
    }

    public function broadcastAs(): string
    {
        return 'device.status.changed';
    }

    public function broadcastWith(): array
    {
        return [
            'iot_partner_id' => $this->partner->id,
            'status'         => $this->partner->status,        // 'on' / 'off'
            'is_online'      => $this->partner->isOnline(15),
            'last_seen_at'   => optional($this->partner->last_seen_at)->toIso8601String(),
            'timestamp'      => now()->toIso8601String(),
        ];
    }
}
