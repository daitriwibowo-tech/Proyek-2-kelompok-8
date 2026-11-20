<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Laravel\Sanctum\HasApiTokens;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Contracts\Auth\MustVerifyEmail;

class User extends Authenticatable implements MustVerifyEmail
{
    use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'username',
        'email',
        'phone_number',
        'password',
        'google_id',
        'role_id',
        'profile_picture',
        'email_verified_at',
        'is_suspended',
    ];
    protected $hidden = [
        'password', 'remember_token',
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
        'is_suspended' => 'boolean',
    ];

    /**
     * Relasi ke Role
     */
    protected $appends = [
        'profile_picture_url',
        'is_approved',
        'role_name',
    ];

    public function role()
    {
        return $this->belongsTo(Role::class);
    }

    /**
     * Relasi ke Orders melalui Client
     * PERBAIKAN: Gunakan hasManyThrough dengan benar
     */
    public function orders()
    {
        return $this->hasManyThrough(
            Order::class,
            Client::class,
            'user_id', // Foreign key on clients table
            'client_id', // Foreign key on orders table
            'id', // Local key on users table
            'id' // Local key on clients table
        );
    }

    /**
     * Cek apakah user memiliki order dengan status paid
     */
    public function hasCompletedPurchase()
    {
        return $this->orders()->where('status', 'paid')->exists();
    }

    /**
     * 🔥 RELASI KE CLIENT
     */
    public function client()
    {
        return $this->hasOne(Client::class, 'user_id');
    }

    public function technician(): HasOne
    {
        return $this->hasOne(Technician::class, 'user_id');
    }

    public function operator(): HasOne
    {
        return $this->hasOne(Operators::class, 'user_id');
    }

    public function getIsApprovedAttribute(): bool
    {
        if ($this->isTeknisi()) {
            return $this->technician ? (bool)$this->technician->is_approved : false;
        }
        return true;
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(TechnicianAssignment::class, 'technician_id');
    }

    public function events(): HasMany
    {
        return $this->hasMany(InstallationEvent::class, 'technician_id');
    }

    public function photos(): HasMany
    {
        return $this->hasMany(InstallationPhoto::class, 'technician_id');
    }

    public function approvedReschedules(): HasMany
    {
        return $this->hasMany(RescheduleRequest::class, 'approved_by');
    }

    public function statusHistories(): HasMany
    {
        return $this->hasMany(ScheduleHistory::class, 'changed_by');
    }

    // ========== HELPER METHODS UNTUK CEK ROLE ==========

    /**
     * Cek apakah user memiliki akses ke admin panel (Super Admin atau Admin)
     */
    public function hasAdminAccess(): bool
    {
        return $this->isAdmin();
    }

    public function scopeAdmins($query)
    {
        return $query->whereHas('role', function ($q) {
            $q->whereIn('role_name', ['admin', 'super admin', 'super_admin', 'superadmin', 'administrator']);
        });
    }

    public function isAdmin(): bool
    {
        return $this->role && in_array(strtolower($this->role->role_name), ['admin', 'superadmin', 'super admin', 'super_admin', 'administrator']);
    }

    public function isSuperAdmin(): bool
    {
        // Case-insensitive, support berbagai format penulisan
        $roleName = strtolower($this->role?->role_name ?? '');
        return in_array($roleName, ['super admin', 'super_admin', 'superadmin']);
    }

    public function isTechnician(): bool
    {
        return $this->role && $this->role->role_name === 'technician';
    }

    public function isTeknisi(): bool
    {
        return $this->role && in_array(strtolower($this->role->role_name), ['teknisi', 'technician']);
    }

    public function isClient(): bool
    {
        return $this->role && $this->role->role_name === 'client';
    }

    public function isOperator(): bool
    {
        // Perbaiki bug: sebelumnya ada dua return, satukan menjadi satu pengecekan yang benar
        return $this->role && in_array(strtolower($this->role->role_name), ['operator', 'klien', 'client', 'user']);
    }

    public function hasRole(string $role): bool
    {
        return $this->role && $this->role->role_name === $role;
    }

    public function moistureSensorCalibrations()
    {
        return $this->hasMany(MoistureSensorCalibration::class, 'user_id');
    }

    // Get role name attribute (accessor)
    public function getRoleNameAttribute(): string
    {
        return $this->role?->role_name ?? 'unknown';
    }

    /**
     * Mendapatkan URL foto profil
     */
    public function getProfilePictureUrlAttribute()
    {
        if ($this->profile_picture) {
            return asset('storage/profile_pictures/' . $this->profile_picture);
        }
        return 'https://ui-avatars.com/api/?name=' . urlencode($this->name) . '&color=2a6e3f&background=e9f5eb';
    }

    /**
     * Relasi ke Notifikasi
     */
    public function installations(): HasMany
    {
        return $this->hasMany(InstallationSchedule::class, 'assigned_to_user_id');
    }

    public function changedSchedules(): HasMany
    {
        return $this->hasMany(ScheduleHistory::class, 'changed_by_user_id');
    }

    public function notifications()
    {
        return $this->hasMany(Notification::class);
    }

    /**
     * Relasi ke Device Token
     */
    public function deviceTokens()
    {
        return $this->hasMany(DeviceToken::class);
    }

    /**
     * Custom URL notification untuk reset password Web Client
     */
    public function sendPasswordResetNotification($token)
    {
        $url = url('/reset-password/' . $token . '?email=' . urlencode($this->email));

        $notification = new \Illuminate\Auth\Notifications\ResetPassword($token);
        $notification->createUrlUsing(function ($user, $token) use ($url) {
            return $url;
        });

        $this->notify($notification);
    }

    /**
     * Fallback to support $user->user syntax (returning $this)
     * so that existing code referencing $assignment->technician->user->name doesn't break
     * when technician relationship is changed from Technician model to User model.
     */
    public function getUserAttribute()
    {
        return $this;
    }
}