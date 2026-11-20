<?php

namespace App\Models;

use Illuminate\Support\Str;  // ✅ Import Str
use App\Models\Operators;
use Illuminate\Database\Eloquent\Model;

// app/Models/Invitation.php
class Invitation extends Model
{
    // Kolom sesuai tabel: id, client_id, qrcode, status, expired_at
    protected $fillable = ['client_id', 'qrcode', 'status', 'expired_at'];
    protected $casts = ['expired_at' => 'datetime'];

    protected static function boot()
    {
        parent::boot();
        static::creating(function ($inv) {
            // Hanya generate kalau belum diset dari controller
            if (empty($inv->qrcode)) {
                $inv->qrcode = Str::random(64);
            }
            // Masa berlaku QR = 24 jam sejak dibuat
            if (empty($inv->expired_at)) {
                $inv->expired_at = now()->addDay();
            }
            if (empty($inv->status)) {
                $inv->status = 'pending';
            }
        });
    }

    public function client()
    {
        return $this->belongsTo(Client::class, 'client_id');
    }

    public function Operatorss()
    {
        return $this->hasMany(Operators::class, 'invitations_id');
    }

    /**
     * QR masih bisa dipakai bila statusnya pending
     * dan belum melewati masa berlaku (24 jam).
     */
    public function isValid(): bool
    {
        return $this->status === 'pending'
            && $this->expired_at
            && $this->expired_at->isFuture();
    }

    /**
     * Tandai QR sudah dipakai setelah operator berhasil mendaftar.
     * expired_at ditimpa dengan waktu pemakaian sehingga QR langsung
     * tidak valid lagi (sekali pakai).
     */
    public function markAsUsed(): void
    {
        $this->update([
            'status'     => 'used',
            'expired_at' => now(),
        ]);
    }
}
