<?php

namespace App\Observers;

use App\Events\DeviceStatusChanged;
use App\Events\DevicePairingChanged;
use App\Models\IotPartner;

class IotPartnerObserver
{
    public function created(IotPartner $partner): void
    {
        $this->emitChanged($partner, 'created');
    }

    public function updated(IotPartner $partner): void
    {
        // Broadcast jika status ('on'/'off') berubah
        if ($partner->wasChanged('status')) {
            broadcast(new DeviceStatusChanged($partner));
            return;
        }

        // Broadcast jika last_seen_at berubah DAN sebelumnya perangkat dalam kondisi offline (> 15 detik)
        if ($partner->wasChanged('last_seen_at')) {
            $originalLastSeen = $partner->getOriginal('last_seen_at');
            $wasOffline = !$originalLastSeen || \Carbon\Carbon::parse($originalLastSeen)->diffInSeconds(now()) > 15;
            if ($wasOffline) {
                broadcast(new DeviceStatusChanged($partner));
            }
        }
    }

    public function deleted(IotPartner $partner): void
    {
        $this->emitChanged($partner, 'deleted');
    }

    protected function emitChanged(IotPartner $partner, string $action): void
    {
        $ownerIds = array_values(array_filter([
            $partner->client_id,
            optional($partner->client)->user_id,
        ]));

        if (empty($ownerIds)) {
            return;
        }

        broadcast(new DevicePairingChanged(
            (int) $partner->id,
            $ownerIds,
            $action,
        ));
    }
}

