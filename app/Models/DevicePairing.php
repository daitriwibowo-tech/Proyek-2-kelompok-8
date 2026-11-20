<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Carbon\Carbon;

class DevicePairing extends Model
{
    protected $table = 'device_pairings';

    protected $fillable = [
        'iot_partner_id',
        'bed_dryer_id',
        'pairing_status',
        'is_success'
    ];

    protected $casts = [
        'is_success' => 'boolean'
    ];

    // Status constants
    const STATUS_PENDING = 'pending';
    const STATUS_PAIRED = 'paired';
    const STATUS_UNPAIRED = 'unpaired';
    const STATUS_FAILED = 'failed';

    public function iotPartner(): BelongsTo
    {
        return $this->belongsTo(IotPartner::class);
    }

    public function bedDryer(): BelongsTo
    {
        return $this->belongsTo(BedDryer::class);
    }

    public function moistureDetails(): HasMany
    {
        return $this->hasMany(MoistureDetail::class);
    }

    public function grainTemperatureDetails(): HasMany
    {
        return $this->hasMany(GrainTemperatureDetail::class);
    }

    public function roomTemperatureDetails(): HasMany
    {
        return $this->hasMany(RoomTemperatureDetail::class);
    }

    public function roomHumidityDetails(): HasMany
    {
        return $this->hasMany(RoomHumidityDetail::class);
    }

    public function inletTemperatureDetails(): HasMany
    {
        return $this->hasMany(InletTemperatureDetail::class);
    }

    public function inletHumidityDetails(): HasMany
    {
        return $this->hasMany(InletHumidityDetail::class);
    }

    public function burnerTemperatureDetails(): HasMany
    {
        return $this->inletTemperatureDetails();
    }

    public function agitatorStatusDetails(): HasMany
    {
        return $this->hasMany(AgitatorDetail::class);
    }

    public function agitatorDetails(): HasMany
    {
        return $this->hasMany(AgitatorDetail::class);
    }

    public function blowerDetails(): HasMany
    {
        return $this->hasMany(BlowerDetail::class);
    }

    public function airFlowDetails(): HasMany
    {
        return $this->hasMany(AirFlowDetail::class);
    }

    public function getSensorDataByType($iotTypeId)
    {
        switch ($iotTypeId) {
            case 1:
                return [
                    'moisture' => $this->moistureDetails()->latest()->first(),
                    'grain_temperature' => $this->grainTemperatureDetails()->latest()->first(),
                    'room_temperature' => $this->roomTemperatureDetails()->latest()->first(),
                    'room_humidity' => $this->roomHumidityDetails()->latest()->first(),
                ];
            case 2:
                return [
                    'inlet_temperature' => $this->inletTemperatureDetails()->latest()->first(),
                    'inlet_humidity' => $this->inletHumidityDetails()->latest()->first(),
                    'agitator' => $this->agitatorDetails()->latest()->first(),
                    'blower' => $this->blowerDetails()->latest()->first(),
                    'air_flow' => $this->airFlowDetails()->latest()->first(),
                ];
            default:
                return null;
        }
    }

    public function getLatestSensorData()
    {
        $iotType = $this->iotPartner->iotDevice->iotType ?? null;

        if (!$iotType) {
            return null;
        }

        return $this->getSensorDataByType($iotType->id);
    }

    public function isConfirmedByDevice(): bool
    {
        return $this->pairing_status === self::STATUS_PAIRED && $this->is_success === true;
    }

    public function isPending(): bool
    {
        return $this->is_success === null;
    }

    public function markAsPaired(): void
    {
        $this->update([
            'pairing_status' => self::STATUS_PAIRED,
            'is_success' => true
        ]);
    }

    public function markAsFailed(?string $errorMessage = null): void
    {
        $this->update([
            'is_success' => false
        ]);
    }

    public function getStatusTextAttribute(): string
    {
        if ($this->is_success === null) {
            return $this->pairing_status === self::STATUS_UNPAIRED
                ? 'Menunggu Konfirmasi Device (Unpair)'
                : 'Menunggu Konfirmasi Device (Pair)';
        }

        if ($this->is_success === true) {
            return $this->pairing_status === self::STATUS_UNPAIRED
                ? 'Tidak Berpasang'
                : 'Berpasang';
        }

        return $this->pairing_status === self::STATUS_UNPAIRED
            ? 'Gagal Lepas'
            : 'Gagal Pasang';
    }

    public function getStatusBadgeClassAttribute(): string
    {
        if ($this->is_success === null) {
            return 'bg-yellow-100 text-yellow-800';
        }

        if ($this->is_success === true) {
            return $this->pairing_status === self::STATUS_UNPAIRED
                ? 'bg-gray-100 text-gray-800'
                : 'bg-green-100 text-green-800';
        }

        return 'bg-red-100 text-red-800';
    }

    public function scopeActive($query)
    {
        return $query->where('pairing_status', self::STATUS_PAIRED)->where('is_success', true);
    }

    public function scopeInactive($query)
    {
        return $query->where(function ($q) {
            $q->where('pairing_status', self::STATUS_UNPAIRED)
              ->orWhere('is_success', false);
        });
    }

    public function isActive(): bool
    {
        return $this->pairing_status === self::STATUS_PAIRED && $this->is_success === true && PairedDevice::where('iot_partner_id', $this->iot_partner_id)->where('bed_dryer_id', $this->bed_dryer_id)->exists();
    }

    public function markAsUnpaired(): void
    {
        $this->update([
            'pairing_status' => self::STATUS_UNPAIRED,
            'is_success' => true
        ]);
    }
}
