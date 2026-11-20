<?php

namespace App\Http\Controllers\Iot\Client;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\Warehouse;
use App\Models\BedDryer;
use App\Models\Dryer;
use App\Models\IotPartner;
use App\Models\DevicePairing;
use App\Models\DeviceStatusLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class ClientController extends Controller
{
    /**
     * Show client dashboard.
     */
    public function dashboard()
    {
        $client = Auth::user()->client;

        if (!$client) {
            return view('iot.client.dashboard', [
                'client' => null,
                'statistics' => [
                    'warehouses' => 0,
                    'bed_dryers' => 0,
                    'total_devices' => 0,
                    'active_dryers' => 0,
                    'completed_dryers' => 0,
                    'token_balance' => 0,
                    'offline_active_devices' => 0,
                ],
                'activeDryingSessions' => [],
                'offlineActiveDryerDevices' => [],
                'recentActivities' => [],
                'recentDryers' => [],
                'chartData' => [
                    'daily_dryers' => [],
                    'daily_moisture' => [],
                ],
            ]);
        }

        // Get active drying processes with paired devices status
        $activeData = $this->getActiveDryingSessionsData($client);
        $activeDryingSessions = $activeData['sessions'];
        $offlineActiveDryerDevices = $activeData['offline_devices'];

        // Get overall statistics
        $statistics = $this->getStatistics($client, count($activeDryingSessions), count($offlineActiveDryerDevices));

        // Get chart data for last 7 days
        $chartData = $this->getChartData($client);

        // Get recent activities
        $recentActivities = $this->getRecentActivities($client);

        // Get recent dryers for summary table
        $recentDryers = $this->getRecentDryers($client);

        return view('iot.client.dashboard', compact(
            'client',
            'statistics',
            'activeDryingSessions',
            'offlineActiveDryerDevices',
            'recentActivities',
            'recentDryers',
            'chartData'
        ));
    }

    /**
     * Get chart data for 7-day drying statistics.
     */
    private function getChartData($client): array
    {
        $endDate = Carbon::now();
        $startDate = Carbon::now()->subDays(6)->startOfDay();

        $dailyDryers = [];
        $dailyMoistureReadings = [];

        for ($date = $startDate->copy(); $date <= $endDate; $date->addDay()) {
            $dateStr = $date->format('Y-m-d');
            $dateLabel = $date->translatedFormat('D');

            // Count completed dryers on this date
            $completedCount = Dryer::whereHas('bedDryer.warehouse.address', function ($query) use ($client) {
                    $query->where('client_id', $client->id);
                })
                ->where('status', Dryer::STATUS_COMPLETE)
                ->whereDate('end_date', $dateStr)
                ->count();

            $dailyDryers[] = [
                'date' => $dateLabel,
                'full_date' => $dateStr,
                'count' => $completedCount
            ];

            // Average moisture reading for this date
            $avgMoisture = DB::table('dryer_details')
                ->join('dryers', 'dryer_details.dryer_id', '=', 'dryers.id')
                ->join('bed_dryers', 'dryers.bed_dryer_id', '=', 'bed_dryers.id')
                ->join('warehouses', 'bed_dryers.warehouse_id', '=', 'warehouses.id')
                ->join('addresses', 'warehouses.address_id', '=', 'addresses.id')
                ->where('addresses.client_id', $client->id)
                ->whereDate('dryer_details.date', $dateStr)
                ->avg('dryer_details.moisture_avg');

            $dailyMoistureReadings[] = [
                'date' => $dateLabel,
                'full_date' => $dateStr,
                'moisture' => round($avgMoisture ?? 0, 1)
            ];
        }

        return [
            'daily_dryers' => $dailyDryers,
            'daily_moisture' => $dailyMoistureReadings
        ];
    }

    /**
     * Get active drying sessions data and detect offline devices on active dryers.
     */
    private function getActiveDryingSessionsData($client): array
    {
        $activeDryers = Dryer::whereHas('bedDryer.warehouse.address', function ($query) use ($client) {
                $query->where('client_id', $client->id);
            })
            ->whereIn('status', [Dryer::STATUS_ONGOING, Dryer::STATUS_ON_FINALIZATION])
            ->with([
                'bedDryer.warehouse',
                'bedDryer.pairedDevices.iotPartner.iotDevice.iotType',
                'grainTypes',
                'latestDetail'
            ])
            ->orderBy('created_at', 'desc')
            ->get();

        $sessions = [];
        $offlineDevices = [];

        foreach ($activeDryers as $dryer) {
            $latestDetail = $dryer->latestDetail;
            $currentMoisture = $latestDetail ? $latestDetail->moisture_avg : null;

            // Progress calculation
            $progress = 0;
            $initialMoisture = 25; // standard reference initial moisture (%)
            if ($currentMoisture && $dryer->target_moisture) {
                $reductionDone = max(0, $initialMoisture - $currentMoisture);
                $totalReductionNeeded = max(0.1, $initialMoisture - $dryer->target_moisture);
                $progress = min(100, max(0, round(($reductionDone / $totalReductionNeeded) * 100, 1)));
            } elseif ($dryer->status === Dryer::STATUS_ON_FINALIZATION) {
                $progress = 100;
            }

            // Check paired devices and identify offline ones
            $pairedDevicesList = [];
            $hasOfflineDevice = false;

            if ($dryer->bedDryer && $dryer->bedDryer->pairedDevices) {
                foreach ($dryer->bedDryer->pairedDevices as $pd) {
                    $partner = $pd->iotPartner;
                    if ($partner && $partner->iotDevice) {
                        $isOnline = $partner->last_seen_at && $partner->last_seen_at >= Carbon::now()->subMinutes(5);
                        $deviceName = $partner->iotDevice->device_name ?? ('Device #' . $partner->id);
                        $typeName = $partner->iotDevice->iotType->type_name ?? 'IoT Device';
                        $lastSeenAgo = $partner->last_seen_at ? $partner->last_seen_at->diffForHumans() : 'Belum pernah online';

                        $deviceItem = [
                            'partner_id' => $partner->id,
                            'device_name' => $deviceName,
                            'type_name' => $typeName,
                            'is_online' => $isOnline,
                            'last_seen_ago' => $lastSeenAgo,
                        ];

                        $pairedDevicesList[] = $deviceItem;

                        if (!$isOnline) {
                            $hasOfflineDevice = true;
                            $offlineDevices[] = [
                                'dryer_id' => $dryer->id,
                                'dryer_code' => 'DRY-' . str_pad($dryer->id, 5, '0', STR_PAD_LEFT),
                                'warehouse_name' => $dryer->bedDryer->warehouse->name ?? 'Warehouse',
                                'bed_dryer_name' => $dryer->bedDryer->name ?? 'Bed Dryer',
                                'device_name' => $deviceName,
                                'type_name' => $typeName,
                                'last_seen_ago' => $lastSeenAgo,
                            ];
                        }
                    }
                }
            }

            $sessions[] = [
                'id' => $dryer->id,
                'dryer_code' => 'DRY-' . str_pad($dryer->id, 5, '0', STR_PAD_LEFT),
                'warehouse_name' => $dryer->bedDryer->warehouse->name ?? 'Warehouse',
                'bed_dryer_name' => $dryer->bedDryer->name ?? 'Bed Dryer',
                'grain_types' => $dryer->grainTypes->pluck('name')->implode(', ') ?: 'Gabah',
                'status' => $dryer->status,
                'status_label' => $this->getDryerStatusLabel($dryer->status),
                'status_color' => $this->getDryerStatusColor($dryer->status),
                'target_moisture' => $dryer->target_moisture,
                'current_moisture' => $currentMoisture,
                'progress' => $progress,
                'started_at' => $dryer->created_at,
                'started_ago' => $dryer->created_at->diffForHumans(),
                'paired_devices' => $pairedDevicesList,
                'has_offline_device' => $hasOfflineDevice,
                'temp_inlet' => $latestDetail->inlet_temperature_avg ?? null,
                'humidity_inlet' => $latestDetail->inlet_humidity_avg ?? null,
            ];
        }

        return [
            'sessions' => $sessions,
            'offline_devices' => $offlineDevices,
        ];
    }

    /**
     * Get realtime active dryers data (for AJAX polling & WebSockets updates).
     */
    public function realtimeActiveDryers()
    {
        $client = Auth::user()->client;

        if (!$client) {
            return response()->json([
                'activeDryingSessions' => [],
                'offlineActiveDryerDevices' => [],
                'statistics' => [
                    'active_dryers' => 0,
                    'completed_dryers' => 0,
                    'bed_dryers' => 0,
                    'warehouses' => 0,
                    'offline_active_devices' => 0,
                ],
            ]);
        }

        $activeData = $this->getActiveDryingSessionsData($client);
        $activeDryingSessions = $activeData['sessions'];
        $offlineActiveDryerDevices = $activeData['offline_devices'];
        $statistics = $this->getStatistics($client, count($activeDryingSessions), count($offlineActiveDryerDevices));

        return response()->json([
            'activeDryingSessions' => $activeDryingSessions,
            'offlineActiveDryerDevices' => $offlineActiveDryerDevices,
            'statistics' => $statistics,
        ]);
    }

    /**
     * Get statistics for dashboard cards.
     */
    private function getStatistics($client, int $activeDryersCount, int $offlineActiveDevicesCount): array
    {
        $warehouses = Warehouse::whereHas('address', function ($query) use ($client) {
            $query->where('client_id', $client->id);
        })->count();

        $bedDryers = BedDryer::whereHas('warehouse.address', function ($query) use ($client) {
            $query->where('client_id', $client->id);
        })->count();

        $totalDevices = IotPartner::where('client_id', $client->id)->count();

        $completedDryers = Dryer::whereHas('bedDryer.warehouse.address', function ($query) use ($client) {
                $query->where('client_id', $client->id);
            })
            ->where('status', Dryer::STATUS_COMPLETE)
            ->whereMonth('created_at', Carbon::now()->month)
            ->count();

        $tokenBalance = $client->getTokenBalance();

        return [
            'warehouses' => $warehouses,
            'bed_dryers' => $bedDryers,
            'total_devices' => $totalDevices,
            'active_dryers' => $activeDryersCount,
            'completed_dryers' => $completedDryers,
            'token_balance' => $tokenBalance,
            'offline_active_devices' => $offlineActiveDevicesCount,
        ];
    }

    /**
     * Get recent dryers list.
     */
    private function getRecentDryers($client)
    {
        return Dryer::whereHas('bedDryer.warehouse.address', function ($query) use ($client) {
                $query->where('client_id', $client->id);
            })
            ->with(['bedDryer.warehouse', 'grainTypes', 'latestDetail'])
            ->orderBy('created_at', 'desc')
            ->limit(6)
            ->get();
    }

    /**
     * Get recent activities.
     */
    private function getRecentActivities($client): array
    {
        $activities = [];

        // Get recent drying processes
        $recentDryers = Dryer::whereHas('bedDryer.warehouse.address', function ($query) use ($client) {
                $query->where('client_id', $client->id);
            })
            ->with(['bedDryer.warehouse', 'grainTypes'])
            ->orderBy('created_at', 'desc')
            ->limit(5)
            ->get();

        foreach ($recentDryers as $dryer) {
            $statusLabel = $this->getDryerStatusLabel($dryer->status);
            $statusColor = $this->getDryerStatusColor($dryer->status);

            $activities[] = [
                'type' => 'dryer',
                'title' => 'Proses Pengeringan',
                'description' => "Pengeringan di " . ($dryer->bedDryer->warehouse->name ?? 'Gudang') . " - {$statusLabel}",
                'time' => $dryer->created_at,
                'time_ago' => $dryer->created_at->diffForHumans(),
                'status' => $dryer->status,
                'status_label' => $statusLabel,
                'status_color' => $statusColor,
                'icon' => 'fa-temperature-high',
                'icon_color' => 'text-orange-500',
                'bg_color' => 'bg-orange-100 dark:bg-orange-950/40'
            ];
        }

        // Get recent device status changes (offline events)
        $recentOfflineEvents = DeviceStatusLog::whereHas('iotPartner', function ($query) use ($client) {
                $query->where('client_id', $client->id);
            })
            ->with('iotPartner.iotDevice')
            ->where('status', 'offline')
            ->orderBy('created_at', 'desc')
            ->limit(5)
            ->get();

        foreach ($recentOfflineEvents as $event) {
            $activities[] = [
                'type' => 'status',
                'title' => 'Device Offline',
                'description' => "Device " . ($event->iotPartner->iotDevice->device_name ?? 'IoT') . " terdeteksi offline",
                'time' => $event->created_at,
                'time_ago' => $event->created_at->diffForHumans(),
                'icon' => 'fa-wifi',
                'icon_color' => 'text-red-500',
                'bg_color' => 'bg-red-100 dark:bg-red-950/40'
            ];
        }

        // Sort by time and take latest 6
        return collect($activities)->sortByDesc('time')->take(6)->values()->toArray();
    }

    /**
     * Get dryer status label.
     */
    private function getDryerStatusLabel($status): string
    {
        switch ($status) {
            case Dryer::STATUS_ONGOING:
                return 'Berlangsung';
            case Dryer::STATUS_COMPLETE:
                return 'Selesai';
            case Dryer::STATUS_ON_FINALIZATION:
                return 'Finalisasi';
            case Dryer::STATUS_PENDING:
                return 'Menunggu';
            default:
                return 'Tidak Diketahui';
        }
    }

    /**
     * Get dryer status color.
     */
    private function getDryerStatusColor($status): string
    {
        switch ($status) {
            case Dryer::STATUS_ONGOING:
                return 'blue';
            case Dryer::STATUS_COMPLETE:
                return 'emerald';
            case Dryer::STATUS_ON_FINALIZATION:
                return 'amber';
            case Dryer::STATUS_PENDING:
                return 'sky';
            default:
                return 'slate';
        }
    }
}