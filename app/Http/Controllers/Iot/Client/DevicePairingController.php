<?php

namespace App\Http\Controllers\Iot\Client;

use App\Http\Controllers\Controller;
use App\Models\BedDryer;
use App\Models\DevicePairing;
use App\Models\IotPartner;
use App\Services\DevicePairingMqttService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class DevicePairingController extends Controller
{
    protected $pairingMqttService;

    public function __construct(DevicePairingMqttService $pairingMqttService)
    {
        $this->pairingMqttService = $pairingMqttService;
    }

    public function index()
    {
        $client = Auth::user()->client;
        
        $assignedDevices = IotPartner::where('client_id', $client->id)
            ->with(['iotDevice.iotType', 'devicePairing.bedDryer.warehouse.address'])
            ->get();
        
        // Tambahkan status pending request untuk setiap device
        foreach ($assignedDevices as $device) {
            $device->pending_request = $this->pairingMqttService->getPendingRequest($device);
            $device->is_online = $this->pairingMqttService->isDeviceOnline($device);
        }
        
        return view('iot.client.device_pairings.index', compact('assignedDevices'));
    }

    /**
     * Get initial data for WebSocket real-time updates
     */
    public function getInitialData(Request $request)
    {
        try {
            $client = Auth::user()->client;
            
            if (!$client) {
                return response()->json([
                    'success' => false,
                    'message' => 'Client not found'
                ], 404);
            }
            
            $assignedDevices = IotPartner::where('client_id', $client->id)
                ->with(['iotDevice.iotType', 'devicePairing.bedDryer.warehouse.address'])
                ->get();
            
            $devices = [];
            
            foreach ($assignedDevices as $device) {
                try {
                    $pendingRequest = $this->pairingMqttService->getPendingRequest($device);
                    $isOnline = $this->pairingMqttService->isDeviceOnline($device);
                    $isPaired = $device->devicePairing !== null;
                    
                    $devices[] = [
                        'id' => $device->id,
                        'device_name' => $device->iotDevice->device_name ?? 'Unknown Device',
                        'device_type' => $device->iotDevice->iotType->name ?? 'Unknown Type',
                        'status' => $device->status ?? 'off',
                        'is_online' => $isOnline,
                        'is_paired' => $isPaired,
                        'is_active' => $device->is_active,
                        'last_seen_at' => $device->last_seen_at ? $device->last_seen_at->toIso8601String() : null,
                        'has_pending_request' => $pendingRequest !== null,
                        'pending_request' => $pendingRequest ? [
                            'request_id' => $pendingRequest->request_id,
                            'action' => $pendingRequest->action,
                            'status' => $pendingRequest->status,
                            'created_at' => $pendingRequest->created_at ? $pendingRequest->created_at->toIso8601String() : null
                        ] : null,
                        'pairing' => $device->devicePairing ? [
                            'id' => $device->devicePairing->id,
                            'bed_dryer_id' => $device->devicePairing->bed_dryer_id,
                            'bed_dryer_name' => $device->devicePairing->bedDryer->name ?? null,
                            'warehouse_name' => $device->devicePairing->bedDryer->warehouse->name ?? 'Unknown Warehouse',
                            'paired_at' => $device->devicePairing->created_at ? $device->devicePairing->created_at->toIso8601String() : null
                        ] : null
                    ];
                } catch (\Exception $e) {
                    Log::error('Error processing device: ' . $e->getMessage(), [
                        'device_id' => $device->id
                    ]);
                    // Skip this device but continue with others
                    continue;
                }
            }
            
            $stats = [
                'total' => count($devices),
                'online' => collect($devices)->where('is_online', true)->count(),
                'offline' => collect($devices)->where('is_online', false)->count(),
                'paired' => collect($devices)->where('is_paired', true)->count()
            ];
            
            return response()->json([
                'success' => true,
                'devices' => $devices,
                'stats' => $stats
            ]);
            
        } catch (\Exception $e) {
            Log::error('Error in getInitialData: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString()
            ]);
            
            return response()->json([
                'success' => false,
                'message' => 'Failed to load initial data: ' . $e->getMessage()
            ], 500);
        }
    }

    public function create(IotPartner $iotPartner)
    {
        // Validasi kepemilikan
        if ($iotPartner->client_id != Auth::user()->client->id) {
            abort(403);
        }

        if (!$iotPartner->is_active) {
            return redirect()->route('iot.client.device_pairings.index')
                ->with('error', 'Device IoT Partner status nonaktif.');
        }

        // Cek apakah sudah berpasang
        if ($iotPartner->devicePairing) {
            return redirect()->route('iot.client.device_pairings.index')
                ->with('error', 'Device sudah berpasang di bed dryer tertentu');
        }

        if (!$this->pairingMqttService->isDeviceOnline($iotPartner)) {
            return redirect()->route('iot.client.device_pairings.index')
                ->with('error', 'Device sedang offline. Silakan pastikan device menyala dan terhubung ke internet.');
        }

        // Cek apakah ada request pending
        $pendingRequest = $this->pairingMqttService->getPendingRequest($iotPartner);
        if ($pendingRequest) {
            return redirect()->route('iot.client.device_pairings.index')
                ->with('warning', 'Terdapat request instalasi yang sedang diproses. Silakan tunggu.');
        }

        $client = Auth::user()->client;
        
        $bedDryers = BedDryer::where('is_active', true)
            ->whereHas('warehouse', function($q) {
                $q->where('is_active', true);
            })
            ->whereHas('warehouse.address', function($q) use ($client) {
                $q->where('client_id', $client->id)
                  ->where('is_active', true);
            })->with('warehouse.address')->get();
        
        return view('iot.client.device_pairings.create', compact('iotPartner', 'bedDryers'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'iot_partner_id' => 'required|exists:iot_partners,id',
            'bed_dryer_id' => 'required|exists:bed_dryers,id'
        ]);
        
        $iotPartner = IotPartner::find($validated['iot_partner_id']);
        
        // Validasi kepemilikan
        if ($iotPartner->client_id != Auth::user()->client->id) {
            if ($request->ajax()) {
                return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
            }
            abort(403);
        }

        if (!$iotPartner->is_active) {
            if ($request->ajax()) {
                return response()->json(['success' => false, 'message' => 'Device IoT Partner status nonaktif. Tidak dapat melakukan instalasi.'], 400);
            }
            return back()->with('error', 'Device IoT Partner status nonaktif. Tidak dapat melakukan instalasi.');
        }
        
        // Cek apakah sudah berpasang
        if ($iotPartner->devicePairing) {
            if ($request->ajax()) {
                return response()->json(['success' => false, 'message' => 'Device sudah berpasang!']);
            }
            return back()->with('error', 'Device sudah berpasang!');
        }
        
        // Cek apakah device online
        if (!$this->pairingMqttService->isDeviceOnline($iotPartner)) {
            if ($request->ajax()) {
                return response()->json(['success' => false, 'message' => 'Device sedang offline. Silakan pastikan device menyala dan terhubung ke internet.']);
            }
            return back()->with('error', 'Device sedang offline. Silakan pastikan device menyala dan terhubung ke internet.');
        }
        
        // Cek apakah bed dryer milik client ini dan aktif
        $bedDryer = BedDryer::find($validated['bed_dryer_id']);
        if ($bedDryer->warehouse->address->client_id != Auth::user()->client->id) {
            if ($request->ajax()) {
                return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
            }
            abort(403);
        }

        if (!$bedDryer->is_active || !$bedDryer->warehouse->is_active || !$bedDryer->warehouse->address->is_active) {
            if ($request->ajax()) {
                return response()->json(['success' => false, 'message' => 'Bed Dryer nonaktif tidak dapat dipasangkan dengan device IoT baru.'], 400);
            }
            return back()->with('error', 'Bed Dryer nonaktif tidak dapat dipasangkan dengan device IoT baru.');
        }
        
        // Kirim request pair ke device via MQTT
        $pairRequest = $this->pairingMqttService->requestPair($iotPartner, $bedDryer);
        
        // Simpan / update relasi di database agar data tersimpan permanen di DB
        \App\Models\PairedDevice::updateOrCreate(
            ['iot_partner_id' => $validated['iot_partner_id']],
            ['bed_dryer_id' => $validated['bed_dryer_id']]
        );

        DevicePairing::where('iot_partner_id', $validated['iot_partner_id'])
            ->whereIn('pairing_status', [DevicePairing::STATUS_PAIRED, 'paired', 'installed'])
            ->update(['pairing_status' => DevicePairing::STATUS_UNPAIRED]);

        DevicePairing::create([
            'iot_partner_id' => $validated['iot_partner_id'],
            'bed_dryer_id' => $validated['bed_dryer_id'],
            'pairing_status' => DevicePairing::STATUS_PAIRED,
            'is_success' => true
        ]);
        
        if ($request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => 'Request instalasi telah dikirim ke device. Berhasil diperbarui.',
                'request_id' => $pairRequest ? $pairRequest->request_id : null
            ]);
        }
        
        return redirect()->route('iot.client.device_pairings.index')
            ->with('info', 'Request instalasi telah dikirim ke device.');
    }

    public function destroy($id, Request $request)
    {
        $devicePairing = $id instanceof DevicePairing ? $id : DevicePairing::find($id);
        if (!$devicePairing) {
            $devicePairing = DevicePairing::where('iot_partner_id', $id)->first();
        }
        if (!$devicePairing) {
            $iotPartner = IotPartner::find($id);
            if ($iotPartner && $iotPartner->devicePairing) {
                $devicePairing = $iotPartner->devicePairing;
            }
        }

        if (!$devicePairing) {
            // Jika deviceId valid tapi tidak ada pairing di device_pairings, coba cari IotPartner
            $iotPartner = IotPartner::find($id);
            if (!$iotPartner) {
                if ($request->ajax()) {
                    return response()->json(['success' => false, 'message' => 'Data pairing / Perangkat tidak ditemukan.'], 404);
                }
                return back()->with('error', 'Data pairing / Perangkat tidak ditemukan.');
            }
        } else {
            $iotPartner = $devicePairing->iotPartner;
        }
        
        // Validasi kepemilikan
        if ($iotPartner->client_id != Auth::user()->client->id) {
            if ($request->ajax()) {
                return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
            }
            abort(403);
        }
        
        // Cek apakah device online
        if (!$this->pairingMqttService->isDeviceOnline($iotPartner)) {
            if ($request->ajax()) {
                return response()->json(['success' => false, 'message' => 'Device sedang offline. Tidak dapat melakukan unpair.']);
            }
            return back()->with('error', 'Device sedang offline. Tidak dapat melakukan unpair.');
        }
        
        // Cek apakah ada request pending
        $pendingRequest = $this->pairingMqttService->getPendingRequest($iotPartner);
        if ($pendingRequest) {
            if ($request->ajax()) {
                return response()->json(['success' => false, 'message' => 'Terdapat request yang sedang diproses. Silakan tunggu.']);
            }
            return back()->with('warning', 'Terdapat request yang sedang diproses. Silakan tunggu.');
        }
        
        // Kirim request unpair ke device via MQTT
        $unpairRequest = $this->pairingMqttService->requestUnpair($iotPartner, $devicePairing);
        
        // Hapus relasi pivot di tabel database (paired_devices & device_pairings) agar perubahan tersimpan permanen di DB saat refresh
        \App\Models\PairedDevice::where('iot_partner_id', $iotPartner->id)->delete();

        DevicePairing::where('iot_partner_id', $iotPartner->id)->update([
            'pairing_status' => DevicePairing::STATUS_UNPAIRED,
            'is_success' => true
        ]);
        
        if ($request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => 'Request unpair telah berhasil diproses dan disimpan di database.',
                'request_id' => $unpairRequest ? $unpairRequest->request_id : null
            ]);
        }
        
        return redirect()->route('iot.client.device_pairings.index')
            ->with('info', 'Request unpair telah berhasil diproses.');
    }

    /**
     * Cek status request
     */
    public function checkRequestStatus($requestId)
    {
        try {
            $request = \App\Models\DevicePairingRequest::where('request_id', $requestId)->first();
            
            if (!$request) {
                return response()->json([
                    'status' => 'not_found',
                    'message' => 'Request not found'
                ], 404);
            }
            
            // Validasi kepemilikan
            if ($request->iotPartner->client_id != Auth::user()->client->id) {
                return response()->json(['error' => 'Unauthorized'], 403);
            }

            // Check non-blocking timeout
            if (($request->isPending() || $request->isSent()) && $request->timeout_at && now()->greaterThanOrEqualTo($request->timeout_at)) {
                $this->pairingMqttService->handleTimeout($request);
                $request->refresh();
            }
            
            $response = [
                'status' => $request->status,
                'action' => $request->action,
                'created_at' => $request->created_at,
                'sent_at' => $request->sent_at,
                'confirmed_at' => $request->confirmed_at,
                'error_message' => $request->error_message
            ];
            
            // Jika sudah confirmed, cek apakah device pairing sudah ada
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
     * Batalkan request
     */
    public function cancelRequest($requestId, Request $request)
    {
        try {
            $requestModel = \App\Models\DevicePairingRequest::where('request_id', $requestId)->first();
            
            if (!$requestModel) {
                if ($request->ajax()) {
                    return response()->json(['success' => false, 'message' => 'Request tidak ditemukan']);
                }
                return back()->with('error', 'Request tidak ditemukan');
            }
            
            // Validasi kepemilikan
            if ($requestModel->iotPartner->client_id != Auth::user()->client->id) {
                if ($request->ajax()) {
                    return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
                }
                abort(403);
            }
            
            // Hanya bisa membatalkan request yang masih pending/sent
            if (!in_array($requestModel->status, ['pending', 'sent'])) {
                if ($request->ajax()) {
                    return response()->json(['success' => false, 'message' => 'Request tidak dapat dibatalkan karena sudah ' . $requestModel->status]);
                }
                return back()->with('error', 'Request tidak dapat dibatalkan karena sudah ' . $requestModel->status);
            }
            
            $requestModel->markAsCancelled();
            
            $devicePairing = $requestModel->devicePairing;
            if ($devicePairing) {
                $devicePairing->update(['is_success' => false]);
            }
            
            if ($request->ajax()) {
                return response()->json(['success' => true, 'message' => 'Request instalasi berhasil dibatalkan.']);
            }
            
            return back()->with('success', 'Request instalasi berhasil dibatalkan.');
            
        } catch (\Exception $e) {
            Log::error('Error cancelling request: ' . $e->getMessage());
            return response()->json(['success' => false, 'message' => 'Terjadi kesalahan: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Retry request yang gagal
     */
    public function retryRequest($requestId)
    {
        $request = \App\Models\DevicePairingRequest::where('request_id', $requestId)->first();
        
        if (!$request) {
            return back()->with('error', 'Request tidak ditemukan');
        }
        
        // Validasi kepemilikan
        if ($request->iotPartner->client_id != Auth::user()->client->id) {
            abort(403);
        }
        
        $success = $this->pairingMqttService->retryRequest($request);
        
        if ($success) {
            return back()->with('info', 'Request dikirim ulang. Menunggu konfirmasi dari device...');
        } else {
            return back()->with('error', 'Gagal mengirim ulang request. Maksimal percobaan telah tercapai atau device offline.');
        }
    }
}