<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OperatorTaskViewer extends Model
{
    protected $table = 'operator_task_viewers';

    protected $fillable = [
        'task_id',
        'client_operator_id',
        'role', // assignee, viewer, supervisor, dll
    ];

    public function task(): BelongsTo
    {
        return $this->belongsTo(OperatorTask::class, 'task_id');
    }

    public function Operators(): BelongsTo
    {
        return $this->belongsTo(Operators::class, 'client_operator_id');
    }
}
