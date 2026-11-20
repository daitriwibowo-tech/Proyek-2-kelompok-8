<?php

namespace App\Http\Controllers\Iot\Client;

use App\Http\Controllers\Controller;
use App\Models\IotPartner;
use App\Models\DeviceStatusLog;
use Illuminate\Http\Request;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;

class DeviceStatusController extends Controller
{
    public function index(Request $request)
    {
        $client = Auth::user()->client;
        
        // Get all devices belonging to this client
        $devices = IotPartner::where('client_id', $client->id)
            ->with('iotDevice', 'statusLogs')
            ->get();
        
        // Filter by device if specified
        $selectedDeviceId = $request->get('device_id');
        $selectedDevice = null;
        $statusLogs = collect();
        
        if ($selectedDeviceId) {
            $selectedDevice = $devices->find($selectedDeviceId);
            if ($selectedDevice) {
                $statusLogs = $selectedDevice->statusLogs()
                    ->orderBy('created_at', 'desc')
                    ->paginate(20)
                    ->withQueryString();
            }
        }
        
        // Date range filter for statistics
        $startDate = $request->get('start_date', Carbon::now()->subDays(7)->format('Y-m-d'));
        $endDate = $request->get('end_date', Carbon::now()->format('Y-m-d'));
        
        $startDateTime = Carbon::parse($startDate)->startOfDay();
        $endDateTime = Carbon::parse($endDate)->endOfDay();
        
        // Calculate statistics for each device
        $deviceStats = [];
        foreach ($devices as $device) {
            $deviceStats[$device->id] = [
                'uptime_percentage' => $device->getUptimePercentage($startDateTime, $endDateTime),
                'total_online_logs' => $device->statusLogs()->where('status', 'online')->count(),
                'total_offline_logs' => $device->statusLogs()->where('status', 'offline')->count(),
                'last_seen' => $device->last_seen_at,
                'is_online' => $device->isOnline(3), // 3 seconds timeout
            ];
        }
        
        return view('iot.client.device_status.index', compact(
            'devices', 
            'selectedDevice', 
            'statusLogs',
            'startDate',
            'endDate',
            'deviceStats'
        ));
    }
    
    public function show(IotPartner $iotPartner)
    {
        // Check ownership
        $client = Auth::user()->client;
        if ($iotPartner->client_id !== $client->id) {
            abort(403);
        }
        
        $statusLogs = $iotPartner->statusLogs()
            ->orderBy('created_at', 'desc')
            ->paginate(20);
        
        $stats = [
            'total_online' => $iotPartner->statusLogs()->where('status', 'online')->count(),
            'total_offline' => $iotPartner->statusLogs()->where('status', 'offline')->count(),
            'last_online' => $iotPartner->statusLogs()->where('status', 'online')->latest()->first(),
            'last_offline' => $iotPartner->statusLogs()->where('status', 'offline')->latest()->first(),
            'is_online' => $iotPartner->isOnline(3),
        ];
        
        return view('iot.client.device_status.show', compact('iotPartner', 'statusLogs', 'stats'));
    }
    
    public function chart(Request $request, IotPartner $iotPartner)
    {
        // Check ownership
        $client = Auth::user()->client;
        if ($iotPartner->client_id !== $client->id) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }
        
        $days = (int) $request->get('days', 7);
        $startDate = Carbon::now()->subDays($days)->startOfDay();
        $endDate = Carbon::now()->endOfDay();
        
        $logs = $iotPartner->statusLogs()
            ->whereBetween('created_at', [$startDate, $endDate])
            ->orderBy('created_at')
            ->get();
        
        // Prepare chart data
        $chartData = [];
        $currentDate = clone $startDate;
        
        while ($currentDate <= $endDate) {
            $hourData = [
                'time' => $currentDate->format('Y-m-d H:00:00'),
                'status' => 'unknown'
            ];
            
            // Find status for this hour
            $log = $logs->last(function($item) use ($currentDate) {
                return $item->created_at <= $currentDate->copy()->addHour();
            });
            
            if ($log) {
                $hourData['status'] = $log->status;
            } elseif ($iotPartner->last_seen_at && $iotPartner->last_seen_at <= $currentDate) {
                $hourData['status'] = $iotPartner->isOnline(3) ? 'online' : 'offline';
            }
            
            $chartData[] = $hourData;
            $currentDate->addHour();
        }
        
        return response()->json([
            'device_name' => $iotPartner->iotDevice->device_name ?? 'Unknown',
            'data' => $chartData
        ]);
    }
    
    public function export(Request $request, IotPartner $iotPartner)
    {
        // Check ownership
        $client = Auth::user()->client;
        if ($iotPartner->client_id !== $client->id) {
            abort(403);
        }
        
        $startDate = $request->get('start_date', Carbon::now()->subDays(30));
        $endDate = $request->get('end_date', Carbon::now());
        
        $logs = $iotPartner->statusLogs()
            ->whereBetween('created_at', [$startDate, $endDate])
            ->orderBy('created_at', 'desc')
            ->get();
        
        $filename = "device_status_{$iotPartner->id}_{$startDate}_to_{$endDate}.csv";
        
        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => "attachment; filename={$filename}",
        ];
        
        $callback = function() use ($logs) {
            $file = fopen('php://output', 'w');
            fputcsv($file, ['No', 'Timestamp', 'Status', 'Formatted Time']);
            
            foreach ($logs as $index => $log) {
                fputcsv($file, [
                    $index + 1,
                    $log->created_at,
                    strtoupper($log->status),
                    $log->formatted_time
                ]);
            }
            
            fclose($file);
        };
        
        return response()->stream($callback, 200, $headers);
    }
}