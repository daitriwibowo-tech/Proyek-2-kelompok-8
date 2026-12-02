<?php

namespace App\Events;

use App\Models\RepairSchedule;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class RepairScheduleUpdated implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public $schedule;

    public function __construct(RepairSchedule $schedule)
    {
        $this->schedule = $schedule->load([
            'assignments.technician',
            'ticketClient.details.subCategory.category',
            'ticketClient.details.solvings.messageTemplate',
            'histories.changer'
        ]);
    }

    public function broadcastOn(): array
    {
        $channels = [
            new PrivateChannel('repair-schedules.' . $this->schedule->id),
            new PrivateChannel('admin.dashboard'),
        ];

        $userIds = $this->schedule->assignments->pluck('technician_id')->toArray();
        foreach ($userIds as $userId) {
            if ($userId) {
                $channels[] = new PrivateChannel('users.' . $userId);
            }
        }

        return $channels;
    }

    public function broadcastAs(): string
    {
        return 'RepairScheduleUpdated';
    }
}
