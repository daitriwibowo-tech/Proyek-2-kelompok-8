<?php

namespace App\Http\Controllers\Iot\Operator;

use App\Http\Controllers\Controller;
use App\Models\Dryer;
use App\Models\BedDryer;
use App\Models\GrainType;
use App\Models\IotPartner;
use Illuminate\Http\Request;
use Carbon\Carbon;

class OperatorController extends Controller
{
    public function dashboard()
    {
        // Active drying processes
        $activeDryers = Dryer::where('status', Dryer::STATUS_ONGOING)
            ->with(['bedDryer.warehouse', 'grainTypes', 'latestDetail'])
            ->latest()
            ->get();

        $activeList = [];
        foreach ($activeDryers as $dryer) {
            $latestDetail = $dryer->latestDetail;
            $currentMoisture = $latestDetail ? $latestDetail->moisture_avg : null;
            $currentTemp = $latestDetail ? $latestDetail->grain_temp_avg : null;
            
            $progress = 0;
            if ($currentMoisture && $dryer->target_moisture) {
                $initialMoisture = 25; // Estimated baseline
                $moistureReduction = $initialMoisture - $currentMoisture;
                $totalReductionNeeded = $initialMoisture - $dryer->target_moisture;
                $progress = $totalReductionNeeded > 0 
                    ? min(100, max(0, ($moistureReduction / $totalReductionNeeded) * 100)) 
                    : 0;
            }

            $activeList[] = [
                'id' => $dryer->id,
                'bed_name' => $dryer->bedDryer->name ?? "Bed Dryer #" . $dryer->bed_dryer_id,
                'warehouse_name' => $dryer->bedDryer->warehouse->name ?? 'Gudang Utama',
                'grain_types' => $dryer->grainTypes->pluck('name')->implode(', '),
                'target_moisture' => $dryer->target_moisture,
                'current_moisture' => $currentMoisture,
                'current_temp' => $currentTemp,
                'progress' => round($progress, 1),
                'started_at' => $dryer->created_at,
                'started_ago' => $dryer->created_at->diffForHumans()
            ];
        }

        // Pending queues
        $pendingDryers = Dryer::where('status', Dryer::STATUS_PENDING)
            ->with(['bedDryer.warehouse', 'grainTypes'])
            ->latest()
            ->get();

        // Bed dryers stats
        $totalBedDryers = BedDryer::count();
        $activeBedsCount = Dryer::where('status', Dryer::STATUS_ONGOING)->distinct('bed_dryer_id')->count();
        $idleBedsCount = max(0, $totalBedDryers - $activeBedsCount);

        // Dryers completed this month
        $completedThisMonth = Dryer::where('status', Dryer::STATUS_COMPLETE)
            ->whereMonth('created_at', Carbon::now()->month)
            ->count();

        // Devices online count (within last 10 seconds)
        $onlineDevices = IotPartner::whereNotNull('last_seen_at')
            ->where('last_seen_at', '>=', Carbon::now()->subSeconds(10))
            ->count();

        return view('iot.operator.dashboard', compact(
            'activeList',
            'pendingDryers',
            'totalBedDryers',
            'activeBedsCount',
            'idleBedsCount',
            'completedThisMonth',
            'onlineDevices'
        ));
    }
}