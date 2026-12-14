<?php

namespace App\Http\Controllers\Iot\Client;

use App\Http\Controllers\Controller;
use App\Models\IotPartner;
use App\Models\KategoriKedalamanGabah;
use App\Models\MoistureCalibrationRequest;
use App\Models\MoistureSensorCalibration;
use App\Models\Pemeriksaan;
use App\Services\MoistureCalibrationMqttService;
use App\Services\MoistureExponentialCalibrationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use InvalidArgumentException;

class MoistureCalibrationController extends Controller
{
    protected $calibrationMqttService;

    public function __construct(MoistureCalibrationMqttService $calibrationMqttService)
    {
        $this->calibrationMqttService = $calibrationMqttService;
    }

    /**
     * Display list of devices that can be calibrated (only Spr/IoT Type ID 1)
     */
    public function index()
    {
        $client = Auth::user()->client;

        $devices = IotPartner::where('client_id', $client->id)
            ->whereHas('iotDevice.iotType', function($query) {
                $query->where('id', 1);
            })
            ->with(['iotDevice.iotType', 'devicePairing.bedDryer.activeDryer'])
            ->get();

        foreach ($devices as $device) {
            $device->current_offset = MoistureSensorCalibration::getCurrentOffset($device->id);
            $device->is_online = $this->calibrationMqttService->isDeviceOnline($device);
            $device->is_paired = $device->devicePairing !== null;
            $device->is_drying = $this->calibrationMqttService->isDryerActive($device);
            $device->pending_request = $this->calibrationMqttService->getPendingRequest($device);
            
            $device->calibration_history = MoistureSensorCalibration::where('iot_partner_id', $device->id)
                ->with('user')
                ->orderBy('created_at', 'desc')
                ->limit(10)
                ->get();
        }

        return view('iot.client.moisture_calibration.index', compact('devices'));
    }

    /**
     * Show calibration form for specific device
     */
    public function create(IotPartner $iotPartner)
    {
        $client = Auth::user()->client;
        if ($iotPartner->client_id != $client->id) {
            abort(403);
        }

        $iotTypeId = $iotPartner->iotDevice->iot_type_id ?? null;
        if ($iotTypeId != 1) {
            return redirect()->route('iot.client.moisture_calibration.index')
                ->with('error', 'Kalibrasi moisture hanya tersedia untuk device tipe Spr.');
        }

        if (!$this->calibrationMqttService->isDeviceOnline($iotPartner)) {
            return redirect()->route('iot.client.moisture_calibration.index')
                ->with('error', 'Device sedang offline. Kalibrasi tidak dapat dilakukan.');
        }

        $pendingRequest = $this->calibrationMqttService->getPendingRequest($iotPartner);
        if ($pendingRequest) {
            return redirect()->route('iot.client.moisture_calibration.index')
                ->with('warning', 'Terdapat request kalibrasi yang sedang diproses. Silakan tunggu.');
        }

        $isDrying = $this->calibrationMqttService->isDryerActive($iotPartner);
        if ($isDrying) {
            return redirect()->route('iot.client.moisture_calibration.index')
                ->with('error', 'Device sedang melakukan proses pengeringan. Kalibrasi tidak dapat dilakukan. Silakan tunggu hingga proses pengeringan selesai.');
        }

        $currentOffset = MoistureSensorCalibration::getCurrentOffset($iotPartner->id);
        $expService = app(MoistureExponentialCalibrationService::class);
        $profiles = $expService->ensureProfilesForPartner($iotPartner);
        $latestMedianAdc = $expService->resolveLatestMedianAdc($iotPartner);

        $pointsCount30 = Pemeriksaan::where('iot_partner_id', $iotPartner->id)
            ->where('id_kategori_kedalaman_gabah', $profiles['low']->id_kategori_kedalaman_gabah)
            ->where('is_active_for_curve', true)
            ->count();
        $pointsCount47 = Pemeriksaan::where('iot_partner_id', $iotPartner->id)
            ->where('id_kategori_kedalaman_gabah', $profiles['high']->id_kategori_kedalaman_gabah)
            ->where('is_active_for_curve', true)
            ->count();
        
        $isPaired = $iotPartner->devicePairing !== null;
        $pairingInfo = $isPaired ? 
            'Device berpasang di Bed Dryer: ' . ($iotPartner->devicePairing->bedDryer->warehouse->name ?? '-') : 
            'Device belum berpasang. Kalibrasi tetap dapat dilakukan.';

        return view('iot.client.moisture_calibration.create', compact(
            'iotPartner',
            'currentOffset',
            'pairingInfo',
            'isPaired',
            'profiles',
            'latestMedianAdc',
            'pointsCount30',
            'pointsCount47'
        ));
    }

    /**
     * Send calibration request
     */
    public function store(Request $request, IotPartner $iotPartner)
    {
        $client = Auth::user()->client;
        if ($iotPartner->client_id != $client->id) {
            if ($request->ajax()) {
                return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
            }
            abort(403);
        }

        $iotTypeId = $iotPartner->iotDevice->iot_type_id ?? null;
        if ($iotTypeId != 1) {
            if ($request->ajax()) {
                return response()->json(['success' => false, 'message' => 'Kalibrasi moisture hanya tersedia untuk device tipe Spr.']);
            }
            return back()->with('error', 'Kalibrasi moisture hanya tersedia untuk device tipe Spr.');
        }

        $validated = $request->validate([
            'calibration_offset' => 'required|numeric|between:-50,50'
        ]);

        $calibrationOffset = (float) $validated['calibration_offset'];

        if (!$this->calibrationMqttService->isDeviceOnline($iotPartner)) {
            if ($request->ajax()) {
                return response()->json(['success' => false, 'message' => 'Device sedang offline. Kalibrasi tidak dapat dilakukan.']);
            }
            return back()->with('error', 'Device sedang offline. Kalibrasi tidak dapat dilakukan.');
        }

        $pendingRequest = $this->calibrationMqttService->getPendingRequest($iotPartner);
        if ($pendingRequest) {
            if ($request->ajax()) {
                return response()->json(['success' => false, 'message' => 'Terdapat request kalibrasi yang sedang diproses. Silakan tunggu.']);
            }
            return back()->with('warning', 'Terdapat request kalibrasi yang sedang diproses. Silakan tunggu.');
        }

        $isDrying = $this->calibrationMqttService->isDryerActive($iotPartner);
        if ($isDrying) {
            if ($request->ajax()) {
                return response()->json(['success' => false, 'message' => 'Device sedang melakukan proses pengeringan. Kalibrasi tidak dapat dilakukan. Silakan tunggu hingga proses pengeringan selesai.']);
            }
            return back()->with('error', 'Device sedang melakukan proses pengeringan. Kalibrasi tidak dapat dilakukan. Silakan tunggu hingga proses pengeringan selesai.');
        }

        // Send calibration request via MQTT with Auth::id()
        $calibrationRequest = $this->calibrationMqttService->requestCalibration($iotPartner, $calibrationOffset, Auth::id());

        if (!$calibrationRequest) {
            if ($request->ajax()) {
                return response()->json(['success' => false, 'message' => 'Gagal mengirim request kalibrasi. Silakan coba lagi.']);
            }
            return back()->with('error', 'Gagal mengirim request kalibrasi. Silakan coba lagi.');
        }

        if ($request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => 'Request kalibrasi telah dikirim ke device. Menunggu konfirmasi...',
                'request_id' => $calibrationRequest->request_id
            ]);
        }

        return redirect()->route('iot.client.moisture_calibration.index')
            ->with('info', 'Request kalibrasi telah dikirim ke device. Menunggu konfirmasi dari device...');
    }

    /**
     * Check calibration request status
     */
    public function checkStatus($requestId)
    {
        $request = MoistureCalibrationRequest::where('request_id', $requestId)->first();

        if (!$request) {
            return response()->json([
                'status' => 'not_found',
                'message' => 'Request not found'
            ], 404);
        }

        $client = Auth::user()->client;
        if ($request->iotPartner->client_id != $client->id) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $response = [
            'status' => $request->status,
            'action' => $request->action,
            'calibration_offset' => $request->calibration_offset,
            'created_at' => $request->created_at,
            'sent_at' => $request->sent_at,
            'confirmed_at' => $request->confirmed_at,
            'error_message' => $request->error_message
        ];

        if ($request->status === 'confirmed') {
            $calibration = $request->moistureSensorCalibration;
            if ($calibration) {
                $response['current_offset'] = $calibration->calibration_offset;
            }
        }

        return response()->json($response);
    }

    /**
     * Cancel pending calibration request
     */
    public function cancelRequest($requestId)
    {
        $request = MoistureCalibrationRequest::where('request_id', $requestId)->first();
        
        if (!$request) {
            if (request()->ajax()) {
                return response()->json(['success' => false, 'message' => 'Request tidak ditemukan']);
            }
            return back()->with('error', 'Request tidak ditemukan');
        }

        $client = Auth::user()->client;
        if ($request->iotPartner->client_id != $client->id) {
            if (request()->ajax()) {
                return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
            }
            abort(403);
        }

        if (!in_array($request->status, ['pending', 'sent'])) {
            if (request()->ajax()) {
                return response()->json(['success' => false, 'message' => 'Request tidak dapat dibatalkan karena sudah ' . $request->status]);
            }
            return back()->with('error', 'Request tidak dapat dibatalkan karena sudah ' . $request->status);
        }

        $request->markAsCancelled();
        if ($request->moistureSensorCalibration) {
            $request->moistureSensorCalibration->update(['is_success' => false]);
        }

        if (request()->ajax()) {
            return response()->json(['success' => true, 'message' => 'Request kalibrasi berhasil dibatalkan.']);
        }

        return back()->with('success', 'Request kalibrasi berhasil dibatalkan.');
    }

    /**
     * Retry failed calibration request
     */
    public function retryRequest($requestId)
    {
        $request = MoistureCalibrationRequest::where('request_id', $requestId)->first();

        if (!$request) {
            return back()->with('error', 'Request tidak ditemukan');
        }

        $client = Auth::user()->client;
        if ($request->iotPartner->client_id != $client->id) {
            abort(403);
        }

        $success = $this->calibrationMqttService->retryCalibration($request);

        if ($success) {
            return back()->with('info', 'Request kalibrasi dikirim ulang. Menunggu konfirmasi dari device...');
        } else {
            return back()->with('error', 'Gagal mengirim ulang request. Maksimal percobaan telah tercapai atau device offline.');
        }
    }

    /**
     * Get calibration history for a device (API endpoint)
     */
    public function getHistory(IotPartner $iotPartner)
    {
        $client = Auth::user()->client;
        if ($iotPartner->client_id != $client->id) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $history = MoistureSensorCalibration::where('iot_partner_id', $iotPartner->id)
            ->with('user')
            ->orderBy('created_at', 'desc')
            ->get()
            ->map(function($item) {
                return [
                    'id' => $item->id,
                    'user_name' => $item->user->name ?? 'System',
                    'calibration_offset' => $item->calibration_offset,
                    'is_success' => $item->is_success,
                    'status_text' => $item->is_success === true ? 'Berhasil' : ($item->is_success === false ? 'Gagal' : 'Pending'),
                    'calibrated_at' => $item->created_at ? $item->created_at->format('Y-m-d H:i:s') : '-'
                ];
            });

        return response()->json([
            'success' => true,
            'data' => $history
        ]);
    }
    
    /**
     * Get device data as JSON for auto refresh
     */
    public function getData()
    {
        $client = Auth::user()->client;

        $devices = IotPartner::where('client_id', $client->id)
            ->whereHas('iotDevice.iotType', function($query) {
                $query->where('id', 1);
            })
            ->with(['iotDevice.iotType', 'devicePairing.bedDryer.activeDryer'])
            ->get();

        $devicesData = [];
        foreach ($devices as $device) {
            $devicesData[] = [
                'id' => $device->id,
                'name' => $device->iotDevice->device_name ?? 'Unknown',
                'is_online' => $this->calibrationMqttService->isDeviceOnline($device),
                'is_paired' => $device->devicePairing !== null,
                'is_drying' => $this->calibrationMqttService->isDryerActive($device),
                'current_offset' => MoistureSensorCalibration::getCurrentOffset($device->id),
                'has_pending_request' => $this->calibrationMqttService->getPendingRequest($device) !== null,
                'pending_request_id' => $this->calibrationMqttService->getPendingRequest($device)?->request_id
            ];
        }

        return response()->json([
            'success' => true,
            'devices' => $devicesData,
            'last_update' => now()->toDateTimeString()
        ]);
    }

    /**
     * Get real-time data for WebSocket
     */
    public function getRealtimeData()
    {
        $client = Auth::user()->client;
        
        $devices = IotPartner::where('client_id', $client->id)
            ->whereHas('iotDevice.iotType', function($query) {
                $query->where('id', 1);
            })
            ->with(['iotDevice.iotType', 'devicePairing.bedDryer.activeDryer'])
            ->get();
        
        $devicesData = [];
        foreach ($devices as $device) {
            $devicesData[] = [
                'id' => $device->id,
                'name' => $device->iotDevice->device_name ?? 'Unknown',
                'is_online' => $this->calibrationMqttService->isDeviceOnline($device),
                'is_paired' => $device->devicePairing !== null,
                'is_drying' => $this->calibrationMqttService->isDryerActive($device),
                'current_offset' => MoistureSensorCalibration::getCurrentOffset($device->id),
                'has_pending_request' => $this->calibrationMqttService->getPendingRequest($device) !== null,
                'pending_request_id' => $this->calibrationMqttService->getPendingRequest($device)?->request_id,
                'pending_request_action' => $this->calibrationMqttService->getPendingRequest($device)?->action
            ];
        }
        
        return response()->json([
            'success' => true,
            'devices' => $devicesData,
            'last_update' => now()->toIso8601String()
        ]);
    }

    /**
     * Get exponential calibration profiles (30 cm & 47 cm) and active curve points for an IoT partner.
     */
    public function getProfiles(IotPartner $iotPartner): JsonResponse
    {
        $client = Auth::user()->client;
        if ($iotPartner->client_id !== $client->id) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }

        $expService = app(MoistureExponentialCalibrationService::class);
        $profiles = $expService->ensureProfilesForPartner($iotPartner);
        $latestMedianAdc = $expService->resolveLatestMedianAdc($iotPartner);

        $points30 = Pemeriksaan::where('iot_partner_id', $iotPartner->id)
            ->where('id_kategori_kedalaman_gabah', $profiles['low']->id_kategori_kedalaman_gabah)
            ->where('is_active_for_curve', true)
            ->orderByDesc('id')
            ->get();

        $points47 = Pemeriksaan::where('iot_partner_id', $iotPartner->id)
            ->where('id_kategori_kedalaman_gabah', $profiles['high']->id_kategori_kedalaman_gabah)
            ->where('is_active_for_curve', true)
            ->orderByDesc('id')
            ->get();

        return response()->json([
            'success' => true,
            'latest_median_adc' => $latestMedianAdc,
            'profiles' => [
                'low' => $profiles['low'],
                'high' => $profiles['high'],
                'low_cm' => $profiles['low_cm'],
                'high_cm' => $profiles['high_cm'],
            ],
            'active_points_count' => [
                'low' => $points30->count(),
                'high' => $points47->count(),
            ],
            'min_mode_a_points' => MoistureExponentialCalibrationService::MIN_MODE_A_POINTS,
        ]);
    }

    /**
     * Execute Mode B (1-Point Live Trim) from the dedicated calibration menu and push via MQTT.
     */
    public function storeModeB(Request $request, IotPartner $iotPartner): JsonResponse|RedirectResponse
    {
        $client = Auth::user()->client;
        if ($iotPartner->client_id !== $client->id) {
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
            }
            abort(403);
        }

        $validated = $request->validate([
            'depth_meter' => 'required|numeric|min:0.05|max:5.00',
            'ar_device' => 'required|string|in:AR1,AR2,NONE',
            'median_adc' => 'nullable|numeric|min:0|max:4095',
            'ar_bawah' => 'required|array|min:1',
            'ar_bawah.*' => 'required|numeric|min:1|max:100',
            'ar_atas' => 'nullable|array',
            'ar_atas.*' => 'nullable|numeric|min:1|max:100',
            'phase' => 'nullable|string|max:30',
        ]);

        $expService = app(MoistureExponentialCalibrationService::class);
        $medianAdc = isset($validated['median_adc']) && $validated['median_adc'] !== null
            ? (float) $validated['median_adc']
            : $expService->resolveLatestMedianAdc($iotPartner);

        if ($medianAdc === null) {
            $msg = 'Median ADC belum tersedia dari perangkat. Masukkan Median ADC secara manual atau tunggu data sensor masuk.';
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json(['success' => false, 'message' => $msg], 422);
            }

            return back()->with('error', $msg);
        }

        try {
            $depthMeter = (float) $validated['depth_meter'];
            $result = $expService->applyModeB(
                iotPartner: $iotPartner,
                medianAdc: $medianAdc,
                bottomReadings: $validated['ar_bawah'],
                topReadings: $validated['ar_atas'] ?? [],
                arDevice: $validated['ar_device'],
                depthMeter: $depthMeter,
                dryerId: null,
                devicePairingId: $iotPartner->devicePairing?->id,
                userId: Auth::id(),
                phase: $validated['phase'] ?? 'pre dry'
            );

            $calibRequest = $this->calibrationMqttService->sendExponentialProfile(
                iotPartner: $iotPartner,
                profile: $result['profile'],
                action: MoistureCalibrationRequest::ACTION_MODE_B,
                compensation: $result['compensation'],
                calibration: $result['calibration'],
                pileHeightCm: $depthMeter * 100.0
            );

            $payload = [
                'success' => true,
                'message' => 'Kalibrasi Mode B berhasil dihitung dan dikirim ke ESP32.',
                'request_id' => $calibRequest?->request_id,
                'profile' => $result['profile'],
                'reference' => $result['reference'],
            ];

            if ($request->ajax() || $request->wantsJson()) {
                return response()->json($payload);
            }

            return back()->with('success', $payload['message']);
        } catch (InvalidArgumentException $e) {
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
            }

            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * Execute Mode A (Full Exponential Curve Refit from M >= 3 active pemeriksaan points) and push via MQTT.
     */
    public function refitModeA(Request $request, IotPartner $iotPartner): JsonResponse|RedirectResponse
    {
        $client = Auth::user()->client;
        if ($iotPartner->client_id !== $client->id) {
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
            }
            abort(403);
        }

        $validated = $request->validate([
            'depth_meter' => 'required|numeric|min:0.05|max:5.00',
        ]);

        $expService = app(MoistureExponentialCalibrationService::class);
        $depthMeter = (float) $validated['depth_meter'];

        try {
            $result = $expService->applyModeA($iotPartner, $depthMeter);

            $calibRequest = $this->calibrationMqttService->sendExponentialProfile(
                iotPartner: $iotPartner,
                profile: $result['profile'],
                action: MoistureCalibrationRequest::ACTION_MODE_A,
                pileHeightCm: $depthMeter * 100.0
            );

            $payload = [
                'success' => true,
                'message' => 'Kurva eksponensial (Mode A) berhasil dihitung ulang dan dikirim ke ESP32.',
                'request_id' => $calibRequest?->request_id,
                'profile' => $result['profile'],
                'fit' => $result['fit'],
            ];

            if ($request->ajax() || $request->wantsJson()) {
                return response()->json($payload);
            }

            return back()->with('success', $payload['message']);
        } catch (InvalidArgumentException $e) {
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
            }

            return back()->with('error', $e->getMessage());
        }
    }
}