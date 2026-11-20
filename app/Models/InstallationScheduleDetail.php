<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class InstallationScheduleDetail extends Model
{
    use HasFactory;

    protected $table = 'installation_schedule_details';

    protected $fillable = [
        'installation_schedule_id',
        'order_id',
        'address_id',
        'day_number',
        'scheduled_date',
        'installed_quantity',
        'spr_quantity',
        'spha_quantity',
        'status',
        'notes',
    ];

    protected $casts = [
        'scheduled_date' => 'date',
    ];

    public function installationSchedule(): BelongsTo
    {
        return $this->belongsTo(InstallationSchedule::class, 'installation_schedule_id');
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class, 'order_id');
    }

    public function address(): BelongsTo
    {
        return $this->belongsTo(Address::class, 'address_id');
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(TechnicianInstallationAssignment::class, 'installation_schedule_detail_id');
    }

    public static function getBookedSetsForDate($dateStr): int
    {
        $bookedFromDetails = (int) self::whereDate('scheduled_date', $dateStr)
            ->whereNotIn('status', ['FAILED', 'CANCELLED', 'Dibatalkan', 'COMPLETED', 'Selesai', 'completed'])
            ->whereHas('order', function ($q) {
                $q->whereNotIn('status', ['Dibatalkan', 'cancelled', 'Selesai', 'completed']);
            })
            ->whereHas('installationSchedule', function ($q) {
                $q->whereNotIn('status', ['FAILED', 'CANCELLED', 'Dibatalkan', 'COMPLETED', 'Selesai', 'completed']);
            })
            ->sum('installed_quantity');

        if ($bookedFromDetails > 0) {
            return $bookedFromDetails;
        }

        // Fallback to installation_schedules table for legacy single-row records
        $legacySchedules = InstallationSchedule::whereDate('scheduled_date', $dateStr)
            ->whereNotIn('status', ['FAILED', 'CANCELLED', 'Dibatalkan', 'COMPLETED', 'Selesai', 'completed'])
            ->whereHas('order', function ($q) {
                $q->whereNotIn('status', ['Dibatalkan', 'cancelled', 'Selesai', 'completed']);
            })
            ->doesntHave('details')
            ->get();

        $totalLegacy = 0;
        foreach ($legacySchedules as $sch) {
            $totalLegacy += $sch->schedule_device_count;
        }

        return $totalLegacy;
    }
}
