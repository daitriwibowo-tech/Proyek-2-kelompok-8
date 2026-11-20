<?php

namespace App\Http\Controllers\Iot\Client;

use App\Http\Controllers\Controller;
use App\Models\IotPartner;
use App\Models\BedDryer;
use App\Models\DevicePairing;
use App\Models\DevicePairingRequest;
use App\Models\MoistureSensorCalibration;
use App\Models\MoistureCalibrationRequest;
use App\Models\AgitatorThresholdCalibration;
use App\Models\BlowerThresholdCalibration;
use App\Models\OperationType;
use App\Models\DeviceStatusLog;
use App\Services\DevicePairingMqttService;
use App\Services\MoistureCalibrationMqttService;
use App\Models\Dryer;
use App\Services\MqttService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;

class ClientDeviceController extends Controller
{
    protected $pairingMqttService;
    protected $calibrationMqttService;
    protected $mqttService;
    protected $timeoutSeconds = 3;

    public function __construct(
        DevicePairingMqttService $pairingMqttService,
        MoistureCalibrationMqttService $calibrationMqttService,
        MqttService $mqttService
    ) {
        $this->pairingMqttService = $pairingMqttService;
        $this->calibrationMqttService = $calibrationMqttService;
        $this->mqttService = $mqttService;
    }

    /**
     * Display list of all devices (Spr & Spha)
     */
    public function index()
    {
        $client = Auth::user()->client;
        
        $devices = IotPartner::where('client_id', $client->id)
            ->with(['iotDevice.iotType', 'devicePairing.bedDryer.warehouse.address'])
            ->get();
        
        foreach ($devices as $device) {
            $device->is_online = $this->pairingMqttService->isDeviceOnline($device);
            $device->is_paired = $device->devicePairing !== null;
            $device->is_drying = $this->isDryerActive($device);
            $device->current_moisture_offset = MoistureSensorCalibration::getCurrentOffset($device->id);

            $agitatorCal = AgitatorThresholdCalibration::where('iot_partner_id', $device->id)->with('operatorType')->latest()->first();
            $blowerCal = BlowerThresholdCalibration::where('iot_partner_id', $device->id)->with('operatorType')->latest()->first();
            $device->current_agitator_offset = $agitatorCal ? ($agitatorCal->operatorType->symbol . ' ' . number_format($agitatorCal->threshold_value, 2)) : null;
            $device->current_blower_offset = $blowerCal ? ($blowerCal->operatorType->symbol . ' ' . number_format($blowerCal->threshold_value, 2)) : null;

            $device->pending_request = $this->getPendingRequest($device);
            $device->iot_type_id = $device->iotDevice->iot_type_id ?? null;
        }
        
        return view('iot.client.devices.index', compact('devices'));
    }

    /**
     * Show detailed information for a specific device with pagination
     */
    public function show($id)
    {
        $client = Auth::user()->client;

        $device = IotPartner::where('client_id', $client->id)
            ->with([
                'iotDevice.iotType',
                'devicePairing' => function($query) {
                    $query->where('pairing_status', DevicePairing::STATUS_PAIRED)
                        ->latest();
                },
                'devicePairing.bedDryer.warehouse.address',
                'devicePairing.bedDryer'
            ])
            ->findOrFail($id);

        // Get available bed dryers for pairing
        $bedDryers = BedDryer::where('is_active', true)
            ->whereHas('warehouse', function($q) {
                $q->where('is_active', true);
            })
            ->whereHas('warehouse.address', function($q) use ($client) {
                $q->where('client_id', $client->id)
                  ->where('is_active', true);
            })
            ->with('warehouse.address')
            ->get();

        // Get calibration history with pagination
        $calibrationHistory = MoistureSensorCalibration::where('iot_partner_id', $device->id)
            ->with('user')
            ->orderBy('created_at', 'desc')
            ->paginate(20);

        // Get status logs with pagination
        $statusLogs = DeviceStatusLog::where('iot_partner_id', $device->id)
            ->orderBy('created_at', 'desc')
            ->paginate(20);

        // Get status history for chart (last 7 days)
        $startDate = Carbon::now()->subDays(7)->startOfDay();
        $endDate = Carbon::now()->endOfDay();

        $statusHistory = DeviceStatusLog::where('iot_partner_id', $device->id)
            ->whereBetween('created_at', [$startDate, $endDate])
            ->orderBy('created_at', 'asc')
            ->get();

        // Calculate uptime percentage
        $uptimePercentage = $device->getUptimePercentage($startDate, $endDate);

        // Get current computed properties
        $device->is_online = $this->pairingMqttService->isDeviceOnline($device);
        $device->is_paired = $device->devicePairing !== null && $device->devicePairing->pairing_status === DevicePairing::STATUS_PAIRED;
        $device->is_drying = $this->isDryerActive($device);
        $device->current_moisture_offset = MoistureSensorCalibration::getCurrentOffset($device->id);
        $device->pending_request = $this->getPendingRequest($device);
        $device->pending_calibration_request = $this->getPendingCalibrationRequest($device);
        $device->iot_type_id = $device->iotDevice->iot_type_id ?? null;

        // Prepare pairing data for initial render
        $pairingData = null;
        if ($device->devicePairing && $device->devicePairing->pairing_status === DevicePairing::STATUS_PAIRED) {
            $bedDryer = $device->devicePairing->bedDryer;
            $warehouse = $bedDryer?->warehouse;
            $address = $warehouse?->address;
            $pairingData = [
                'id' => $device->devicePairing->id,
                'bed_dryer_id' => $device->devicePairing->bed_dryer_id,
                'bed_dryer_name' => $bedDryer?->name ?? 'Bed Dryer #' . $device->devicePairing->bed_dryer_id,
                'warehouse_name' => $warehouse?->name ?? 'Gudang Tidak Diketahui',
                'full_address' => $address?->formatted_address ?? $address?->full_address ?? '-',
                'paired_at' => $device->devicePairing->created_at?->toIso8601String()
            ];
        }

        // SPHA calibration data
        $operationTypes = OperationType::whereIn('symbol', ['>', '<', '>=', '<='])->get();
        $currentAgitatorCalibration = AgitatorThresholdCalibration::where('iot_partner_id', $device->id)->with(['operatorType', 'user'])->latest()->first();
        $currentBlowerCalibration = BlowerThresholdCalibration::where('iot_partner_id', $device->id)->with(['operatorType', 'user'])->latest()->first();
        $agitatorCalibrationHistory = AgitatorThresholdCalibration::where('iot_partner_id', $device->id)->with(['operatorType', 'user'])->orderBy('created_at', 'desc')->paginate(10, ['*'], 'agitator_page');
        $blowerCalibrationHistory = BlowerThresholdCalibration::where('iot_partner_id', $device->id)->with(['operatorType', 'user'])->orderBy('created_at', 'desc')->paginate(10, ['*'], 'blower_page');

        return view('iot.client.devices.show', compact(
            'device',
            'bedDryers',
            'calibrationHistory',
            'statusLogs',
            'statusHistory',
            'uptimePercentage',
            'pairingData',
            'operationTypes',
            'currentAgitatorCalibration',
            'currentBlowerCalibration',
            'agitatorCalibrationHistory',
            'blowerCalibrationHistory'
        ));
    }

    /**
     * Get single device data for AJAX update
     */
    public function getDeviceData($id)
    {
        try {
            $client = Auth::user()->client;
            
            $device = IotPartner::where('client_id', $client->id)
                ->with([
                    'iotDevice.iotType', 
                    'devicePairing.bedDryer.warehouse.address',
                    'devicePairing.bedDryer'
                ])
                ->findOrFail($id);
            
            $isOnline = $this->pairingMqttService->isDeviceOnline($device);
            $isDrying = $this->isDryerActive($device);
            $pendingRequest = $this->getPendingRequest($device);
            $pendingCalibration = $this->getPendingCalibrationRequest($device);
            
            $pairingData = null;
            if ($device->devicePairing) {
                $bedDryer = $device->devicePairing->bedDryer;
                $warehouse = $bedDryer?->warehouse;
                $address = $warehouse?->address;
                
                $pairingData = [
                    'id' => $device->devicePairing->id,
                    'bed_dryer_id' => $device->devicePairing->bed_dryer_id,
                    'bed_dryer_name' => $bedDryer?->name ?? 'Bed Dryer #' . ($device->devicePairing->bed_dryer_id ?? 'Tidak Diketahui'),
                    'warehouse_name' => $warehouse?->name ?? 'Gudang Tidak Diketahui',
                    'full_address' => $address?->formatted_address ?? $address?->full_address ?? '-',
                    'paired_at' => $device->devicePairing->created_at?->toIso8601String()
                ];
            }
            
            $data = [
                'success' => true,
                'device' => [
                    'id' => $device->id,
                    'name' => $device->iotDevice->device_name ?? 'Unknown',
                    'type' => $device->iotDevice->iotType->name ?? 'Unknown',
                    'iot_type_id' => $device->iotDevice->iot_type_id ?? null,
                    'is_online' => $isOnline,
                    'is_paired' => $device->devicePairing !== null,
                    'is_drying' => $isDrying,
                    'last_seen_at' => $device->last_seen_at ? $device->last_seen_at->toIso8601String() : null,
                    'status' => $device->status,
                    'has_pending_request' => $pendingRequest !== null,
                    'pending_request' => $pendingRequest ? [
                        'request_id' => $pendingRequest->request_id,
                        'action' => $pendingRequest->action,
                        'status' => $pendingRequest->status,
                    ] : null,
                    'has_pending_calibration' => $pendingCalibration !== null,
                    'current_moisture_offset' => MoistureSensorCalibration::getCurrentOffset($device->id),
                    'pairing' => $pairingData
                ]
            ];
            
            return response()->json($data);
            
        } catch (\Exception $e) {
            Log::error('Error getting device data: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get all devices data for initial load
     */
    public function getAllDevicesData()
    {
        try {
            $client = Auth::user()->client;

            $devices = IotPartner::where('client_id', $client->id)
                ->with([
                    'iotDevice.iotType',
                    'devicePairing' => function($query) {
                        $query->where('pairing_status', DevicePairing::STATUS_PAIRED)
                            ->latest();
                    },
                    'devicePairing.bedDryer.warehouse.address',
                    'devicePairing.bedDryer'
                ])
                ->get();

            $devicesData = [];
            foreach ($devices as $device) {
                $isOnline = $this->pairingMqttService->isDeviceOnline($device);
                $isPaired = $device->devicePairing !== null && $device->devicePairing->pairing_status === DevicePairing::STATUS_PAIRED;
                $isDrying = $this->isDryerActive($device);
                $pendingRequest = $this->getPendingRequest($device);

                $pairingData = null;
                if ($device->devicePairing && $device->devicePairing->pairing_status === DevicePairing::STATUS_PAIRED) {
                    $bedDryer = $device->devicePairing->bedDryer;
                    $warehouse = $bedDryer?->warehouse;
                    $address = $warehouse?->address;

                    $pairingData = [
                        'id' => $device->devicePairing->id,
                        'bed_dryer_id' => $device->devicePairing->bed_dryer_id,
                        'bed_dryer_name' => $bedDryer?->name ?? 'Bed Dryer #' . ($device->devicePairing->bed_dryer_id ?? 'Tidak Diketahui'),
                        'warehouse_name' => $warehouse?->name ?? 'Gudang Tidak Diketahui',
                        'full_address' => $address?->formatted_address ?? $address?->full_address ?? '-'
                    ];
                }

                $agitatorCal = AgitatorThresholdCalibration::where('iot_partner_id', $device->id)->with('operatorType')->latest()->first();
                $blowerCal = BlowerThresholdCalibration::where('iot_partner_id', $device->id)->with('operatorType')->latest()->first();

                $devicesData[] = [
                    'id' => $device->id,
                    'name' => $device->iotDevice->device_name ?? 'Unknown',
                    'type' => $device->iotDevice->iotType->name ?? 'Unknown',
                    'iot_type_id' => $device->iotDevice->iot_type_id ?? null,
                    'is_online' => $isOnline,
                    'is_paired' => $isPaired,
                    'is_drying' => $isDrying,
                    'is_active' => $device->is_active,
                    'current_moisture_offset' => MoistureSensorCalibration::getCurrentOffset($device->id),
                    'current_agitator_offset' => $agitatorCal ? ($agitatorCal->operatorType->symbol . ' ' . number_format($agitatorCal->threshold_value, 2)) : null,
                    'current_blower_offset' => $blowerCal ? ($blowerCal->operatorType->symbol . ' ' . number_format($blowerCal->threshold_value, 2)) : null,
                    'has_pending_request' => $pendingRequest !== null,
                    'pending_request_action' => $pendingRequest ? $pendingRequest->action : null,
                    'last_seen_at' => $device->last_seen_at ? $device->last_seen_at->toIso8601String() : null,
                    'pairing' => $pairingData
                ];
            }

            $stats = [
                'total' => count($devicesData),
                'online' => collect($devicesData)->where('is_online', true)->count(),
                'offline' => collect($devicesData)->where('is_online', false)->count(),
                'paired' => collect($devicesData)->where('is_paired', true)->count(),
                'drying' => collect($devicesData)->where('is_drying', true)->count(),
                'spr' => collect($devicesData)->where('iot_type_id', 1)->count(),
                'spha' => collect($devicesData)->where('iot_type_id', 2)->count()
            ];

            return response()->json([
                'success' => true,
                'devices' => $devicesData,
                'stats' => $stats
            ]);

        } catch (\Exception $e) {
            Log::error('Error getting devices data: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * pair device to bed dryer (AJAX)
     */
    public function pair(Request $request, $id)
    {
        try {
            $client = Auth::user()->client;

            $iotPartner = IotPartner::where('client_id', $client->id)
                ->with('iotDevice.iotType')
                ->findOrFail($id);

            if (!$iotPartner->is_active) {
                return response()->json([
                    'success' => false,
                    'message' => 'Device IoT Partner status nonaktif. Instalasi tidak dapat dilakukan.'
                ], 400);
            }

            $validated = $request->validate([
                'bed_dryer_id' => 'required|exists:bed_dryers,id'
            ]);

            // CEK: Apakah bed dryer sedang melakukan pengeringan?
            $bedDryer = BedDryer::find($validated['bed_dryer_id']);
            if (!$bedDryer) {
                return response()->json([
                    'success' => false,
                    'message' => 'Bed dryer tidak ditemukan'
                ], 404);
            }

            if (!$bedDryer->is_active || !$bedDryer->warehouse->is_active || !$bedDryer->warehouse->address->is_active) {
                return response()->json([
                    'success' => false,
                    'message' => 'Bed Dryer nonaktif tidak dapat dipasangkan dengan device IoT baru.'
                ], 400);
            }

            // Cek apakah bed dryer memiliki active dryer (sedang mengering)
            $activeDryer = $bedDryer->activeDryer;
            if ($activeDryer && $activeDryer->status === Dryer::STATUS_ONGOING) {
                return response()->json([
                    'success' => false,
                    'message' => 'Bed dryer sedang melakukan proses pengeringan. Tidak dapat memasang device baru selama pengeringan berlangsung.'
                ], 400);
            }

            // Cek apakah device sudah memiliki pairing aktif (status PAIRED)
            $activePairing = $iotPartner->devicePairing !== null;

            if ($activePairing) {
                return response()->json([
                    'success' => false,
                    'message' => 'Device sudah berpasang!'
                ], 400);
            }

            if (!$this->pairingMqttService->isDeviceOnline($iotPartner)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Device sedang offline. Silakan pastikan device menyala dan terhubung ke internet.'
                ], 400);
            }

            if ($this->isDryerActive($iotPartner)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Device sedang melakukan proses pengeringan. Instalasi tidak dapat dilakukan.'
                ], 400);
            }

            $pendingRequest = $this->getPendingRequest($iotPartner);
            if ($pendingRequest) {
                return response()->json([
                    'success' => false,
                    'message' => 'Terdapat request yang sedang diproses. Silakan tunggu.'
                ], 400);
            }

            if ($bedDryer->warehouse->address->client_id != $client->id) {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized'
                ], 403);
            }

            $pairRequest = $this->pairingMqttService->requestPair($iotPartner, $bedDryer);

            if (!$pairRequest) {
                return response()->json([
                    'success' => false,
                    'message' => 'Gagal mengirim request pair. Silakan coba lagi.'
                ], 500);
            }

            return response()->json([
                'success' => true,
                'message' => 'Request pair telah dikirim ke device. Menunggu konfirmasi...',
                'request_id' => $pairRequest->request_id
            ]);

        } catch (\Exception $e) {
            Log::error('Install error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Unpair device (AJAX)
     */
    public function unpair(Request $request, $id)
    {
        try {
            $client = Auth::user()->client;

            $iotPartner = IotPartner::where('client_id', $client->id)
                ->with('devicePairing')
                ->findOrFail($id);

            // CEK: Apakah device ini terpair di bed dryer yang sedang mengering?
            $activePairing = $iotPartner->devicePairing;

            if (!$activePairing) {
                return response()->json([
                    'success' => false,
                    'message' => 'Device belum berpasang!'
                ], 400);
            }

            // Cek apakah bed dryer tempat device terpair sedang mengering
            $bedDryer = BedDryer::find($activePairing->bed_dryer_id);
            if ($bedDryer) {
                $activeDryer = $bedDryer->activeDryer;
                if ($activeDryer && $activeDryer->status === Dryer::STATUS_ONGOING) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Device sedang digunakan dalam proses pengeringan. Tidak dapat melakukan unpair selama pengeringan berlangsung.'
                    ], 400);
                }
            }

            if (!$this->pairingMqttService->isDeviceOnline($iotPartner)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Device sedang offline. Tidak dapat melakukan unpair.'
                ], 400);
            }

            if ($this->isDryerActive($iotPartner)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Device sedang melakukan proses pengeringan. Unpair tidak dapat dilakukan.'
                ], 400);
            }

            $pendingRequest = $this->getPendingRequest($iotPartner);
            if ($pendingRequest) {
                return response()->json([
                    'success' => false,
                    'message' => 'Terdapat request yang sedang diproses. Silakan tunggu.'
                ], 400);
            }

            $unpairRequest = $this->pairingMqttService->requestUnpair($iotPartner, $activePairing);

            if (!$unpairRequest) {
                return response()->json([
                    'success' => false,
                    'message' => 'Gagal mengirim request unpair. Silakan coba lagi.'
                ], 500);
            }

            return response()->json([
                'success' => true,
                'message' => 'Request unpair telah dikirim ke device. Menunggu konfirmasi...',
                'request_id' => $unpairRequest->request_id
            ]);

        } catch (\Exception $e) {
            Log::error('Unpair error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Send calibration request (AJAX)
     * NOTE: Calibration can be done even if device is not paired (only for Spr devices)
     */
    public function calibrate(Request $request, $id)
    {
        try {
            $client = Auth::user()->client;
            
            $iotPartner = IotPartner::where('client_id', $client->id)
                ->with('iotDevice.iotType')
                ->findOrFail($id);
            
            $iotTypeId = $iotPartner->iotDevice->iot_type_id ?? null;
            if ($iotTypeId != 1) {
                return response()->json([
                    'success' => false,
                    'message' => 'Kalibrasi moisture hanya tersedia untuk device tipe Spr.'
                ], 400);
            }
            
            $validated = $request->validate([
                'calibration_offset' => 'required|numeric|between:-50,50'
            ]);
            
            $calibrationOffset = (float) $validated['calibration_offset'];
            
            if (!$this->calibrationMqttService->isDeviceOnline($iotPartner)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Device sedang offline. Kalibrasi tidak dapat dilakukan.'
                ], 400);
            }
            
            // PERUBAHAN: Hapus pengecekan isDryerActive untuk kalibrasi
            // Kalibrasi tetap bisa dilakukan meskipun device sedang drying?
            // Atau tetap tidak boleh? Saya asumsikan tetap tidak boleh karena bisa mengganggu proses drying
            if ($this->isDryerActive($iotPartner)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Device sedang melakukan proses pengeringan. Kalibrasi tidak dapat dilakukan. Silakan tunggu hingga proses pengeringan selesai.'
                ], 400);
            }
            
            $pendingCalibration = $this->getPendingCalibrationRequest($iotPartner);
            if ($pendingCalibration) {
                return response()->json([
                    'success' => false,
                    'message' => 'Terdapat request kalibrasi yang sedang diproses. Silakan tunggu.'
                ], 400);
            }
            
            $calibrationRequest = $this->calibrationMqttService->requestCalibration($iotPartner, $calibrationOffset);
            
            if (!$calibrationRequest) {
                return response()->json([
                    'success' => false,
                    'message' => 'Gagal mengirim request kalibrasi. Silakan coba lagi.'
                ], 500);
            }
            
            return response()->json([
                'success' => true,
                'message' => 'Request kalibrasi telah dikirim ke device. Menunggu konfirmasi...',
                'request_id' => $calibrationRequest->request_id
            ]);
            
        } catch (\Exception $e) {
            Log::error('Calibration error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Calibrate Agitator sensor (Server-side offset & operator logic for SPHA)
     */
    public function calibrateAgitator(Request $request, $id)
    {
        try {
            $client = Auth::user()->client;

            $iotPartner = IotPartner::where('client_id', $client->id)
                ->with('iotDevice.iotType')
                ->findOrFail($id);

            if ($this->isDryerActive($iotPartner)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Device sedang melakukan proses pengeringan. Kalibrasi agitator tidak dapat dilakukan. Silakan tunggu hingga proses pengeringan selesai.'
                ], 400);
            }

            $allowedOperatorIds = OperationType::whereIn('symbol', ['>', '<', '>=', '<='])->pluck('id')->toArray();

            $val = $request->input('threshold_value', $request->input('current_offset'));
            if ($val === null) {
                return response()->json([
                    'success' => false,
                    'message' => 'Threshold value harus diisi.'
                ], 422);
            }

            $validated = $request->validate([
                'operator_type_id' => 'required|in:' . implode(',', $allowedOperatorIds),
            ]);

            $calibration = AgitatorThresholdCalibration::create([
                'user_id' => Auth::id(),
                'iot_partner_id' => $iotPartner->id,
                'operator_type_id' => $validated['operator_type_id'],
                'threshold_value' => (float) $val,
            ]);

            $calibration->load(['operatorType', 'user']);

            return response()->json([
                'success' => true,
                'message' => 'Kalibrasi Agitator berhasil disimpan.',
                'calibration' => $calibration,
            ]);
        } catch (\Exception $e) {
            Log::error('Agitator calibration error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Calibrate Blower sensor (Server-side offset & operator logic for SPHA)
     */
    public function calibrateBlower(Request $request, $id)
    {
        try {
            $client = Auth::user()->client;

            $iotPartner = IotPartner::where('client_id', $client->id)
                ->with('iotDevice.iotType')
                ->findOrFail($id);

            if ($this->isDryerActive($iotPartner)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Device sedang melakukan proses pengeringan. Kalibrasi blower tidak dapat dilakukan. Silakan tunggu hingga proses pengeringan selesai.'
                ], 400);
            }

            $allowedOperatorIds = OperationType::whereIn('symbol', ['>', '<', '>=', '<='])->pluck('id')->toArray();

            $val = $request->input('threshold_value', $request->input('current_offset'));
            if ($val === null) {
                return response()->json([
                    'success' => false,
                    'message' => 'Threshold value harus diisi.'
                ], 422);
            }

            $validated = $request->validate([
                'operator_type_id' => 'required|in:' . implode(',', $allowedOperatorIds),
            ]);

            $calibration = BlowerThresholdCalibration::create([
                'user_id' => Auth::id(),
                'iot_partner_id' => $iotPartner->id,
                'operator_type_id' => $validated['operator_type_id'],
                'threshold_value' => (float) $val,
            ]);

            $calibration->load(['operatorType', 'user']);

            return response()->json([
                'success' => true,
                'message' => 'Kalibrasi Blower berhasil disimpan.',
                'calibration' => $calibration,
            ]);
        } catch (\Exception $e) {
            Log::error('Blower calibration error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Check request status
     */
    public function checkRequestStatus($requestId)
    {
        try {
            $request = DevicePairingRequest::where('request_id', $requestId)->first();
            
            if (!$request) {
                return response()->json([
                    'status' => 'not_found',
                    'message' => 'Request not found'
                ], 404);
            }
            
            if ($request->iotPartner->client_id != Auth::user()->client->id) {
                return response()->json(['error' => 'Unauthorized'], 403);
            }
            
            $response = [
                'status' => $request->status,
                'action' => $request->action,
                'error_message' => $request->error_message
            ];
            
            if ($request->status === 'confirmed' && $request->action === 'pair') {
                $devicePairing = $request->devicePairing;
                if ($devicePairing) {
                    $response['device_pairing_id'] = $devicePairing->id;
                    $response['bed_dryer_id'] = $devicePairing->bed_dryer_id;
                }
            }
            
            return response()->json($response);
            
        } catch (\Exception $e) {
            Log::error('Error checking request status: ' . $e->getMessage());
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to check status'
            ], 500);
        }
    }

    /**
     * Check calibration request status
     */
    public function checkCalibrationStatus($requestId)
    {
        try {
            $request = MoistureCalibrationRequest::where('request_id', $requestId)->first();
            
            if (!$request) {
                return response()->json([
                    'status' => 'not_found',
                    'message' => 'Request not found'
                ], 404);
            }
            
            if ($request->iotPartner->client_id != Auth::user()->client->id) {
                return response()->json(['error' => 'Unauthorized'], 403);
            }
            
            $response = [
                'status' => $request->status,
                'calibration_offset' => $request->calibration_offset,
                'error_message' => $request->error_message
            ];
            
            if ($request->status === 'confirmed') {
                $calibration = $request->moistureSensorCalibration;
                if ($calibration) {
                    $response['current_offset'] = $calibration->calibration_offset;
                }
            }
            
            return response()->json($response);
            
        } catch (\Exception $e) {
            Log::error('Error checking calibration status: ' . $e->getMessage());
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to check status'
            ], 500);
        }
    }

    /**
     * Cancel pending request
     */
    public function cancelRequest($requestId)
    {
        try {
            $request = DevicePairingRequest::where('request_id', $requestId)->first();
            
            if (!$request) {
                return response()->json([
                    'success' => false,
                    'message' => 'Request tidak ditemukan'
                ], 404);
            }
            
            if ($request->iotPartner->client_id != Auth::user()->client->id) {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized'
                ], 403);
            }
            
            if (!in_array($request->status, ['pending', 'sent'])) {
                return response()->json([
                    'success' => false,
                    'message' => 'Request tidak dapat dibatalkan karena sudah ' . $request->status
                ], 400);
            }
            
            $request->markAsCancelled();
            
            return response()->json([
                'success' => true,
                'message' => 'Request berhasil dibatalkan.'
            ]);
            
        } catch (\Exception $e) {
            Log::error('Error cancelling request: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Cancel pending calibration request
     */
    public function cancelCalibrationRequest($requestId)
    {
        try {
            $request = MoistureCalibrationRequest::where('request_id', $requestId)->first();
            
            if (!$request) {
                return response()->json([
                    'success' => false,
                    'message' => 'Request tidak ditemukan'
                ], 404);
            }
            
            if ($request->iotPartner->client_id != Auth::user()->client->id) {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized'
                ], 403);
            }
            
            if (!in_array($request->status, ['pending', 'sent'])) {
                return response()->json([
                    'success' => false,
                    'message' => 'Request tidak dapat dibatalkan karena sudah ' . $request->status
                ], 400);
            }
            
            $request->markAsCancelled();
            
            return response()->json([
                'success' => true,
                'message' => 'Request kalibrasi berhasil dibatalkan.'
            ]);
            
        } catch (\Exception $e) {
            Log::error('Error cancelling calibration request: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get calibration history for API (with pagination)
     */
    public function getCalibrationHistory($id)
    {
        try {
            $client = Auth::user()->client;
            
            $device = IotPartner::where('client_id', $client->id)->findOrFail($id);
            
            $page = request()->get('page', 1);
            
            $history = MoistureSensorCalibration::where('iot_partner_id', $device->id)
                ->with('user')
                ->orderBy('created_at', 'desc')
                ->paginate(20);
            
            return response()->json([
                'success' => true,
                'data' => $history->items(),
                'pagination' => [
                    'total' => $history->total(),
                    'per_page' => $history->perPage(),
                    'current_page' => $history->currentPage(),
                    'last_page' => $history->lastPage(),
                    'from' => $history->firstItem(),
                    'to' => $history->lastItem()
                ]
            ]);
            
        } catch (\Exception $e) {
            Log::error('Error getting calibration history: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get status history for chart (Daily breakdown over 7 days)
     */
    public function getStatusHistory($id)
    {
        try {
            $client = Auth::user()->client;
            
            $device = IotPartner::where('client_id', $client->id)->findOrFail($id);
            
            $days = request()->get('days', 7);
            $startDate = Carbon::now()->subDays($days - 1)->startOfDay();
            $endDate = Carbon::now()->endOfDay();
            $deviceCreatedAt = $device->created_at ? $device->created_at->copy()->startOfDay() : $startDate;
            
            $logs = DeviceStatusLog::where('iot_partner_id', $device->id)
                ->whereBetween('created_at', [$startDate, $endDate])
                ->orderBy('created_at', 'asc')
                ->get();
            
            // Prepare daily chart data
            $dailyData = [];
            $currentDate = clone $startDate;
            
            while ($currentDate <= $endDate) {
                $dayStart = $currentDate->copy()->startOfDay();
                $dayEnd = $currentDate->copy()->endOfDay();
                
                $isRegistered = $dayEnd >= $deviceCreatedAt;
                
                if (!$isRegistered) {
                    $dailyData[] = [
                        'date' => $currentDate->format('Y-m-d'),
                        'label' => $currentDate->format('d/m'),
                        'day_name' => $currentDate->translatedFormat('D'),
                        'is_registered' => false,
                        'online_percentage' => 0,
                        'status_summary' => 'unregistered',
                        'online_count' => 0,
                        'offline_count' => 0
                    ];
                } else {
                    $dayLogs = $logs->filter(function($item) use ($dayStart, $dayEnd) {
                        return $item->created_at >= $dayStart && $item->created_at <= $dayEnd;
                    });
                    
                    $onlineCount = $dayLogs->where('status', 'online')->count();
                    $offlineCount = $dayLogs->where('status', 'offline')->count();
                    $totalLogs = $dayLogs->count();
                    
                    if ($totalLogs > 0) {
                        $onlinePercentage = round(($onlineCount / $totalLogs) * 100);
                        if ($onlinePercentage >= 95) {
                            $statusSummary = 'online';
                        } elseif ($onlinePercentage <= 5) {
                            $statusSummary = 'offline';
                        } else {
                            $statusSummary = 'partial';
                        }
                    } else {
                        // Jika tidak ada log khusus di hari tersebut tapi sudah terdaftar, gunakan status online device saat ini
                        $isCurrentOnline = $device->isOnline(10);
                        $onlinePercentage = $isCurrentOnline ? 100 : 0;
                        $statusSummary = $isCurrentOnline ? 'online' : 'offline';
                    }
                    
                    $dailyData[] = [
                        'date' => $currentDate->format('Y-m-d'),
                        'label' => $currentDate->format('d/m'),
                        'day_name' => $currentDate->translatedFormat('D'),
                        'is_registered' => true,
                        'online_percentage' => $onlinePercentage,
                        'status_summary' => $statusSummary,
                        'online_count' => $onlineCount,
                        'offline_count' => $offlineCount
                    ];
                }
                
                $currentDate->addDay();
            }
            
            return response()->json([
                'success' => true,
                'data' => [
                    'daily_data' => $dailyData,
                    'device_created_at' => $device->created_at ? $device->created_at->translatedFormat('d M Y') : null
                ]
            ]);
            
        } catch (\Exception $e) {
            Log::error('Error getting status history: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Helper: Check if dryer is active
     */
    protected function isDryerActive(IotPartner $device): bool
    {
        // Gunakan relasi devicePairing yang sudah difilter status PAIRED
        $pairing = $device->devicePairing;
        
        if (!$pairing) {
            return false;
        }

        $bedDryer = $pairing->bedDryer;
        if (!$bedDryer) {
            return false;
        }

        $activeDryer = $bedDryer->activeDryer;
        return $activeDryer !== null && $activeDryer->status === 'on going';
    }

    /**
     * Helper: Get pending pairing request
     */
    protected function getPendingRequest(IotPartner $device)
    {
        return DevicePairingRequest::where('iot_partner_id', $device->id)
            ->whereIn('status', ['pending', 'sent'])
            ->first();
    }

    /**
     * Helper: Get pending calibration request
     */
    protected function getPendingCalibrationRequest(IotPartner $device)
    {
        return MoistureCalibrationRequest::where('iot_partner_id', $device->id)
            ->whereIn('status', ['pending', 'sent'])
            ->first();
    }

    /**
     * Get status logs with duration for each log
     */
    public function getStatusLogsWithDuration($id)
    {
        try {
            $client = Auth::user()->client;
            $device = IotPartner::where('client_id', $client->id)->findOrFail($id);
            
            // Ambil semua logs diurutkan dari yang terlama ke terbaru
            $logsAscending = DeviceStatusLog::where('iot_partner_id', $device->id)
                ->orderBy('created_at', 'asc')
                ->get();
            
            // Filter out log berurutan yang memiliki status ter-normalisasi yang sama
            $filteredLogs = [];
            $lastNormalizedStatus = null;
            
            foreach ($logsAscending as $log) {
                $normStatus = in_array(strtolower($log->status), ['online', 'on', '1', 'true', 'active', 'yes']) ? 'online' : 'offline';
                
                if ($normStatus === $lastNormalizedStatus) {
                    continue;
                }
                
                $log->normalized_status = $normStatus;
                $filteredLogs[] = $log;
                $lastNormalizedStatus = $normStatus;
            }
            
            // Hitung durasi untuk setiap log (lama status bertahan hingga perubahan berikutnya)
            $logsWithDuration = [];
            $totalLogs = count($filteredLogs);
            
            for ($i = 0; $i < $totalLogs; $i++) {
                $currentLog = $filteredLogs[$i];
                $duration = null;
                
                // Durasi adalah selisih ke log berikutnya
                if ($i + 1 < $totalLogs) {
                    $nextLog = $filteredLogs[$i + 1];
                    $duration = (int) round($nextLog->created_at->diffInSeconds($currentLog->created_at, true));
                } else {
                    // Log terbaru, durasi dari waktu log hingga sekarang (jika device masih di status tersebut)
                    $duration = (int) round(now()->diffInSeconds($currentLog->created_at, true));
                }
                
                $logsWithDuration[] = [
                    'id' => $currentLog->id,
                    'status' => $currentLog->normalized_status,
                    'created_at' => $currentLog->created_at->toIso8601String(),
                    'duration' => $duration
                ];
            }
            
            // Balik urutannya menjadi descending (terbaru di atas)
            $logsWithDuration = array_reverse($logsWithDuration);
            
            // Paginate manual
            $page = request()->get('page', 1);
            $perPage = 20;
            $total = count($logsWithDuration);
            $offset = ($page - 1) * $perPage;
            $paginatedLogs = array_slice($logsWithDuration, $offset, $perPage);
            
            return response()->json([
                'success' => true,
                'logs' => $paginatedLogs,
                'pagination' => [
                    'total' => $total,
                    'per_page' => $perPage,
                    'current_page' => (int)$page,
                    'last_page' => ceil($total / $perPage),
                    'from' => $offset + 1,
                    'to' => min($offset + $perPage, $total)
                ]
            ]);
            
        } catch (\Exception $e) {
            Log::error('Error getting status logs with duration: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 500);
        }
    }


    /**
     * Helper method to get device data internally
     */
    private function getDeviceDataInternal(IotPartner $device)
    {
        $isOnline = $this->pairingMqttService->isDeviceOnline($device);
        $isDrying = $this->isDryerActive($device);
        $pendingRequest = $this->getPendingRequest($device);
        $pendingCalibration = $this->getPendingCalibrationRequest($device);
        
        return [
            'is_online' => $isOnline,
            'is_drying' => $isDrying,
            'has_pending_request' => $pendingRequest !== null,
            'has_pending_calibration' => $pendingCalibration !== null
        ];
    }

    public function toggleActive($id)
    {
        $client = Auth::user()->client;

        $iotPartner = IotPartner::where('client_id', $client->id)->findOrFail($id);

        $newStatus = !$iotPartner->is_active;

        if (!$newStatus && $iotPartner->hasActiveDryerSession()) {
            return back()->with('error', 'Perangkat IoT tidak dapat dinonaktifkan karena sedang terpasang pada bed dryer yang melakukan proses pengeringan.');
        }

        $iotPartner->update(['is_active' => $newStatus]);

        $statusText = $newStatus ? 'diaktifkan' : 'dinonaktifkan';
        return back()->with('success', "Device IoT Partner berhasil {$statusText}.");
    }
}