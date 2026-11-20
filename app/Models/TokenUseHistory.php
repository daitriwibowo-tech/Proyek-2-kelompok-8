<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TokenUseHistory extends Model
{
    use HasFactory;

    /**
     * Nama tabel yang terhubung dengan model.
     */
    protected $table = 'token_use_histories';

    /**
     * Kolom-kolom yang dapat diisi secara massal (Mass Assignable).
     */
    protected $fillable = [
        'client_id',
        'dryer_id',
        'token_amount',
        'balance_before',
        'balance_after',
    ];

    /**
     * Relasi ke tabel clients
     */
    public function client()
    {
        return $this->belongsTo(Client::class);
    }

    /**
     * Relasi ke tabel dryers
     */
    public function dryer()
    {
        return $this->belongsTo(Dryer::class);
    }
}