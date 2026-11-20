<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Address extends Model
{
    protected $fillable = [
        'client_id',
        'label',
        'subdistrict_id',
        'subdistrict_name',
        'district_name',
        'city_name',
        'province_name',
        'postal_code',
        'full_address',
        'latitude',
        'longitude',
        'is_default'
    ];

    protected $casts = [
        'latitude' => 'decimal:8',
        'longitude' => 'decimal:8',
        'is_default' => 'boolean',
        'is_active' => 'boolean'
    ];

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function warehouses(): HasMany
    {
        return $this->hasMany(Warehouse::class);
    }

    public function hasActiveDryerSession(): bool
    {
        return $this->warehouses()->whereHas('bedDryers', function($q) {
            $q->whereHas('activeOrFinalizingDryer');
        })->exists();
    }

    protected static function booted()
    {
        static::creating(function ($address) {
            if ($address->is_default) {
                static::where('client_id', $address->client_id)
                    ->update(['is_default' => false]);
            }
        });

        static::updating(function ($address) {
            if ($address->is_default) {
                static::where('client_id', $address->client_id)
                    ->where('id', '!=', $address->id)
                    ->update(['is_default' => false]);
            }

            if ($address->isDirty('is_active') && !$address->is_active) {
                if ($address->hasActiveDryerSession()) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        'is_active' => 'Alamat tidak dapat dinonaktifkan karena terdapat bed dryer di gudang terkait yang sedang melakukan proses pengeringan.'
                    ]);
                }
            }
        });

        static::updated(function ($address) {
            if ($address->wasChanged('is_active') && !$address->is_active) {
                foreach ($address->warehouses as $warehouse) {
                    $warehouse->update(['is_active' => false]);
                }
            }
        });
    }

    public function getFormattedAddressAttribute(): string
    {
        $parts = [$this->full_address];
        
        if ($this->subdistrict_name) {
            $parts[] = $this->subdistrict_name;
        }
        if ($this->district_name) {
            $parts[] = $this->district_name;
        }
        if ($this->city_name) {
            $parts[] = $this->city_name;
        }
        if ($this->province_name) {
            $parts[] = $this->province_name;
        }
        if ($this->postal_code) {
            $parts[] = $this->postal_code;
        }
        
        return implode(', ', $parts);
    }

    public function getShortAddressAttribute(): string
    {
        $label = $this->label ?? 'Alamat';
        $location = $this->subdistrict_name ?? $this->district_name ?? $this->city_name ?? 'Unknown';
        return "{$label}: {$location}";
    }

    public function getFullLocationAttribute(): string
    {
        $parts = [];
        
        if ($this->subdistrict_name) {
            $parts[] = $this->subdistrict_name;
        }
        if ($this->district_name) {
            $parts[] = $this->district_name;
        }
        if ($this->city_name) {
            $parts[] = $this->city_name;
        }
        if ($this->province_name) {
            $parts[] = $this->province_name;
        }
        
        return implode(', ', $parts);
    }

    // Tambahkan method ini di dalam class Address
    public function getFullAddressWithLocationAttribute(): string
    {
        $parts = [$this->full_address];
        
        if ($this->subdistrict_name) {
            $parts[] = $this->subdistrict_name;
        }
        if ($this->district_name) {
            $parts[] = $this->district_name;
        }
        if ($this->city_name) {
            $parts[] = $this->city_name;
        }
        if ($this->province_name) {
            $parts[] = $this->province_name;
        }
        if ($this->postal_code) {
            $parts[] = $this->postal_code;
        }
        
        return implode(', ', $parts);
    }

    public function getLocationSummaryAttribute(): string
    {
        $parts = [];
        
        if ($this->subdistrict_name) {
            $parts[] = $this->subdistrict_name;
        }
        if ($this->district_name) {
            $parts[] = $this->district_name;
        }
        if ($this->city_name) {
            $parts[] = $this->city_name;
        }
        
        return implode(', ', $parts);
    }
    public function orders(): HasMany
    {
        return $this->hasMany(Order::class, 'address_id');
    }
}