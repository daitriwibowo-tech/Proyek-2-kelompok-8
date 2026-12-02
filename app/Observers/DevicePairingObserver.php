<?php

namespace App\Observers;

use App\Events\DevicePairingChanged;
use App\Models\DevicePairing;

class DevicePairingObserver
{
    public function created(DevicePairing $pairing): void
    {
        $this->emit($pairing, 'paired');
    }

    public function updated(DevicePairing $pairing): void
    {
        $this->emit($pairing, 'updated');
    }

    public function deleted(DevicePairing $pairing): void
    {
        $this->emit($pairing, 'unpaired');
    }

    protected function emit(DevicePairing $pairing, string $action): void
    {
        $partner = $pairing->iotPartner; // tetap bisa dimuat via FK meski pairing dihapus

        // Kandidat owner id: dukung konvensi client_id yang tidak konsisten
        // ([$user->client?->id, $user->id]) seperti di DeviceInstallationController.
        $ownerIds = array_values(array_filter([
            $partner?->client_id,
            optional($partner?->client)->user_id, // null aman bila kolom tak ada
        ]));

        if (empty($ownerIds)) {
            return;
        }

        broadcast(new DevicePairingChanged(
            (int) $pairing->iot_partner_id,
            $ownerIds,
            $action,
        ));
    }
}
