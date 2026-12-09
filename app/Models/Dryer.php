<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Carbon\Carbon;

class Dryer extends Model
{
    use HasFactory;

    protected $table = 'dryers';

    protected $fillable = [
        'bed_dryer_id',
        'target_moisture',
        'initial_moisture_ar',
        'pic_start',
        'start_date',
        'start_time',
        'initial_weight',
        'grain_length',
        'end_date',
        'end_time',
        'final_weight',
        'final_moisture_ar',
        'pic_end',
        'model_id',
        'actual_duration',
        'avg_estimated_duration',
        'status',
        'use_token'
    ];

    protected $casts = [
        'target_moisture' => 'decimal:2',
        'initial_moisture_ar' => 'decimal:2',
        'initial_weight' => 'decimal:2',
        'grain_length' => 'decimal:4',
        'final_weight' => 'decimal:2',
        'final_moisture_ar' => 'decimal:2',
        'actual_duration' => 'integer',
        'avg_estimated_duration' => 'integer',
        'start_date' => 'date',
        'end_date' => 'date',
        'start_time' => 'datetime:H:i:s',
        'end_time' => 'datetime:H:i:s',
        'use_token' => 'boolean'
    ];

    public function setActualDurationAttribute($value)
    {
        $this->attributes['actual_duration'] = $value !== null ? (int) round((float) $value) : null;
    }

    public function setAvgEstimatedDurationAttribute($value)
    {
        $this->attributes['avg_estimated_duration'] = $value !== null ? (int) round((float) $value) : null;
    }

    // Status constants
    const STATUS_PENDING = 'pending';
    const STATUS_ONGOING = 'on going';
    const STATUS_COMPLETE = 'complete';
    const STATUS_ON_FINALIZATION = 'on_finalization';

    // All statuses
    public static $statuses = [
        self::STATUS_PENDING,
        self::STATUS_ONGOING,
        self::STATUS_COMPLETE,
        self::STATUS_ON_FINALIZATION,
    ];

    public function picStartUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pic_start');
    }

    public function picEndUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pic_end');
    }

    /**
     * Relationships
     */
    public function bedDryer(): BelongsTo
    {
        return $this->belongsTo(BedDryer::class);
    }

    /**
     * Relationship to grain types (many-to-many)
     */
    public function grainTypes(): BelongsToMany
    {
        return $this->belongsToMany(GrainType::class, 'dryer_grain_types')
                    ->withPivot('weight_composition', 'percent_composition')
                    ->withTimestamps();
    }

    public function mlModel(): BelongsTo
    {
        return $this->belongsTo(MLModel::class, 'model_id');
    }

    public function dryerDetails(): HasMany
    {
        return $this->hasMany(DryerDetail::class);
    }

    public function dryerDetailEstimations(): HasMany
    {
        return $this->hasMany(DryerDetailEstimation::class);
    }

    public function latestDetail(): HasOne
    {
        return $this->hasOne(DryerDetail::class)->latest('date')->latest('time');
    }

    public function dryerDeviceTargets(): HasMany
    {
        return $this->hasMany(DryerDeviceTarget::class);
    }

    public function dryerDeviceTargetRequests(): HasMany
    {
        return $this->hasMany(DryerDeviceTargetRequest::class);
    }

    public function moistureCalibrations(): HasMany
    {
        return $this->hasMany(MoistureSensorCalibration::class, 'dryer_id');
    }

    public function hasAllTargetsConfirmed(): bool
    {
        $targets = $this->dryerDeviceTargets;
        if ($targets->isEmpty()) {
            return false;
        }
        
        foreach ($targets as $target) {
            if (!$target->isConfirmed()) {
                return false;
            }
        }
        
        return true;
    }
    // Scope untuk active dryers
    public function scopeActive($query)
    {
        return $query->where('status', self::STATUS_ONGOING);
    }

    // Get duration in minutes
    public function getDurationMinutesAttribute()
    {
        if (!$this->end_date || !$this->end_time) {
            return null;
        }
        
        $start = Carbon::parse($this->start_date->format('Y-m-d') . ' ' . $this->start_time->format('H:i:s'));
        $end = Carbon::parse($this->end_date->format('Y-m-d') . ' ' . $this->end_time->format('H:i:s'));
        
        return $start->diffInMinutes($end);
    }

    /**
     * Get grain types as comma-separated string for display
     */
    public function getGrainTypesListAttribute(): string
    {
        return $this->grainTypes->pluck('name')->implode(', ');
    }

    /**
     * Get grain types IDs as array for form
     */
    public function getGrainTypeIdsAttribute(): array
    {
        return $this->grainTypes->pluck('id')->toArray();
    }

    /**
     * Apply date & time constraints of this dryer session to a sensor data query.
     */
    public function applyDateConstraintsToQuery($query)
    {
        if (!$this->start_date || !$this->start_time) {
            return $query;
        }

        $startDate = $this->start_date instanceof Carbon ? $this->start_date : Carbon::parse($this->start_date);
        $startTime = $this->start_time instanceof Carbon ? $this->start_time : Carbon::parse($this->start_time);

        $startDateStr = $startDate->format('Y-m-d');
        $startTimeStr = $startTime->format('H:i:s');
        $startDateTimeStr = $startDateStr . ' ' . $startTimeStr;

        $query->where(function ($q) use ($startDateStr, $startDateTimeStr) {
            $q->where('date', '>', $startDateStr)
              ->orWhere(function ($sub) use ($startDateStr, $startDateTimeStr) {
                  $sub->where('date', $startDateStr)
                      ->where('time', '>=', $startDateTimeStr);
              });
        });

        if ($this->end_date && $this->end_time) {
            $endDate = $this->end_date instanceof Carbon ? $this->end_date : Carbon::parse($this->end_date);
            $endTime = $this->end_time instanceof Carbon ? $this->end_time : Carbon::parse($this->end_time);

            $endDateStr = $endDate->format('Y-m-d');
            $endTimeStr = $endTime->format('H:i:s');

            $query->where(function ($q) use ($endDateStr, $endTimeStr) {
                $q->where('date', '<', $endDateStr)
                  ->orWhere(function ($sub) use ($endDateStr, $endTimeStr) {
                      $sub->where('date', $endDateStr)
                          ->where('time', '<=', $endTimeStr);
                  });
            });
        }

        return $query;
    }

    /**
     * Resolve all DevicePairing models associated with this specific drying session.
     * Guarantees history and reports show the exact devices paired/used during
     * this drying session, even if devices were later unpaired or new devices paired.
     */
    public function getDevicePairings()
    {
        // 1. Devices explicitly snapshot-linked in dryer_device_targets
        $targetPartnerIds = $this->dryerDeviceTargets()->pluck('iot_partner_id')->filter()->toArray();

        // 2. DevicePairing IDs from sensor details recorded during this session's time window for THIS bed_dryer_id
        $sensorPairingIds = [];
        $detailModels = [
            MoistureDetail::class,
            GrainTemperatureDetail::class,
            RoomTemperatureDetail::class,
            InletTemperatureDetail::class,
            RoomHumidityDetail::class,
            AgitatorStatusDetail::class,
            BlowerDetail::class,
            AirFlowDetail::class,
        ];

        foreach ($detailModels as $modelClass) {
            if (class_exists($modelClass)) {
                $query = $modelClass::query()
                    ->whereHas('devicePairing', function ($q) {
                        $q->where('bed_dryer_id', $this->bed_dryer_id);
                    });
                $this->applyDateConstraintsToQuery($query);
                $ids = $query->distinct()->pluck('device_pairing_id')->filter()->toArray();
                if (!empty($ids)) {
                    $sensorPairingIds = array_merge($sensorPairingIds, $ids);
                }
            }
        }
        $sensorPairingIds = array_unique(array_filter($sensorPairingIds));

        // 3. DevicePairing IDs active on bed_dryer_id during session window
        $timeWindowPairingIds = [];
        if ($this->bed_dryer_id && $this->start_date && $this->start_time) {
            $startDate = $this->start_date instanceof Carbon ? $this->start_date : Carbon::parse($this->start_date);
            $startTime = $this->start_time instanceof Carbon ? $this->start_time : Carbon::parse($this->start_time);
            $startStr = $startDate->format('Y-m-d') . ' ' . $startTime->format('H:i:s');

            $endStr = null;
            if ($this->end_date && $this->end_time) {
                $endDate = $this->end_date instanceof Carbon ? $this->end_date : Carbon::parse($this->end_date);
                $endTime = $this->end_time instanceof Carbon ? $this->end_time : Carbon::parse($this->end_time);
                $endStr = $endDate->format('Y-m-d') . ' ' . $endTime->format('H:i:s');
            }

            $query = DevicePairing::where('bed_dryer_id', $this->bed_dryer_id)
                ->where('created_at', '<=', $endStr ?: now()->toDateTimeString());

            $query->where(function ($q) use ($startStr) {
                $q->where('pairing_status', DevicePairing::STATUS_PAIRED)
                  ->orWhere('updated_at', '>=', $startStr);
            });

            $timeWindowPairingIds = $query->pluck('id')->toArray();
        }

        $allPairingIds = array_unique(array_merge($sensorPairingIds, $timeWindowPairingIds));

        $pairingsQuery = DevicePairing::where('bed_dryer_id', $this->bed_dryer_id)
            ->with(['iotPartner.iotDevice.iotType', 'bedDryer']);

        if (!empty($allPairingIds) || !empty($targetPartnerIds)) {
            $pairingsQuery->where(function ($q) use ($allPairingIds, $targetPartnerIds) {
                if (!empty($allPairingIds)) {
                    $q->whereIn('id', $allPairingIds);
                }
                if (!empty($targetPartnerIds)) {
                    $q->orWhere(function ($sub) use ($targetPartnerIds) {
                        $sub->where('bed_dryer_id', $this->bed_dryer_id)
                            ->whereIn('iot_partner_id', $targetPartnerIds);
                    });
                }
            });

            $resolvedPairings = $pairingsQuery->get();
            if ($resolvedPairings->isNotEmpty()) {
                return $resolvedPairings;
            }
        }

        // Fallback to active or all pairings on bed dryer if no history available
        if ($this->bed_dryer_id) {
            $active = DevicePairing::where('bed_dryer_id', $this->bed_dryer_id)
                ->where('pairing_status', DevicePairing::STATUS_PAIRED)
                ->with(['iotPartner.iotDevice.iotType', 'bedDryer'])
                ->get();
            if ($active->isNotEmpty()) {
                return $active;
            }
            return DevicePairing::where('bed_dryer_id', $this->bed_dryer_id)
                ->with(['iotPartner.iotDevice.iotType', 'bedDryer'])
                ->get();
        }

        return collect();
    }
}