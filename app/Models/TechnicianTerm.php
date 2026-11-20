<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TechnicianTerm extends Model
{
    protected $table = 'technician_terms';

    protected $fillable = [
        'max_technician_per_client',
        'max_set_per_technician',
    ];
}
