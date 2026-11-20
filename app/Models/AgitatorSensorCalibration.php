<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AgitatorSensorCalibration extends Model
{
    use HasFactory;

    protected $table = 'agitator_sensor_calibrations';

    protected $fillable = [
        'user_id',
        'iot_partner_id',
        'operator_type_id',
        'current_offset',
    ];

    protected $casts = [
        'current_offset' => 'double',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function iotPartner(): BelongsTo
    {
        return $this->belongsTo(IotPartner::class, 'iot_partner_id');
    }

    public function operatorType(): BelongsTo
    {
        return $this->belongsTo(OperationType::class, 'operator_type_id');
    }

    public function operationType(): BelongsTo
    {
        return $this->belongsTo(OperationType::class, 'operator_type_id');
    }
}
