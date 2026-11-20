<?php

namespace App\Http\Controllers\Iot\Admin;

use App\Http\Controllers\Controller;
use App\Models\IotPartner;
use App\Services\DeviceStatusService;
use Carbon\Carbon;
use Illuminate\Http\Request;

class DeviceStatusController extends Controller
{
    protected $deviceStatusService;

    public function __construct(DeviceStatusService $deviceStatusService)
    {
        $this->deviceStatusService = $deviceStatusService;
    }

    public function index()
    {
        $devices = IotPartner::with(['iotDevice.iotType', 'client', 'devicePairing.bedDryer'])
            ->orderBy('last_seen_at', 'desc')
            ->paginate(20);
        
        return view('iot.admin.device-status.index', compact('devices'));
    }

    public function show($id)
    {
        $device = IotPartner::with(['iotDevice.iotType', 'client', 'statusLogs' => function($query) {
            $query->orderBy('created_at', 'desc')->limit(100);
        }])->findOrFail($id);
        
        $statusHistory = $this->deviceStatusService->getDeviceStatusHistory($id);
        
        return view('iot.admin.device-status.show', compact('device', 'statusHistory'));
    }

    public function getStatusHistory(Request $request, $id)
    {
        $startDate = $request->get('start_date') ? Carbon::parse($request->start_date) : Carbon::now()->subDays(7);
        $endDate = $request->get('end_date') ? Carbon::parse($request->end_date) : Carbon::now();
        
        $history = $this->deviceStatusService->getDeviceStatusHistory($id, $startDate, $endDate);
        
        return response()->json($history);
    }

    public function getAllDevicesStatus()
    {
        $devices = $this->deviceStatusService->getAllDevicesStatus();
        
        if (request()->wantsJson()) {
            return response()->json($devices);
        }
        
        return view('iot.admin.device-status.all', compact('devices'));
    }
}