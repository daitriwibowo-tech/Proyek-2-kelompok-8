<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Validation\ValidationException;

class BedDryer extends Model
{
    protected $fillable = ['warehouse_id', 'name', 'length', 'width', 'height', 'is_active'];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    protected $attributes = [
        'name' => null,
    ];

    // Boot method untuk validasi
    protected static function boot()
    {
        parent::boot();

        static::creating(function ($bedDryer) {
            if (empty($bedDryer->name)) {
                throw ValidationException::withMessages([
                    'name' => 'Nama Bed Dryer wajib diisi.'
                ]);
            }
            $bedDryer->validateUniqueName();
        });

        static::updating(function ($bedDryer) {
            if (empty($bedDryer->name)) {
                throw ValidationException::withMessages([
                    'name' => 'Nama Bed Dryer wajib diisi.'
                ]);
            }
            $bedDryer->validateUniqueName();

            if ($bedDryer->isDirty('is_active') && !$bedDryer->is_active) {
                if ($bedDryer->hasActiveDryerSession()) {
                    throw ValidationException::withMessages([
                        'is_active' => 'Bed Dryer "' . $bedDryer->name . '" tidak dapat dinonaktifkan karena sedang melakukan proses pengeringan.'
                    ]);
                }
            }
        });
    }

    public function hasActiveDryerSession(): bool
    {
        return $this->activeOrFinalizingDryer()->exists();
    }

    public function validateUniqueName()
    {
        $exists = self::where('warehouse_id', $this->warehouse_id)
            ->where('name', $this->name)
            ->where('id', '!=', $this->id ?? 0)
            ->exists();

        if ($exists) {
            throw ValidationException::withMessages([
                'name' => 'Nama Bed Dryer "' . $this->name . '" sudah digunakan di warehouse ini. Silakan pilih nama lain.'
            ]);
        }
    }

    public function warehouse()
    {
        return $this->belongsTo(Warehouse::class);
    }

    // Direct relation to active paired devices table
    public function pairedDevices(): HasMany
    {
        return $this->hasMany(PairedDevice::class, 'bed_dryer_id');
    }

    // SEMUA device pairings (termasuk yang UNPAIRED)
    public function devicePairings()
    {
        return $this->hasMany(DevicePairing::class);
    }

    // HANYA device pairing yang AKTIF (PAIRED)
    public function activeDevicePairings()
    {
        return $this->hasMany(PairedDevice::class, 'bed_dryer_id')
            ->whereHas('iotPartner');
    }

    // Cek apakah ada device pairing AKTIF
    public function hasActiveDevicePaired()
    {
        return $this->pairedDevices()->exists();
    }

    // Dapatkan pairing AKTIF terbaru
    public function getCurrentActiveDevicePairing()
    {
        return $this->activeDevicePairings()->latest()->first();
    }

    // Dapatkan semua pairing termasuk history
    public function getAllDevicePairings()
    {
        return $this->devicePairings()->latest()->get();
    }

    // Dapatkan device yang AKTIF terpasang
    public function getActivePairedDevice()
    {
        $pairing = $this->getCurrentActiveDevicePairing();
        if ($pairing) {
            return $pairing->iotPartner->iotDevice ?? null;
        }
        return null;
    }

    // Dapatkan semua device yang pernah terpasang (history)
    public function getAllPairedDevices()
    {
        return $this->devicePairings()
            ->with(['iotPartner.iotDevice.iotType'])
            ->get()
            ->map(function($pairing) {
                return [
                    'pairing' => $pairing,
                    'device' => $pairing->iotPartner->iotDevice ?? null,
                    'status' => $pairing->pairing_status,
                    'paired_at' => $pairing->created_at,
                    'unpaired_at' => $pairing->pairing_status === DevicePairing::STATUS_UNPAIRED 
                        ? $pairing->updated_at 
                        : null
                ];
            });
    }

    // Cek apakah bed dryer memiliki riwayat dryer (pernah digunakan)
    public function hasDryerHistory()
    {
        return $this->dryers()->exists();
    }

    // Method-method lain yang sudah ada (tetap dipertahankan)
    public function iotPartners()
    {
        return $this->hasManyThrough(IotPartner::class, DevicePairing::class, 'bed_dryer_id', 'id', 'id', 'iot_partner_id');
    }

    // DEPRECATED: Gunakan getCurrentActiveDevicePairing
    public function getCurrentDevicePairing()
    {
        return $this->getCurrentActiveDevicePairing();
    }

    // DEPRECATED: Gunakan hasActiveDevicePaired
    public function hasDevicePaired()
    {
        return $this->hasActiveDevicePaired();
    }

    // DEPRECATED: Gunakan getActivePairedDevice
    public function getPairedDevice()
    {
        return $this->getActivePairedDevice();
    }

    public function getClient()
    {
        return $this->warehouse->address->client ?? null;
    }

    public function isOwnedBy($clientId)
    {
        return $this->warehouse->address->client_id == $clientId;
    }

    public function dryers(): HasMany
    {
        return $this->hasMany(Dryer::class);
    }

    public function activeDryer(): HasOne
    {
        return $this->hasOne(Dryer::class)->whereIn('status', [Dryer::STATUS_ONGOING, Dryer::STATUS_PENDING]);
    }

    public function pendingFinalizationDryer(): HasOne
    {
        return $this->hasOne(Dryer::class)->where('status', Dryer::STATUS_ON_FINALIZATION);
    }

    public function activeOrFinalizingDryer(): HasOne
    {
        return $this->hasOne(Dryer::class)->whereIn('status', [Dryer::STATUS_ONGOING, Dryer::STATUS_ON_FINALIZATION]);
    }

    public function latestDryer(): HasOne
    {
        return $this->hasOne(Dryer::class)->latest();
    }

    public function devicePairing()
    {
        return $this->hasOne(DevicePairing::class)->latest();
    }

    public function getActiveDryer()
    {
        return $this->activeDryer;
    }

    // Accessor untuk menampilkan nama
    public function getDisplayNameAttribute()
    {
        return $this->name;
    }

    public function isDrying(): bool
    {
        $activeDryer = $this->activeDryer;
        return $activeDryer !== null && $activeDryer->status === Dryer::STATUS_ONGOING;
    }
}