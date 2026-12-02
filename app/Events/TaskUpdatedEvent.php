<?php

namespace App\Events;

use App\Models\InstallationSchedule;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class TaskUpdatedEvent implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public $task;

    public function __construct(InstallationSchedule $task)
    {
        $this->task = $task->load(['order.client.addresses', 'devices.iotType', 'assignments']);
    }

    public function broadcastOn(): array
    {
        $channels = [
            new PrivateChannel('tasks.' . $this->task->id),
            new PrivateChannel('admin.dashboard'),
        ];

        $userIds = $this->task->assignments->pluck('technician_id')->toArray();
        foreach ($userIds as $userId) {
            if ($userId) {
                $channels[] = new PrivateChannel('users.' . $userId);
            }
        }

        return $channels;
    }

    public function broadcastAs(): string
    {
        return 'TaskUpdatedEvent';
    }
}
