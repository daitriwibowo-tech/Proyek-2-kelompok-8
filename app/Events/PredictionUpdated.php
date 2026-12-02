<?php

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Event broadcast hasil prediksi ML dari FastAPI.
 *
 * Di-broadcast ke channel process.{dryerId} dengan nama event
 * "prediction.updated" agar React Web & Flutter bisa mendengarkan
 * sisa durasi pengeringan yang diperbarui setiap detik.
 *
 * Menggunakan ShouldBroadcastNow (bukan ShouldBroadcast) agar langsung
 * dikirim TANPA queue worker — krusial untuk data real-time per detik.
 */
class PredictionUpdated implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public int    $dryerId;
    public float  $estimasiMenit;
    public float  $estimasiJam;
    public float  $moistureDelta;
    public float  $currentMoisture;
    public float  $targetMoisture;
    public string $status;

    public function __construct(
        int    $dryerId,
        float  $estimasiMenit = 0.0,
        float  $estimasiJam = 0.0,
        float  $moistureDelta = 0.0,
        float  $currentMoisture = 0.0,
        float  $targetMoisture = 0.0,
        string $status = 'success'
    ) {
        $this->dryerId         = $dryerId;
        $this->estimasiMenit   = $estimasiMenit;
        $this->estimasiJam     = $estimasiJam;
        $this->moistureDelta   = $moistureDelta;
        $this->currentMoisture = $currentMoisture;
        $this->targetMoisture  = $targetMoisture;
        $this->status          = $status;
    }

    /**
     * Broadcast ke channel spesifik mesin:
     * - dryer.{dryerId}
     * - process.{dryerId} (untuk kompatibilitas)
     *
     * @return array<int, \Illuminate\Broadcasting\Channel>
     */
    public function broadcastOn(): array
    {
        return [
            new Channel('dryer.' . $this->dryerId),
            new Channel('process.' . $this->dryerId),
        ];
    }

    /**
     * Nama event yang di-listen oleh React & Flutter:
     * Pusher/Reverb client: channel.listen('.prediction.updated', ...)
     */
    public function broadcastAs(): string
    {
        return 'prediction.updated';
    }

    /**
     * Payload yang diterima oleh frontend.
     */
    public function broadcastWith(): array
    {
        return [
            'status'           => $this->status,
            'dryer_id'         => $this->dryerId,
            'estimasi_menit'   => $this->estimasiMenit,
            'estimasi_jam'     => $this->estimasiJam,
            'moisture_delta'   => $this->moistureDelta,
            'current_moisture' => $this->currentMoisture,
            'target_moisture'  => $this->targetMoisture,
            'updated_at'       => now()->toDateTimeString(),
        ];
    }
}
