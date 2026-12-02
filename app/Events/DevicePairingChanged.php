<?php

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class DevicePairingChanged implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    /**
     * @param int   $iotPartnerId  device yang berubah status pairing-nya
     * @param array $ownerIds      kandidat id pemilik (users.id / clients.id)
     * @param string $action       'paired' | 'unpaired' | 'updated'
     */
    public function __construct(
        public int $iotPartnerId,
        public array $ownerIds,
        public string $action = 'updated',
    ) {}

    public function broadcastOn(): array
    {
        return collect($this->ownerIds)
            ->filter()
            ->unique()
            ->map(fn ($id) => new Channel('users.' . $id))
            ->values()
            ->all();
    }

    public function broadcastAs(): string
    {
        return 'pairing.changed';
    }

    public function broadcastWith(): array
    {
        return [
            'iot_partner_id' => $this->iotPartnerId,
            'action'         => $this->action,
            'timestamp'      => now()->toIso8601String(),
        ];
    }
}
