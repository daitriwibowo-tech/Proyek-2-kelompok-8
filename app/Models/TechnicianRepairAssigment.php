<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TechnicianRepairAssigment extends TechnicianRepairAssignment
{
    protected $table = 'technician_repair_assignments';
}
