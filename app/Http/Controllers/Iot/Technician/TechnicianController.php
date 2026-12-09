<?php

namespace App\Http\Controllers\Iot\Technician;

use App\Http\Controllers\Controller;
use App\Models\IotDevice;
use App\Models\IotPartner;
use App\Models\MoistureCalibrationRequest;
use App\Models\DeviceStatusLog;
use App\Models\DevicePairing;
use Illuminate\Http\Request;

class TechnicianController extends Controller
{
    public function dashboard()
    {
        // Device counts
        $totalDevices = IotDevice::count();
        $brokenDevicesCount = IotDevice::where('status', 'broken')->count();
        $normalDevicesCount = IotDevice::where('status', 'normal')->count();
        $activeDevicesCount = IotPartner::whereNotNull('last_seen_at')
            ->where('last_seen_at', '>=', now()->subSeconds(10))
            ->count();
        
        // Calibration requests count
        $pendingCalibrationsCount = MoistureCalibrationRequest::whereIn('status', ['pending', 'sent'])->count();
        
        // List of broken devices
        $brokenDevices = IotDevice::where('status', 'broken')
            ->with(['iotType', 'iotPartner.client.user'])
            ->latest()
            ->get();
            
        // List of pending calibration requests
        $pendingCalibrations = MoistureCalibrationRequest::whereIn('status', ['pending', 'sent'])
            ->with(['iotPartner.iotDevice', 'iotPartner.client.user'])
            ->latest()
            ->get();

        // Recent status logs for diagnostics
        $recentStatusLogs = DeviceStatusLog::with(['iotPartner.iotDevice', 'iotPartner.client.user'])
            ->latest()
            ->take(8)
            ->get();

        // Total pairings (installations)
        $totalInstallations = DevicePairing::count();

        return view('iot.technician.dashboard', compact(
            'totalDevices',
            'brokenDevicesCount',
            'normalDevicesCount',
            'activeDevicesCount',
            'pendingCalibrationsCount',
            'brokenDevices',
            'pendingCalibrations',
            'recentStatusLogs',
            'totalInstallations'
        ));
    }
}
