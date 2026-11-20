<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Order extends Model
{
    use HasFactory;

    // ===== STATUS CONSTANTS =====
    const STATUS_PENDING = 'pending';
    const STATUS_PAID = 'paid';
    const STATUS_MENUNGGU = 'Menunggu';
    const STATUS_DIPROSES = 'Diproses';
    const STATUS_DIKIRIM = 'Dikirim';
    const STATUS_SELESAI = 'Selesai';
    const STATUS_DIBATALKAN = 'Dibatalkan';

    /**
     * Kolom-kolom yang dapat diisi secara massal (Mass Assignable).
     */
    protected $fillable = [
        'order_number',
        'client_id',
        'total_shipping_costs', // Berubah dari shipping_costs
        'total_price',
        'installation_date',    // Tambahan baru
        'courier',              // Tambahan baru
        'status',
        'payment_method',
        'notes',
        'paid_at',
    ];

    /**
     * Casts untuk tipe data tertentu
     */
    protected $casts = [
        'paid_at' => 'datetime',
        'installation_date' => 'date', // Cast menjadi instance Carbon/tanggal
    ];

    public function client()
    {
        return $this->belongsTo(Client::class, 'client_id');
    }

    public function orderDetails()
    {
        return $this->hasMany(OrderDetail::class);
    }

    public function address()
    {
        return $this->hasOneThrough(
            Address::class,
            OrderDetail::class,
            'order_id',
            'id',
            'id',
            'address_id'
        );
    }

    /**
     * Accessor untuk mendapatkan alamat pengiriman/pemasangan dari orderDetails atau relasi address
     */
    public function getAddressAttribute()
    {
        if ($this->relationLoaded('address')) {
            return $this->getRelationValue('address');
        }
        return $this->orderDetails->first()?->address ?? null;
    }

    public function iotPackageItems()
    {
        return $this->hasMany(OrderIotPackageItem::class);
    }

    public function tokenPackageItems()
    {
        return $this->hasMany(OrderTokenPackageItem::class);
    }

    public function productItems()
    {
        return $this->hasMany(OrderProductItem::class);
    }

    /**
     * Get all installation schedules for this order.
     */
    public function installationSchedules(): HasMany
    {
        return $this->hasMany(InstallationSchedule::class, 'order_id');
    }

    public function installationScheduleDetails(): HasMany
    {
        return $this->hasMany(InstallationScheduleDetail::class, 'order_id')->orderBy('day_number', 'asc');
    }

    /**
     * Get the latest installation schedule for this order.
     */
    public function latestInstallationSchedule(): HasOne
    {
        return $this->hasOne(InstallationSchedule::class, 'order_id')->latestOfMany();
    }

    /**
     * Get the active installation schedule for this order.
     */
    public function activeInstallationSchedule(): HasOne
    {
        return $this->hasOne(InstallationSchedule::class, 'order_id')
            ->whereIn('status', ['SCHEDULED', 'IN_PROGRESS', 'ON_THE_WAY', 'ARRIVED', 'INSTALLING']);
    }

    /**
     * Scope untuk status paid
     */
    public function scopePaid($query)
    {
        return $query->where('status', self::STATUS_PAID);
    }

    /**
     * Cek apakah order sudah paid
     */
    public function isPaid(): bool
    {
        return $this->status === self::STATUS_PAID;
    }
}