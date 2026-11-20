<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Carbon\Carbon;

class DeviceClaimRequest extends Model
{
    protected $table = 'device_claim_requests';
    
    protected $fillable = [
        'request_id',
        'iot_device_id',
        'client_id',
        'iot_partner_id',
        'status',
        'payload',
        'response',
        'sent_at',
        'confirmed_at',
        'timeout_at',
        'retry_count',
        'error_message'
    ];
    
    protected $casts = [
        'payload' => 'array',
        'response' => 'array',
        'sent_at' => 'datetime',
        'confirmed_at' => 'datetime',
        'timeout_at' => 'datetime'
    ];
    
    public function iotDevice(): BelongsTo
    {
        return $this->belongsTo(IotDevice::class);
    }
    
    public function iotPartner(): BelongsTo
    {
        return $this->belongsTo(IotPartner::class)->withoutGlobalScopes();
    }
    
    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }
    
    public function isPending(): bool
    {
        return in_array($this->status, ['pending', 'sent']);
    }
    
    public function isConfirmed(): bool
    {
        return $this->status === 'confirmed';
    }
    
    public function isFailed(): bool
    {
        return $this->status === 'failed';
    }
    
    public function markAsSent(int $timeoutSeconds = 10): void
    {
        $this->update([
            'status' => 'sent',
            'sent_at' => Carbon::now(),
            'timeout_at' => Carbon::now()->addSeconds($timeoutSeconds)
        ]);
    }
    
    public function markAsConfirmed(array $response = []): void
    {
        $this->update([
            'status' => 'confirmed',
            'response' => $response,
            'confirmed_at' => Carbon::now()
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
}