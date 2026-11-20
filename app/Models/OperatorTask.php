<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OperatorTask extends Model
{
    // Kolom sesuai tabel: id, bed_dryer_id, operator_id
    protected $fillable = [
        'client_id',
        'operator_id',
        'bed_dryer_id',
        'status',
        'notes',
        'started_at',
        'completed_at',
    ];

    public function operator()
    {
        return $this->belongsTo(Operators::class, 'operator_id');
    }

    public function bedDryer()
    {
        return $this->belongsTo(BedDryer::class, 'bed_dryer_id');
    }

    public function viewers()
    {
        return $this->hasMany(OperatorTaskViewer::class, 'task_id');
    }
}
