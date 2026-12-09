<?php

namespace App\Http\Controllers\Iot\Admin;

use App\Http\Controllers\Controller;
use App\Models\IotDevice;
use App\Models\Client;
use App\Models\DeviceClaimRequest;
use App\Services\DeviceClaimMqttService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class DeviceClaimWebAdminController extends Controller
{
    protected $claimMqttService;
    
    public function __construct(DeviceClaimMqttService $claimMqttService)
    {
        $this->claimMqttService = $claimMqttService;
    }
    
    /**
     * Index page - daftar device online
     */
    public function index()
    {
        $clients = Client::with('user')->get();
        return view('iot.admin.device_claim_web_admin.index', compact('clients'));
    }
    
    /**
     * API endpoint untuk mendapatkan data device secara real-time
     */
    public function getDevicesData()
    {
        $cutoff = \Carbon\Carbon::now()->subSeconds(10);

        // Device yang benar-benar online (last_ping_at dalam 10 detik terakhir) dan belum di claim atau sedang pending claim
        $availableDevices = IotDevice::where('status', '!=', IotDevice::STATUS_CLAIMED)
            ->whereNotNull('last_ping_at')
            ->where('last_ping_at', '>=', $cutoff)
            ->where(function($query) {
                $query->whereDoesntHave('iotPartner')
                    ->orWhereHas('iotPartner', function($q) {
                        $q->where('status', 'offline')->whereNull('last_seen_at');
                    });
            })
            ->with(['iotType', 'claimRequests' => function($q) {
                $q->whereIn('status', ['pending', 'sent'])->latest();
            }])
            ->get()
            ->map(function($device) {
                $pendingRequest = $device->claimRequests->first();
                $isPending = $pendingRequest !== null;
                return [
                    'id' => $device->id,
                    'device_name' => $device->device_name,
                    'iot_type' => $device->iotType->name ?? 'Unknown',
                    'status' => $device->status,
                    'status_text' => $isPending ? 'Pending Confirmation' : $device->getStatusTextAttribute(),
                    'status_badge' => $isPending ? 'bg-yellow-100 text-yellow-700' : $device->getStatusBadgeClassAttribute(),
                    'last_ping_at' => $device->last_ping_at ? $device->last_ping_at->diffForHumans() : '-',
                    'last_ping_raw' => $device->last_ping_at,
                    'is_online' => $device->isOnline(),
                    'is_pending' => $isPending,
                    'request_id' => $isPending ? $pendingRequest->request_id : null,
                    'client_name' => $isPending ? ($pendingRequest->client->user->name ?? '-') : null,
                    'rmu_name' => $isPending ? ($pendingRequest->client->rmu_name ?? '-') : null,
                ];
            });
        
        // Device yang sudah di claim
        $claimedDevices = IotDevice::where('status', IotDevice::STATUS_CLAIMED)
            ->with(['iotType', 'iotPartner.client.user'])
            ->get()
            ->map(function($device) {
                $partner = $device->iotPartner;
                return [
                    'id' => $device->id,
                    'device_name' => $device->device_name,
                    'iot_type' => $device->iotType->name ?? 'Unknown',
                    'client_name' => $partner->client->user->name ?? '-',
                    'rmu_name' => $partner->client->rmu_name ?? '-',
                    'client_id' => $partner->client->id ?? null,
                    'status' => $device->status,
                    'status_text' => $device->getStatusTextAttribute(),
                    'status_badge' => $device->getStatusBadgeClassAttribute(),
                    'has_pairing' => $partner && $partner->devicePairing ? true : false
                ];
            });
        
        // Request claim yang sedang active atau gagal/timeout terbaru
        $recentRequests = DeviceClaimRequest::whereIn('status', ['pending', 'sent', 'failed', 'timeout'])
            ->with(['iotDevice.iotType', 'client.user'])
            ->latest()
            ->take(10)
            ->get()
            ->map(function($request) {
                return [
                    'id' => $request->id,
                    'request_id' => $request->request_id,
                    'device_name' => $request->iotDevice->device_name ?? 'Unknown',
                    'iot_type' => $request->iotDevice->iotType->name ?? 'Unknown',
                    'client_name' => $request->client->user->name ?? '-',
                    'rmu_name' => $request->client->rmu_name ?? '-',
                    'status' => $request->status,
                    'status_text' => match($request->status) {
                        'pending' => 'Pending (Queue)',
                        'sent' => 'Sent (Waiting Confirmation)',
                        'failed' => 'Failed',
                        'timeout' => 'Timeout',
                        default => $request->status
                    },
                    'status_badge' => match($request->status) {
                        'pending' => 'bg-yellow-100 text-yellow-700',
                        'sent' => 'bg-blue-100 text-blue-700',
                        'failed' => 'bg-red-100 text-red-700',
                        'timeout' => 'bg-orange-100 text-orange-700',
                        default => 'bg-gray-100 text-gray-700'
                    },
                    'error_message' => $request->error_message ?? '-',
                    'created_at' => $request->created_at->diffForHumans()
                ];
            });
        
        // Count untuk stats (hanya hitung available yang tidak pending)
        $stats = [
            'available_count' => $availableDevices->where('is_pending', false)->count(),
            'claimed_count' => $claimedDevices->count(),
            'last_updated' => now()->format('H:i:s')
        ];
        
        return response()->json([
            'success' => true,
            'stats' => $stats,
            'available_devices' => $availableDevices,
            'claimed_devices' => $claimedDevices,
            'recent_requests' => $recentRequests,
            'timestamp' => now()->toIso8601String()
        ]);
    }
    
    /**
     * Halaman create claim (form pilih client)
     */
    public function create(Request $request)
    {
        $deviceId = $request->query('device_id');
        
        $device = IotDevice::with('iotType')->findOrFail($deviceId);
        
        // Validasi device online
        if (!$device->isOnline()) {
            return redirect()->route('iot.admin.device-claim-web-admin.index')
                ->with('error', 'Device sedang offline. Tidak dapat melakukan claim.');
        }
        
        // Validasi belum punya partner
        if ($device->iotPartner) {
            return redirect()->route('iot.admin.device-claim-web-admin.index')
                ->with('error', 'Device sudah memiliki pemilik.');
        }
        
        $clients = Client::with('user')->get();
        
        return view('iot.admin.device_claim_web_admin.create', compact('device', 'clients'));
    }
    
    /**
     * Proses claim device (kirim MQTT)
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'iot_device_id' => 'required|exists:iot_devices,id',
            'client_id' => 'required|exists:clients,id',
            'request_id' => 'nullable|string'
        ]);
        
        $device = IotDevice::find($validated['iot_device_id']);
        $client = Client::find($validated['client_id']);
        
        // Validasi device online
        if (!$device->isOnline()) {
            if ($request->ajax()) {
                return response()->json(['success' => false, 'message' => 'Device sedang offline. Tidak dapat melakukan claim.']);
            }
            return back()->with('error', 'Device sedang offline. Tidak dapat melakukan claim.');
        }
        
        // Validasi sudah punya partner
        if ($device->iotPartner) {
            if ($request->ajax()) {
                return response()->json(['success' => false, 'message' => 'Device sudah memiliki pemilik.']);
            }
            return back()->with('error', 'Device sudah memiliki pemilik.');
        }
        
        // Kirim claim command ke device
        $claimRequest = $this->claimMqttService->sendClaimCommand($device, $client, $validated['request_id'] ?? null);
        
        if (!$claimRequest) {
            if ($request->ajax()) {
                return response()->json(['success' => false, 'message' => 'Gagal mengirim request claim. Silakan coba lagi.']);
            }
            return back()->with('error', 'Gagal mengirim request claim. Silakan coba lagi.');
        }
        
        if ($request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => 'Request claim telah dikirim ke device. Menunggu konfirmasi...',
                'request_id' => $claimRequest->request_id
            ]);
        }
        
        return redirect()->route('iot.admin.device-claim-web-admin.index')
            ->with('info', 'Request claim telah dikirim ke device. Menunggu konfirmasi dari device...');
    }
    
    /**
     * Cek status request claim
     */
    public function checkStatus($requestId)
    {
        $request = DeviceClaimRequest::where('request_id', $requestId)->first();
        
        if (!$request) {
            return response()->json([
                'status' => 'not_found',
                'message' => 'Request not found'
            ], 404);
        }
        
        $response = [
            'status' => $request->status,
            'action' => $request->action,
            'created_at' => $request->created_at,
            'sent_at' => $request->sent_at,
            'confirmed_at' => $request->confirmed_at,
            'error_message' => $request->error_message
        ];
        
        // Jika sudah confirmed, tambahkan info partner
        if ($request->status === 'confirmed') {
            $partner = $request->iotDevice->iotPartner;
            if ($partner) {
                $response['partner_id'] = $partner->id;
            }
        }
        
        return response()->json($response);
    }
    
    /**
     * Batalkan request claim
     */
    public function cancelRequest($requestId)
    {
        $request = DeviceClaimRequest::where('request_id', $requestId)->first();
        
        if (!$request) {
            if (request()->ajax()) {
                return response()->json(['success' => false, 'message' => 'Request tidak ditemukan']);
            }
            return back()->with('error', 'Request tidak ditemukan');
        }
        
        // Hanya bisa membatalkan request yang masih pending/sent
        if (!in_array($request->status, ['pending', 'sent'])) {
            if (request()->ajax()) {
                return response()->json(['success' => false, 'message' => 'Request tidak dapat dibatalkan karena sudah ' . $request->status]);
            }
            return back()->with('error', 'Request tidak dapat dibatalkan karena sudah ' . $request->status);
        }
        
        $request->markAsCancelled();
        
        // Hapus partner pending agar device kembali normal/online
        $device = $request->iotDevice;
        if ($device) {
            $partner = \App\Models\IotPartner::where('iot_device_id', $device->id)->first();
            if ($partner && $partner->isPendingClaim()) {
                $partner->delete();
            }
        }
        
        \App\Events\DeviceClaimRequestStatusUpdated::dispatch($request->request_id, 'cancelled');
        \App\Events\DeviceClaimListUpdated::dispatch();
        
        if (request()->ajax()) {
            return response()->json(['success' => true, 'message' => 'Request claim berhasil dibatalkan.']);
        }
        
        return back()->with('success', 'Request claim berhasil dibatalkan.');
    }
    
    /**
     * Retry request claim yang gagal
     */
    public function retryRequest($requestId)
    {
        $request = DeviceClaimRequest::where('request_id', $requestId)->first();
        
        if (!$request) {
            if (request()->ajax()) {
                return response()->json(['success' => false, 'message' => 'Request tidak ditemukan']);
            }
            return back()->with('error', 'Request tidak ditemukan');
        }
        
        $success = $this->claimMqttService->retryClaim($request);
        
        if ($success) {
            if (request()->ajax()) {
                return response()->json(['success' => true, 'message' => 'Request claim dikirim ulang. Menunggu konfirmasi dari device...']);
            }
            return back()->with('info', 'Request claim dikirim ulang. Menunggu konfirmasi dari device...');
        } else {
            if (request()->ajax()) {
                return response()->json(['success' => false, 'message' => 'Gagal mengirim ulang request. Device offline atau maksimal percobaan tercapai.']);
            }
            return back()->with('error', 'Gagal mengirim ulang request. Device offline atau maksimal percobaan tercapai.');
        }
    }
    
    /**
     * Hapus claim device (unclaim)
     */
    public function destroy(IotDevice $iotDevice)
    {
        if (!$iotDevice->isClaimed()) {
            return back()->with('error', 'Device belum di claim');
        }
        
        $partner = $iotDevice->iotPartner;
        
        if ($partner) {
            // Hapus instalasi jika ada
            if ($partner->devicePairing) {
                $partner->devicePairing->delete();
            }
            $partner->delete();
        }
        
        $iotDevice->markAsNormal();
        
        \App\Events\DeviceClaimListUpdated::dispatch();
        
        return redirect()->route('iot.admin.device-claim-web-admin.index')
            ->with('success', 'Claim device berhasil dihapus');
    }
}