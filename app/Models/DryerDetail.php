<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Carbon\Carbon;

class DryerDetail extends Model
{
    protected $table = 'dryer_details';
    
    protected $fillable = [
        'dryer_id',
        'inlet_temperature_avg',
        'inlet_humidity_avg',
        'or_agitator_status',
        'or_blower_status',
        'air_flow_avg',
        'moisture_avg',
        'grain_temperature_avg',
        'room_temperature_avg',
        'room_humidity_avg',
        'duration',
        'date',
        'time'
    ];
    
    protected $casts = [
        'inlet_temperature_avg' => 'decimal:2',
        'inlet_humidity_avg' => 'decimal:2',
        'air_flow_avg' => 'decimal:2',
        'moisture_avg' => 'decimal:2',
        'grain_temperature_avg' => 'decimal:2',
        'room_temperature_avg' => 'decimal:2',
        'room_humidity_avg' => 'decimal:2',
        'or_agitator_status' => 'boolean',
        'or_blower_status' => 'boolean',
        'duration' => 'integer',
        'date' => 'date',
        'time' => 'datetime:H:i:s'
    ];
    
    public function dryer(): BelongsTo
    {
        return $this->belongsTo(Dryer::class);
    }

    public function dryerDetailEstimation(): HasOne
    {
        return $this->hasOne(DryerDetailEstimation::class);
    }

    public function getInletTemperatureValueAttribute()
    {
        return $this->inlet_temperature_avg;
    }

    public function getInletHumidityValueAttribute()
    {
        return $this->inlet_humidity_avg;
    }

    public function getAgitatorStatusAttribute()
    {
        return $this->or_agitator_status;
    }

    public function getAgitatorStatusAvgAttribute()
    {
        return $this->or_agitator_status;
    }

    public function getBlowerStatusAttribute()
    {
        return $this->or_blower_status;
    }
}