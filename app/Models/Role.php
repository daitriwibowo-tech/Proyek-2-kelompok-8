<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Role extends Model
{
    protected $fillable = ['role_name'];

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    // Helper methods
    public function isAdmin(): bool
    {
        return $this->role_name === 'admin';
    }

    public function isSuperAdmin(): bool
    {
        return $this->role_name === 'super admin';
    }

    public function isTechnician(): bool
    {
        return $this->role_name === 'technician';
    }

    public function isClient(): bool
    {
        return $this->role_name === 'client';
    }

    public function isOperator(): bool
    {
        return $this->role_name === 'operator';
    }
}