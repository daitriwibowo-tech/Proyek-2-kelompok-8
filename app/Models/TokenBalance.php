<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TokenBalance extends Model
{
    protected $fillable = [
        'client_id',
        'balance',
        'last_updated'
    ];

    protected $casts = [
        'balance' => 'integer',
        'last_updated' => 'datetime'
    ];

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    // Helper methods
    public function addToken(int $amount): void
    {
        $this->balance += $amount;
        $this->last_updated = now();
        $this->save();
    }

    public function deductToken(int $amount): bool
    {
        if ($this->balance >= $amount) {
            $this->balance -= $amount;
            $this->last_updated = now();
            $this->save();
            return true;
        }
        return false;
    }

    public function hasSufficientBalance(int $amount): bool
    {
        return $this->balance >= $amount;
    }
}