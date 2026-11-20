<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Carbon\Carbon;

class DevicePairingRequest extends Model
{
    protected $table = 'device_pairing_requests';

    protected $fillable = [
        'request_id',
        'iot_partner_id',
        'bed_dryer_id',
        'device_pairing_id',
        'status',
        'payload',
        'response',
        'sent_at',
        'confirmed_at',
        'timeout_at',
        'retry_count',
        'error_message'
    ];

    public function getActionAttribute(): string
    {
        if (is_array($this->payload) && isset($this->payload['action'])) {
            return $this->payload['action'];
        }

        if ($this->devicePairing) {
            return $this->devicePairing->pairing_status === 'unpaired' ? 'unpair' : 'pair';
        }

        return 'pair';
    }

    protected $casts = [
        'payload' => 'array',
        'response' => 'array',
        'sent_at' => 'datetime',
        'confirmed_at' => 'datetime',
        'timeout_at' => 'datetime'
    ];

    public function iotPartner(): BelongsTo
    {
        return $this->belongsTo(IotPartner::class);
    }

    public function bedDryer(): BelongsTo
    {
        return $this->belongsTo(BedDryer::class);
    }

    public function devicePairing(): BelongsTo
    {
        return $this->belongsTo(DevicePairing::class);
    }

    public function isPending(): bool
    {
        return $this->status === 'pending';
    }

    public function isConfirmed(): bool
    {
        return $this->status === 'confirmed';
    }

    public function isFailed(): bool
    {
        return $this->status === 'failed';
    }

    public function markAsSent(int $timeoutSeconds = 3): void
    {
        $this->update([
            'status' => 'sent',
            'sent_at' => Carbon::now(),
            'timeout_at' => Carbon::now()->addSeconds($timeoutSeconds)
        ]);
    }

    public function markAsFailed(?string $errorMessage = null): void
    {
        $this->update([
            'status' => 'failed',
            'error_message' => $errorMessage
        ]);
    }

    public function markAsTimeout(): void
    {
        $this->update([
            'status' => 'timeout',
            'timeout_at' => Carbon::now()
        ]);
    }

    public function markAsCancelled(): void
    {
        $this->update(['status' => 'cancelled']);
    }

    public function incrementRetry(): int
    {
        $this->increment('retry_count');
        return $this->retry_count;
    }

    public function markAsConfirmed(array $response = []): void
    {
        $this->update([
            'status' => 'confirmed',
            'response' => $response,
            'confirmed_at' => Carbon::now()
        ]);
    }

    public function isSent(): bool
    {
        return $this->status === 'sent';
    }

    public function isTimeout(): bool
    {
        return $this->status === 'timeout';
    }

    public function isCancelled(): bool
    {
        return $this->status === 'cancelled';
    }
}
