<?php

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Event realtime data pengeringan → di-broadcast ke channel process.{dryerId}
 * dengan nama event "realtime.update" (SAMA persis dengan yang di-listen oleh
 * Flutter di RealtimeService.subscribeToProcess()).
 *
 * Memakai ShouldBroadcastNow (bukan ShouldBroadcast) agar langsung dikirim
 * TANPA perlu menjalankan queue worker (php artisan queue:work). Penting untuk
 * data realtime yang harus instan.
 */
class RealtimeUpdate implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public int $dryerId;
    public array $payload;

    public function __construct(int $dryerId, array $payload)
    {
        $this->dryerId = $dryerId;
        $this->payload = $payload;
    }

    /**
     * Channel publik: process.{dryerId}
     */
    public function broadcastOn(): Channel
    {
        return new Channel('process.' . $this->dryerId);
    }

    /**
     * Nama event yang di-bind Flutter: 'realtime.update'
     */
    public function broadcastAs(): string
    {
        return 'realtime.update';
    }

    /**
     * Isi payload yang dikirim ke client. Bentuknya SAMA dengan response
     * endpoint GET /api/dryers/{dryer}/realtime agar _applyRealtimeData()
     * di Flutter bisa memprosesnya tanpa perubahan.
     */
    public function broadcastWith(): array
    {
        return $this->payload;
    }
}
