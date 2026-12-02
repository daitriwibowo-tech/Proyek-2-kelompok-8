<?php

namespace App\Observers;

use App\Events\TokenBalanceUpdated;
use App\Models\TokenBalance;

class TokenBalanceObserver
{
    /**
     * Handle the TokenBalance "saved" event.
     */
    public function saved(TokenBalance $tokenBalance): void
    {
        $this->broadcastUpdate($tokenBalance);
    }

    /**
     * Broadcast balance update to the user.
     */
    protected function broadcastUpdate(TokenBalance $tokenBalance): void
    {
        $client = $tokenBalance->client;
        if ($client && $client->user_id) {
            TokenBalanceUpdated::dispatch($client->user_id, [
                'balance' => $tokenBalance->balance,
                'last_updated' => $tokenBalance->last_updated ? $tokenBalance->last_updated->toIso8601String() : now()->toIso8601String(),
            ]);
        }
    }
}
