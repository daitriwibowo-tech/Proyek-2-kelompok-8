<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class NotificationType extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
    ];

    /**
     * Relasi: Satu tipe notifikasi memiliki banyak notifikasi.
     */
    public function notifications(): HasMany
    {
        return $this->hasMany(Notification::class, 'notification_type_id');
    }
}
