<?php

namespace App\Observers;

use App\Events\DryerSensorUpdated;
use App\Models\DryerDetail;
use App\Models\Dryer;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

/**
 * Dipanggil otomatis setiap kali DryerDetail disimpan oleh MQTT subscriber.
 * Tidak mengubah service MQTT apapun.
 */
class DryerDetailObserver
{
    public function saved(DryerDetail $detail): void
    {
        $dryer = Dryer::find($detail->dryer_id);

        if (!$dryer || $dryer->status !== 'ongoing') {
            return;
        }

        $remainingSeconds = $this->calcRemainingSeconds($dryer, $detail);

        $sensorData = [
            'moisture'           => $detail->moisture_avg,
            'grain_temperature'  => $detail->grain_temperature_avg,
            'room_temperature'   => $detail->room_temperature_avg,
            'humidity'           => $detail->humidity_avg,
            'burner_temperature' => $detail->burner_temperature_avg,
            'agitator_status'    => $detail->agitator_status_avg ?? null,
            'remaining_seconds'  => $remainingSeconds,
        ];

        try {
            broadcast(new DryerSensorUpdated($dryer, $sensorData));
            Log::info('📡 DryerSensorUpdated broadcast', [
                'dryer_id' => $dryer->id,
                'moisture' => $detail->moisture_avg,
            ]);
        } catch (\Exception $e) {
            Log::error('❌ DryerSensorUpdated broadcast failed: ' . $e->getMessage());
        }
    }

    private function calcRemainingSeconds(Dryer $dryer, DryerDetail $latestData): ?int
    {
        if ($latestData->moisture_avg === null) return null;

        $currentMoisture = (float) $latestData->moisture_avg;
        $targetMoisture  = (float) ($dryer->target_moisture ?? 5);

        if ($currentMoisture <= $targetMoisture) return 0;

        $firstRecord = $dryer->dryerDetails()
            ->oldest('date')->oldest('time')->first();

        if (!$firstRecord || $firstRecord->moisture_avg === null) return null;

        try {
            $startTime = Carbon::parse(
                ($firstRecord->date instanceof Carbon
                    ? $firstRecord->date->format('Y-m-d')
                    : $firstRecord->date)
                    . ' ' .
                    ($firstRecord->time instanceof Carbon
                        ? $firstRecord->time->format('H:i:s')
                        : $firstRecord->time)
            );
            $currentTime = Carbon::parse(
                ($latestData->date instanceof Carbon
                    ? $latestData->date->format('Y-m-d')
                    : $latestData->date)
                    . ' ' .
                    ($latestData->time instanceof Carbon
                        ? $latestData->time->format('H:i:s')
                        : $latestData->time)
            );
        } catch (\Exception $e) {
            return null;
        }

        $hoursElapsed    = $startTime->diffInMinutes($currentTime) / 60;
        $moistureDropped = (float) $firstRecord->moisture_avg - $currentMoisture;

        if ($hoursElapsed <= 0 || $moistureDropped <= 0) return null;

        $ratePerHour = $moistureDropped / $hoursElapsed;
        $seconds     = (int) round(($currentMoisture - $targetMoisture) / $ratePerHour * 3600);

        return max(0, $seconds);
    }
}
