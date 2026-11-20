<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Warehouse extends Model
{
    protected $fillable = ['address_id', 'name', 'is_active'];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function hasActiveDryerSession(): bool
    {
        return $this->bedDryers()->whereHas('activeOrFinalizingDryer')->exists();
    }

    protected static function booted()
    {
        static::updating(function ($warehouse) {
            if ($warehouse->isDirty('is_active') && !$warehouse->is_active) {
                if ($warehouse->hasActiveDryerSession()) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        'is_active' => 'Gudang tidak dapat dinonaktifkan karena terdapat bed dryer yang sedang melakukan proses pengeringan.'
                    ]);
                }
            }
        });

        static::updated(function ($warehouse) {
            if ($warehouse->wasChanged('is_active') && !$warehouse->is_active) {
                foreach ($warehouse->bedDryers as $bedDryer) {
                    $bedDryer->update(['is_active' => false]);
                }
            }
        });
    }

    public function address(): BelongsTo
    {
        return $this->belongsTo(Address::class);
    }

    public function bedDryers(): HasMany
    {
        return $this->hasMany(BedDryer::class);
    }

    // Helper untuk mendapatkan client melalui address
    public function client()
    {
        return $this->address->client();
    }
    
    // Accessor untuk mendapatkan lokasi lengkap
    public function getFullLocationAttribute(): string
    {
        $address = $this->address;
        $parts = [];
        
        if ($address->subdistrict_name) {
            $parts[] = $address->subdistrict_name;
        }
        if ($address->district_name) {
            $parts[] = $address->district_name;
        }
        if ($address->city_name) {
            $parts[] = $address->city_name;
        }
        if ($address->province_name) {
            $parts[] = $address->province_name;
        }
        
        return implode(', ', $parts);
    }
    
    // Accessor untuk mendapatkan ringkasan lokasi
    public function getLocationSummaryAttribute(): string
    {
        $address = $this->address;
        
        if ($address->city_name && $address->province_name) {
            return "{$address->city_name}, {$address->province_name}";
        } elseif ($address->city_name) {
            return $address->city_name;
        } elseif ($address->province_name) {
            return $address->province_name;
        }
        
        return 'Lokasi tidak tersedia';
    }
}