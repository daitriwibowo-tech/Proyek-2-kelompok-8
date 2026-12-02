<?php

namespace App\Events;

use App\Models\TicketSolving;
use App\Models\TicketClient;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class TechnicianVisitRequestedEvent
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public TicketSolving $ticketSolving;
    public TicketClient $ticketClient;
    public string $message;

    public function __construct(TicketSolving $ticketSolving)
    {
        $this->ticketSolving = $ticketSolving;
        $this->ticketClient = $ticketSolving->detail->ticketClient;
        $this->message = $ticketSolving->messageTemplate->message ?? 'Perlu jadwal kedatangan teknisi.';
    }
}
