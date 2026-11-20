<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Client extends Model
{
    use HasFactory;

    protected $table = 'clients';
    protected $fillable = [
        'user_id', 'rmu_name'
    ];
    protected $appends = [
        'name_instasi'
    ];

    public function getNameInstasiAttribute()
    {
        return $this->rmu_name;
    }

    public function setNameInstasiAttribute($value)
    {
        $this->attributes['rmu_name'] = $value;
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class, 'client_id');
    }

    public function addresses(): HasMany
    {
        return $this->hasMany(Address::class);
    }

    public function getDefaultAddress()
    {
        return $this->addresses()->where('is_default', true)->first();
    }

    public function iotPartners()
    {
        return $this->hasMany(IotPartner::class);
    }

    public function devices()
    {
        return $this->hasManyThrough(IotDevice::class, IotPartner::class);
    }

    // Relasi ke token balance
    public function tokenBalance(): HasOne
    {
        return $this->hasOne(TokenBalance::class);
    }

    // Helper untuk mendapatkan token balance
    public function getTokenBalance(): int
    {
        return $this->tokenBalance ? $this->tokenBalance->balance : 0;
    }

    public function getDefaultMLModel()
    {
        return MLModel::getDefaultForClient($this->id);
    }

    public function invitations()
    {
        return $this->hasMany(Invitation::class);
    }

    public function operators()
    {
        return $this->hasMany(Operators::class);
    }
}
