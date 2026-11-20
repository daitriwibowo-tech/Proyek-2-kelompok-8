<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;

class Operators extends Model
{
    // Tabel di database bernama "operators"
    protected $table = 'operators';

    // Kolom sesuai tabel: id, invitations_id, user_id, status
    protected $fillable = ['invitations_id', 'user_id', 'status'];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function invitation()
    {
        return $this->belongsTo(Invitation::class, 'invitations_id');
    }

    public function client()
    {
        return $this->hasOneThrough(
            Client::class,
            Invitation::class,
            'id',             // Foreign key on invitations table (invitations.id)
            'id',             // Foreign key on clients table (clients.id)
            'invitations_id', // Local key on operators table (operators.invitations_id)
            'client_id'       // Local key on invitations table (invitations.client_id)
        );
    }

    public function operatorTasks()
    {
        return $this->hasMany(OperatorTask::class, 'operator_id');
    }

    /**
     * Operator masih punya akses ke RMU bila statusnya "true".
     */
    public function isActive(): bool
    {
        return $this->status === 'true';
    }

    /**
     * Aktifkan kembali operator di RMU ini.
     */
    public function activate(): void
    {
        $this->update(['status' => 'true']);
    }

    /**
     * Nonaktifkan operator (dipanggil saat pemilik menekan tombol).
     * Setelah ini operator tidak dapat mengakses RMU tersebut.
     */
    public function deactivate(): void
    {
        $this->update(['status' => 'false']);
    }

    /**
     * Scope untuk mengambil hanya operator yang aktif.
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', 'true');
    }
}
