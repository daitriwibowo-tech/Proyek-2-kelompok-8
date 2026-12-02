<?php

namespace App\Listeners;

use App\Events\TechnicianVisitRequestedEvent;
use Illuminate\Support\Facades\Log;

class TechnicianVisitRequestedListener
{
    public function handle(TechnicianVisitRequestedEvent $event): void
    {
        $ticketNumber = $event->ticketClient->ticket_number;
        $clientId = $event->ticketClient->client_id;
        $message = $event->message;

        Log::info("Simulasi Notifikasi ke Klien [Client ID: {$clientId}] untuk Tiket {$ticketNumber}: {$message}");
    }
}
