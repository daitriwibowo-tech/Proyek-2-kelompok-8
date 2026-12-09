<?php

namespace App\Http\Controllers\Iot\Admin;

use App\Http\Controllers\Controller;
use App\Models\IotDevice;
use App\Models\IotType;
use App\Models\Client;
use App\Models\DeviceClaimRequest;
use App\Services\DeviceClaimMqttService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class DeviceClaimController extends Controller
{
    protected $claimMqttService;
    
    public function __construct(DeviceClaimMqttService $claimMqttService)
    {
        $this->claimMqttService = $claimMqttService;
    }
    
    /**
     * Helper statistik claim device
     */
    private function getClaimStats()
    {
        $cutoff = \Carbon\Carbon::now()->subSeconds(10);
        $totalClaimed = IotDevice::where('status', IotDevice::STATUS_CLAIMED)->count();

        // SPR Stats
        $sprQuery = IotDevice::whereHas('iotType', function($q) {
            $q->where('name', 'like', '%spr%');
        });
        $sprOnline = (clone $sprQuery)->where('status', '!=', IotDevice::STATUS_CLAIMED)
            ->whereNotNull('last_ping_at')
            ->where('last_ping_at', '>=', $cutoff)
            ->count();
        $sprClaimed = (clone $sprQuery)->where('status', IotDevice::STATUS_CLAIMED)->count();

        // SPHA Stats
        $sphaQuery = IotDevice::whereHas('iotType', function($q) {
            $q->where('name', 'like', '%spha%');
        });
        $sphaOnline = (clone $sphaQuery)->where('status', '!=', IotDevice::STATUS_CLAIMED)
            ->whereNotNull('last_ping_at')
            ->where('last_ping_at', '>=', $cutoff)
            ->count();
        $sphaClaimed = (clone $sphaQuery)->where('status', IotDevice::STATUS_CLAIMED)->count();

        return [
            'total_claimed' => $totalClaimed,
            'spr_total' => $sprOnline + $sprClaimed,
            'spr_online' => $sprOnline,
            'spr_claimed' => $sprClaimed,
            'spha_total' => $sphaOnline + $sphaClaimed,
            'spha_online' => $sphaOnline,
            'spha_claimed' => $sphaClaimed,
            'last_updated' => now()->format('H:i:s')
        ];
    }

    /**
     * Index page - daftar device online
     */
    public function index()
    {
        $clients = Client::with('user')->get();
        $iotTypes = IotType::where('component_category_id', 1)->get();
        $stats = $this->getClaimStats();
        return view('iot.admin.device_claim.index', compact('clients', 'iotTypes', 'stats'));
    }
    
    /**
     * API endpoint untuk mendapatkan data device secara real-time
     */
    public function getDevicesData()
    {
        $cutoff = \Carbon\Carbon::now()->subSeconds(10);

        // Device yang benar-benar online (last_ping_at dalam 10 detik terakhir) dan belum di claim
        $availableDevices = IotDevice::where('status', '!=', IotDevice::STATUS_CLAIMED)
            ->whereNotNull('last_ping_at')
            ->where('last_ping_at', '>=', $cutoff)
            ->whereDoesntHave('iotPartner')
            ->with('iotType')
            ->get()
            ->map(function($device) {
                return [
                    'id' => $device->id,
                    'device_name' => $device->device_name,
                    'iot_type_id' => $device->iot_type_id,
                    'iot_type' => $device->iotType->name ?? 'Unknown',
                    'status' => $device->status,
                    'status_text' => $device->getStatusTextAttribute(),
                    'status_badge' => $device->getStatusBadgeClassAttribute(),
                    'last_ping_at' => $device->last_ping_at ? $device->last_ping_at->diffForHumans() : '-',
                    'last_ping_raw' => $device->last_ping_at,
                    'is_online' => $device->isOnline()
                ];
            });
        
        // Device yang sudah di claim (diurutkan berdasarkan klaim terbaru)
        $claimedDevices = IotDevice::where('status', IotDevice::STATUS_CLAIMED)
            ->with(['iotType', 'iotPartner.client.user', 'iotPartner.devicePairing.bedDryer.warehouse', 'iotPartner.allDevicePairings'])
            ->get()
            ->sortByDesc(function($device) {
                return $device->iotPartner?->created_at ?? $device->updated_at;
            })
            ->values()
            ->map(function($device) {
                $partner = $device->iotPartner;
                $pairing = $partner ? $partner->devicePairing : null;
                $bedDryer = $pairing ? $pairing->bedDryer : null;

                $pairedBedDryerIds = $partner ? $partner->allDevicePairings()->pluck('bed_dryer_id')->unique() : collect([]);
                $dryingCount = \App\Models\Dryer::whereIn('bed_dryer_id', $pairedBedDryerIds)->count();

                return [
                    'id' => $device->id,
                    'device_name' => $device->device_name,
                    'iot_type_id' => $device->iot_type_id,
                    'iot_type' => $device->iotType->name ?? 'Unknown',
                    'client_name' => $partner->client->user->name ?? '-',
                    'rmu_name' => $partner->client->rmu_name ?? '-',
                    'client_email' => $partner->client->user->email ?? '-',
                    'client_id' => $partner->client->id ?? null,
                    'status' => $device->status,
                    'status_text' => $device->getStatusTextAttribute(),
                    'status_badge' => $device->getStatusBadgeClassAttribute(),
                    'has_pairing' => $pairing ? true : false,
                    'bed_dryer_name' => $bedDryer ? $bedDryer->name : 'Belum Di-sanding',
                    'warehouse_name' => ($bedDryer && $bedDryer->warehouse) ? $bedDryer->warehouse->name : '-',
                    'drying_count' => $dryingCount,
                    'last_ping_at' => $device->last_ping_at ? $device->last_ping_at->diffForHumans() : '-',
                    'is_online' => $partner ? $partner->isOnline(10) : $device->isOnline()
                ];
            });
        
        // Count untuk stats
        $stats = $this->getClaimStats();
        
        return response()->json([
            'success' => true,
            'stats' => $stats,
            'available_devices' => $availableDevices,
            'claimed_devices' => $claimedDevices,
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
            return redirect()->route('iot.admin.device-claim.index')
                ->with('error', 'Device sedang offline. Tidak dapat melakukan claim.');
        }
        
        // Validasi belum punya partner
        if ($device->iotPartner) {
            return redirect()->route('iot.admin.device-claim.index')
                ->with('error', 'Device sudah memiliki pemilik.');
        }
        
        $clients = Client::with('user')->get();
        
        return view('iot.admin.device_claim.create', compact('device', 'clients'));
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
        
        return redirect()->route('iot.admin.device-claim.index')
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
        
        // Cek apakah request sudah timeout (non-blocking trigger)
        if ($request->isPending() && $request->timeout_at && now()->greaterThanOrEqualTo($request->timeout_at)) {
            $this->claimMqttService->handleTimeout($request);
            $request->refresh();
        }
        
        $response = [
            'status' => $request->status,
            'created_at' => $request->created_at,
            'sent_at' => $request->sent_at,
            'confirmed_at' => $request->confirmed_at,
            'error_message' => $request->error_message
        ];
        
        // Jika sudah confirmed, tambahkan info partner
        if ($request->status === 'confirmed') {
            $partner = $request->iotPartner;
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
        
        // Set status partner ke failed jika dibatalkan
        $partner = $request->iotPartner;
        if ($partner && $partner->status === 'offline') {
            $partner->update(['status' => 'failed']);
            \Illuminate\Support\Facades\Log::info('Updated pending partner status to failed due to cancellation', [
                'partner_id' => $partner->id,
                'request_id' => $request->request_id
            ]);
        }
        
        // Reset status device
        if ($request->iotDevice) {
            $request->iotDevice->resetStatusAfterFailedClaim();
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
            return back()->with('error', 'Request tidak ditemukan');
        }
        
        $success = $this->claimMqttService->retryClaim($request);
        
        if ($success) {
            return back()->with('info', 'Request claim dikirim ulang. Menunggu konfirmasi dari device...');
        } else {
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
        
        return redirect()->route('iot.admin.device-claim.index')
            ->with('success', 'Claim device berhasil dihapus');
    }
}