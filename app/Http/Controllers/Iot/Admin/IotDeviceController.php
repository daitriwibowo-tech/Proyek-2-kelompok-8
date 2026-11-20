<?php

namespace App\Http\Controllers\Iot\Admin;

use App\Http\Controllers\Controller;
use App\Models\IotDevice;
use App\Models\IotType;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

use Carbon\Carbon;

class IotDeviceController extends Controller
{
    public function index(Request $request)
    {
        $query = IotDevice::with('iotType', 'iotPartner.client.user');
        
        $cutoff = Carbon::now()->subSeconds(10);

        // Exclude claimed devices from the list and handle online/offline status filter
        if ($request->filled('status') && $request->status != '') {
            if ($request->status === 'on' || $request->status === 'online') {
                $query->whereNotNull('last_ping_at')
                      ->where('last_ping_at', '>=', $cutoff)
                      ->where('status', '!=', IotDevice::STATUS_CLAIMED);
            } elseif ($request->status === 'off' || $request->status === 'offline') {
                $query->where('status', '!=', IotDevice::STATUS_CLAIMED)
                      ->where(function($q) use ($cutoff) {
                          $q->whereNull('last_ping_at')
                            ->orWhere('last_ping_at', '<', $cutoff);
                      });
            } else {
                $query->where('status', $request->status);
            }
        } else {
            $query->where('status', '!=', IotDevice::STATUS_CLAIMED);
        }
        
        // Server-side search
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where('device_name', 'like', "%{$search}%");
        }
        
        // Server-side filter by iot_type_id
        if ($request->filled('iot_type_id') && $request->iot_type_id != '') {
            $query->where('iot_type_id', $request->iot_type_id);
        }
        
        // Ambil data untuk pagination
        $devices = $query->orderBy('id', 'asc')->paginate(10);
        
        if ($request->filled('search')) {
            $devices->appends(['search' => $request->search]);
        }
        if ($request->filled('status') && $request->status != '') {
            $devices->appends(['status' => $request->status]);
        }
        if ($request->filled('iot_type_id') && $request->iot_type_id != '') {
            $devices->appends(['iot_type_id' => $request->iot_type_id]);
        }
        
        // Base query for unclaimed devices
        $unclaimedQuery = IotDevice::where('status', '!=', IotDevice::STATUS_CLAIMED);
        $totalDevices = (clone $unclaimedQuery)->count();

        // Sub-statistik untuk Perangkat SPR
        $sprQuery = (clone $unclaimedQuery)->whereHas('iotType', function($q) {
            $q->where('name', 'like', '%spr%');
        });
        $sprTotal = (clone $sprQuery)->count();
        $sprOnline = (clone $sprQuery)->whereNotNull('last_ping_at')
            ->where('last_ping_at', '>=', $cutoff)
            ->count();
        $sprOffline = max(0, $sprTotal - $sprOnline);

        // Sub-statistik untuk Perangkat SPHA
        $sphaQuery = (clone $unclaimedQuery)->whereHas('iotType', function($q) {
            $q->where('name', 'like', '%spha%');
        });
        $sphaTotal = (clone $sphaQuery)->count();
        $sphaOnline = (clone $sphaQuery)->whereNotNull('last_ping_at')
            ->where('last_ping_at', '>=', $cutoff)
            ->count();
        $sphaOffline = max(0, $sphaTotal - $sphaOnline);

        // Statistik lengkap untuk UI Cards
        $stats = [
            'claimed' => IotDevice::where('status', IotDevice::STATUS_CLAIMED)->count(),
            'total' => $totalDevices,
            'spr_total' => $sprTotal,
            'spr_online' => $sprOnline,
            'spr_offline' => $sprOffline,
            'spha_total' => $sphaTotal,
            'spha_online' => $sphaOnline,
            'spha_offline' => $sphaOffline,
        ];
        
        if ($request->ajax()) {
            return response()->json([
                'tableRows' => view('iot.admin.iot_devices.partials.table_rows', compact('devices'))->render(),
                'mobileCards' => view('iot.admin.iot_devices.partials.mobile_cards', compact('devices'))->render(),
                'pagination' => $devices->links()->render(),
                'stats' => $stats,
            ]);
        }
        
        $iotTypes = IotType::where('component_category_id', 1)->get();
        return view('iot.admin.iot_devices.index', compact('devices', 'stats', 'iotTypes'));
    }

    public function create()
    {
        $iotTypes = IotType::where('component_category_id', 1)->get();
        return view('iot.admin.iot_devices.create', compact('iotTypes'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'iot_type_id' => 'required|exists:iot_types,id',
            'device_name' => 'required|string|max:255|unique:iot_devices',
            'status' => 'nullable|string'
        ]);

        IotDevice::create([
            'iot_type_id' => $validated['iot_type_id'],
            'device_name' => $validated['device_name'],
            'status' => $validated['status'] ?? IotDevice::STATUS_NORMAL
        ]);

        return redirect()->route('iot.admin.iot_devices.index')
            ->with('success', 'Perangkat IoT berhasil ditambahkan');
    }

    public function show(IotDevice $iotDevice)
    {
        $iotDevice->load('iotType', 'iotPartner.client.user');
        return view('iot.admin.iot_devices.show', compact('iotDevice'));
    }

    public function edit(IotDevice $iotDevice)
    {
        if ($iotDevice->isClaimed()) {
            return redirect()->route('iot.admin.iot_devices.index')
                ->with('error', 'Perangkat yang sudah diklaim tidak dapat diedit!');
        }
        
        $iotTypes = IotType::where('component_category_id', 1)->get();
        return view('iot.admin.iot_devices.edit', compact('iotDevice', 'iotTypes'));
    }

    public function update(Request $request, IotDevice $iotDevice)
    {
        if ($iotDevice->isClaimed()) {
            return redirect()->route('iot.admin.iot_devices.index')
                ->with('error', 'Perangkat yang sudah diklaim tidak dapat diupdate!');
        }
        
        $validated = $request->validate([
            'iot_type_id' => 'required|exists:iot_types,id',
            'device_name' => 'required|string|max:255|unique:iot_devices,device_name,' . $iotDevice->id,
            'status' => 'nullable|string'
        ]);

        $updateData = [
            'iot_type_id' => $validated['iot_type_id'],
            'device_name' => $validated['device_name'],
        ];

        if (!empty($validated['status'])) {
            $updateData['status'] = $validated['status'];
        }

        $iotDevice->update($updateData);

        return redirect()->route('iot.admin.iot_devices.index')
            ->with('success', 'Perangkat IoT berhasil diupdate');
    }

    public function destroy(IotDevice $iotDevice)
    {
        if ($iotDevice->isClaimed()) {
            return back()->with('error', 'Perangkat yang sudah diklaim tidak bisa dihapus!');
        }
        
        if ($iotDevice->iotPartner) {
            return back()->with('error', 'Perangkat sedang dimiliki oleh klien, tidak bisa dihapus!');
        }

        try {
            DB::beginTransaction();
            $iotDevice->claimRequests()->delete();
            $iotDevice->delete();
            DB::commit();
            
            return redirect()->route('iot.admin.iot_devices.index')
                ->with('success', 'Perangkat IoT berhasil dihapus');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Gagal menghapus perangkat: ' . $e->getMessage());
        }
    }
}