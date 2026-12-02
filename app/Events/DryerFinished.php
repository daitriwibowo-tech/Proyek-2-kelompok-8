<?php
namespace App\Events;

use App\Models\Dryer;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class DryerFinished implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(public Dryer $dryer) {}

    public function broadcastOn(): array
    {
        $userIds = collect();

        $clientUserId = $this->dryer->bedDryer?->warehouse?->address?->client?->user_id;
        if ($clientUserId) {
            $userIds->push($clientUserId);
        }

        try {
            $opUserIds = \App\Models\OperatorTask::where('bed_dryer_id', $this->dryer->bed_dryer_id)
                ->whereIn('status', ['assigned', 'in_progress'])
                ->with('operator.user')
                ->get()
                ->map(fn($t) => $t->operator?->user?->id)
                ->filter();

            $userIds = $userIds->merge($opUserIds);
        } catch (\Throwable $e) {}

        return $userIds->unique()->map(fn($id) => new Channel('users.' . $id))->values()->all();
    }

    public function broadcastAs(): string { return 'dryer.finished'; }

    public function broadcastWith(): array
    {
        $d = $this->dryer;
        return [
            'dryer_id'       => $d->id,
            'bed_dryer_name' => $d->bedDryer?->name ?? ('Bed Dryer #' . $d->bed_dryer_id),
            'status'         => $d->status,
            'final_weight'   => $d->final_weight,
        ];
    }
}
