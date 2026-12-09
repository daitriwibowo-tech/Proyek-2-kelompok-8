<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Carbon\Carbon;

class MoistureCalibrationRequest extends Model
{
    protected $table = 'moisture_calibration_requests';

    protected $fillable = [
        'request_id',
        'iot_partner_id',
        'moisture_sensor_calibration_id',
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

    const STATUS_PENDING = 'pending';
    const STATUS_SENT = 'sent';
    const STATUS_CONFIRMED = 'confirmed';
    const STATUS_FAILED = 'failed';
    const STATUS_TIMEOUT = 'timeout';
    const STATUS_CANCELLED = 'cancelled';

    public function iotPartner(): BelongsTo
    {
        return $this->belongsTo(IotPartner::class, 'iot_partner_id');
    }

    public function moistureSensorCalibration(): BelongsTo
    {
        return $this->belongsTo(MoistureSensorCalibration::class, 'moisture_sensor_calibration_id');
    }

    public function getCalibrationOffsetAttribute(): ?float
    {
        return $this->moistureSensorCalibration ? (float) $this->moistureSensorCalibration->calibration_offset : null;
    }

    public function getActionAttribute(): string
    {
        return $this->payload['action'] ?? 'calibrate_moisture';
    }

    public function isPending(): bool
    {
        return in_array($this->status, [self::STATUS_PENDING, self::STATUS_SENT]);
    }

    public function isConfirmed(): bool
    {
        return $this->status === self::STATUS_CONFIRMED;
    }

    public function isFailed(): bool
    {
        return $this->status === self::STATUS_FAILED;
    }

    public function isTimeout(): bool
    {
        return $this->status === self::STATUS_TIMEOUT;
    }

    public function markAsSent(int $timeoutSeconds = 3): void
    {
        $this->update([
            'status' => self::STATUS_SENT,
            'sent_at' => Carbon::now(),
            'timeout_at' => Carbon::now()->addSeconds($timeoutSeconds)
        ]);
    }

    public function markAsConfirmed(array $response = []): void
    {
        $this->update([
            'status' => self::STATUS_CONFIRMED,
            'response' => $response,
            'confirmed_at' => Carbon::now()
        ]);
    }

    public function markAsFailed(?string $errorMessage = null): void
    {
        $this->update([
            'status' => self::STATUS_FAILED,
            'error_message' => $errorMessage
        ]);
    }

    public function markAsTimeout(): void
    {
        $this->update([
            'status' => self::STATUS_TIMEOUT,
            'timeout_at' => Carbon::now()
        ]);
    }

    public function markAsCancelled(): void
    {
        $this->update(['status' => self::STATUS_CANCELLED]);
    }

    public function incrementRetry(): int
    {
        $this->increment('retry_count');
        return $this->retry_count;
    }
}