<?php
namespace App\Observers;

use App\Events\DryerStarted;
use App\Events\DryerFinished;
use App\Models\Dryer;
use App\Services\RealtimeBroadcaster;

class DryerObserver
{
    public function created(Dryer $dryer): void
    {
        try {
            broadcast(new DryerStarted($dryer)); // sesi baru dibuat di store()
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('[DryerObserver] Gagal broadcast DryerStarted: ' . $e->getMessage());
        }
    }

    public function updated(Dryer $dryer): void
    {
        if ($dryer->wasChanged('status')) {
            try {
                RealtimeBroadcaster::broadcastForDryer($dryer);
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning('[DryerObserver] Gagal broadcast RealtimeBroadcaster: ' . $e->getMessage());
            }

            if (in_array($dryer->status, ['complete', 'uncomplete', 'on_finalization', 'batal', 'stopped'])) {
                try {
                    broadcast(new DryerFinished($dryer)); // complete/stop/finish/auto-finish
                } catch (\Throwable $e) {
                    \Illuminate\Support\Facades\Log::warning('[DryerObserver] Gagal broadcast DryerFinished: ' . $e->getMessage());
                }
            }
        }
    }
}
