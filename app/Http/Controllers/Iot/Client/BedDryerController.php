<?php

namespace App\Http\Controllers\Iot\Client;

use App\Http\Controllers\Controller;
use App\Models\Warehouse;
use App\Models\BedDryer;
use App\Models\IotPartner;
use App\Models\IotDevice;
use App\Models\DevicePairing;
use App\Models\Dryer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class BedDryerController extends Controller
{
    public function index()
    {
        $client = Auth::user()->client;

        $warehouses = Warehouse::whereHas('address', function($query) use ($client) {
            $query->where('client_id', $client->id)
                  ->where('is_active', true);
        })->with(['address', 'bedDryers' => function($query) {
            // Urutkan bed dryer dari yang lama terlebih dahulu (ASC)
            $query->oldest()->with(['devicePairings' => function($q) {
                // Hanya ambil pairing yang aktif (PAIRED)
                $q->where('pairing_status', DevicePairing::STATUS_PAIRED)
                ->with(['iotPartner.iotDevice.iotType']);
            }]);
        }])->get();

        return view('iot.client.bed_dryers.index', compact('warehouses'));
    }

    public function create(Request $request)
    {
        $client = Auth::user()->client;

        $warehouses = Warehouse::where('is_active', true)
            ->whereHas('address', function($query) use ($client) {
                $query->where('client_id', $client->id)
                      ->where('is_active', true);
            })->get();

        if ($warehouses->isEmpty()) {
            return redirect()->route('iot.client.warehouses.index')
                ->with('error', 'Anda harus memiliki warehouse aktif terlebih dahulu sebelum menambah bed dryer.');
        }

        $selectedWarehouseId = $request->get('warehouse_id');
        $preSelectedWarehouse = null;

        if ($selectedWarehouseId) {
            $preSelectedWarehouse = $warehouses->find($selectedWarehouseId);
        }

        return view('iot.client.bed_dryers.create', compact('warehouses', 'preSelectedWarehouse'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'warehouse_id' => 'required|exists:warehouses,id',
            'name' => 'required|string|max:100|min:3|regex:/^[a-zA-Z0-9\s\-_]+$/',
            'length' => 'required|numeric|min:0.1',
            'width' => 'required|numeric|min:0.1',
            'height' => 'required|numeric|min:0.1',
            'is_active' => 'nullable|boolean'
        ]);

        $warehouse = Warehouse::find($request->warehouse_id);

        if ($warehouse->address->client_id != Auth::user()->client->id || !$warehouse->is_active || !$warehouse->address->is_active) {
            abort(403);
        }

        // Check unique name per warehouse
        $exists = BedDryer::where('warehouse_id', $request->warehouse_id)
            ->where('name', $request->name)
            ->exists();

        if ($exists) {
            throw ValidationException::withMessages([
                'name' => 'Nama Bed Dryer "' . $request->name . '" sudah digunakan di warehouse ini. Silakan pilih nama lain.'
            ]);
        }

        BedDryer::create([
            'warehouse_id' => $request->warehouse_id,
            'name' => $request->name,
            'length' => $request->length,
            'width' => $request->width,
            'height' => $request->height,
            'is_active' => $request->has('is_active') ? $request->boolean('is_active') : true
        ]);

        return redirect()->route('iot.client.bed_dryers.index')
            ->with('success', 'Bed Dryer "' . e($request->name) . '" berhasil ditambahkan');
    }

    /**
     * Display details of a specific bed dryer.
     */
    public function show(BedDryer $bedDryer)
    {
        // Validasi kepemilikan
        if ($bedDryer->warehouse->address->client_id != Auth::user()->client->id) {
            abort(403);
        }

        // Ambil pairing yang aktif (PAIRED)
        $activePairings = $bedDryer->activeDevicePairings()
            ->with(['iotPartner.iotDevice.iotType'])
            ->get();

        // Ambil riwayat pairing (semua histori pair & unpair dengan pagination 10 per halaman)
        $pairingHistory = $bedDryer->devicePairings()
            ->with(['iotPartner.iotDevice.iotType'])
            ->orderBy('created_at', 'desc')
            ->paginate(10, ['*'], 'pairing_page');

        return view('iot.client.bed_dryers.show', compact('bedDryer', 'activePairings', 'pairingHistory'));
    }

    /**
     * Show edit form for bed dryer
     */
    public function edit(BedDryer $bedDryer)
    {
        // Validasi kepemilikan
        if ($bedDryer->warehouse->address->client_id != Auth::user()->client->id) {
            abort(403);
        }

        // Ambil semua warehouse aktif milik client untuk dropdown
        $client = Auth::user()->client;
        $warehouses = Warehouse::where('is_active', true)
            ->whereHas('address', function($query) use ($client) {
                $query->where('client_id', $client->id)
                      ->where('is_active', true);
            })->get();

        return view('iot.client.bed_dryers.edit', compact('bedDryer', 'warehouses'));
    }

    /**
     * Update bed dryer name
     */
    public function update(Request $request, BedDryer $bedDryer)
    {
        // Validasi kepemilikan
        if ($bedDryer->warehouse->address->client_id != Auth::user()->client->id) {
            abort(403);
        }

        $request->validate([
            'name' => 'required|string|max:100|min:3|regex:/^[a-zA-Z0-9\s\-_]+$/',
            'length' => 'required|numeric|min:0.1',
            'width' => 'required|numeric|min:0.1',
            'height' => 'required|numeric|min:0.1',
            'is_active' => 'nullable|boolean'
        ]);

        // Check unique name per warehouse (exclude current bed dryer)
        $exists = BedDryer::where('warehouse_id', $bedDryer->warehouse_id)
            ->where('name', $request->name)
            ->where('id', '!=', $bedDryer->id)
            ->exists();

        if ($exists) {
            throw ValidationException::withMessages([
                'name' => 'Nama Bed Dryer "' . $request->name . '" sudah digunakan di warehouse ini. Silakan pilih nama lain.'
            ]);
        }

        $oldName = $bedDryer->name;
        $updateData = [
            'name' => $request->name,
            'length' => $request->length,
            'width' => $request->width,
            'height' => $request->height
        ];
        if ($request->has('is_active')) {
            $updateData['is_active'] = $request->boolean('is_active');
            if (!$updateData['is_active'] && $bedDryer->hasActiveDryerSession()) {
                return back()->with('error', 'Bed Dryer "' . e($bedDryer->name) . '" tidak dapat dinonaktifkan karena sedang melakukan proses pengeringan.')->withInput();
            }
        }

        $bedDryer->update($updateData);

        return redirect()->route('iot.client.bed_dryers.index')
            ->with('success', 'Bed Dryer berhasil diubah dari "' . e($oldName) . '" menjadi "' . e($request->name) . '"');
    }

    public function toggleActive(BedDryer $bedDryer)
    {
        if ($bedDryer->warehouse->address->client_id != Auth::user()->client->id) {
            abort(403);
        }

        $newStatus = !$bedDryer->is_active;

        if (!$newStatus && $bedDryer->hasActiveDryerSession()) {
            return back()->with('error', 'Bed Dryer "' . e($bedDryer->name) . '" tidak dapat dinonaktifkan karena sedang melakukan proses pengeringan.');
        }

        $bedDryer->update(['is_active' => $newStatus]);

        $statusText = $newStatus ? 'diaktifkan' : 'dinonaktifkan';
        return back()->with('success', "Bed Dryer berhasil {$statusText}.");
    }

    public function destroy(BedDryer $bedDryer)
    {
        if ($bedDryer->warehouse->address->client_id != Auth::user()->client->id) {
            abort(403);
        }

        // CEK: Apakah bed dryer sedang melakukan pengeringan?
        $activeDryer = $bedDryer->activeDryer;
        if ($activeDryer && $activeDryer->status === Dryer::STATUS_ONGOING) {
            return redirect()->route('iot.client.bed_dryers.index')
                ->with('error', 'Bed Dryer "' . e($bedDryer->name) . '" tidak dapat dihapus karena sedang melakukan proses pengeringan.');
        }

        // Cek apakah bed dryer memiliki device yang terpasang AKTIF (status PAIRED)
        $hasActivePairing = $bedDryer->devicePairings()
            ->where('pairing_status', DevicePairing::STATUS_PAIRED)
            ->exists();

        if ($hasActivePairing) {
            return redirect()->route('iot.client.bed_dryers.index')
                ->with('error', 'Bed Dryer "' . e($bedDryer->name) . '" tidak dapat dihapus karena masih memiliki device terpasang.');
        }

        // Cek apakah bed dryer memiliki riwayat dryer (pernah digunakan)
        if ($bedDryer->dryers()->exists()) {
            return redirect()->route('iot.client.bed_dryers.index')
                ->with('error', 'Bed Dryer "' . e($bedDryer->name) . '" tidak dapat dihapus karena sudah pernah digunakan (memiliki riwayat pengeringan).');
        }

        $name = $bedDryer->name;
        $bedDryer->delete();

        return redirect()->route('iot.client.bed_dryers.index')
            ->with('success', 'Bed Dryer "' . $name . '" berhasil dihapus');
    }

    public function getPairingHistory(BedDryer $bedDryer)
    {
        if ($bedDryer->warehouse->address->client_id != Auth::user()->client->id) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $history = $bedDryer->devicePairings()
            ->with(['iotPartner.iotDevice.iotType'])
            ->orderBy('created_at', 'desc')
            ->get()
            ->map(function($pairing) {
                return [
                    'id' => $pairing->id,
                    'device_name' => $pairing->iotPartner->iotDevice->device_name ?? 'Unknown',
                    'device_type' => $pairing->iotPartner->iotDevice->iotType->name ?? 'Unknown',
                    'status' => $pairing->pairing_status,
                    'status_label' => $pairing->pairing_status === DevicePairing::STATUS_PAIRED 
                        ? 'Terpasang' 
                        : 'Tidak Terpasang',
                    'paired_at' => $pairing->created_at->toIso8601String(),
                    'unpaired_at' => $pairing->pairing_status === DevicePairing::STATUS_UNPAIRED 
                        ? $pairing->updated_at->toIso8601String() 
                        : null,
                    'is_active' => $pairing->pairing_status === DevicePairing::STATUS_PAIRED
                ];
            });

        return response()->json([
            'success' => true,
            'history' => $history,
            'bedDryerName' => $bedDryer->name
        ]);
    }

    public function getAvailableDevices(BedDryer $bedDryer)
    {
        if ($bedDryer->warehouse->address->client_id != Auth::user()->client->id) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        // CEK: Apakah bed dryer sedang melakukan pengeringan atau nonaktif?
        $hasActiveDryer = $bedDryer->activeDryer !== null;
        $isDrying = $hasActiveDryer && $bedDryer->activeDryer->status === Dryer::STATUS_ONGOING;
        $isBedDryerInactive = !$bedDryer->is_active;

        $client = Auth::user()->client;

        $allDevices = IotPartner::where('client_id', $client->id)
            ->with(['iotDevice.iotType', 'devicePairing' => function($query) {
                $query->where('pairing_status', DevicePairing::STATUS_PAIRED);
            }])
            ->get()
            ->map(function($partner) use ($bedDryer, $isDrying, $isBedDryerInactive) {
                $isPaired = $partner->devicePairing !== null;
                $pairedOnThisBedDryer = $isPaired && $partner->devicePairing->bed_dryer_id == $bedDryer->id;

                // Device hanya bisa dipasang jika Bed Dryer aktif, partner aktif, device normal, tidak dipair lain, & tidak sedang mengering
                $canPair = !$isPaired && $partner->iotDevice->status === 'normal' && !$isDrying && !$isBedDryerInactive && $partner->is_active;

                $dryingMessage = null;
                if ($isBedDryerInactive) {
                    $dryingMessage = 'Bed dryer status nonaktif, tidak bisa memasang device baru';
                } elseif (!$partner->is_active) {
                    $dryingMessage = 'Device IoT Partner status nonaktif, tidak bisa dipasangkan';
                } elseif ($isDrying) {
                    $dryingMessage = 'Bed dryer sedang melakukan pengeringan, tidak bisa memasang device baru';
                }

                return [
                    'id' => $partner->iotDevice->id,
                    'device_name' => $partner->iotDevice->device_name,
                    'iot_type_name' => $partner->iotDevice->iotType->name ?? 'Unknown',
                    'iot_type_id' => $partner->iotDevice->iot_type_id,
                    'iot_partner_id' => $partner->id,
                    'status' => $partner->iotDevice->status,
                    'status_label' => $this->getStatusLabel($partner->iotDevice->status),
                    'is_paired' => $isPaired,
                    'paired_on_this_bed_dryer' => $pairedOnThisBedDryer,
                    'paired_bed_dryer_id' => $isPaired ? $partner->devicePairing->bed_dryer_id : null,
                    'can_pair' => $canPair,
                    'is_drying' => $isDrying,
                    'is_bed_dryer_inactive' => $isBedDryerInactive,
                    'drying_message' => $dryingMessage
                ];
            })
            ->sortByDesc(function($device) {
                return $device['paired_on_this_bed_dryer'] ? 1 : 0;
            })
            ->values();

        return response()->json([
            'success' => true,
            'allDevices' => $allDevices,
            'hasAnyDevice' => $allDevices->count() > 0,
            'bedDryerName' => $bedDryer->name,
            'is_drying' => $isDrying,
            'is_inactive' => $isBedDryerInactive
        ]);
    }

    private function getStatusLabel($status)
    {
        switch ($status) {
            case 'normal':
                return ['text' => 'Normal', 'class' => 'bg-green-100 text-green-700'];
            case 'broken':
                return ['text' => 'Broken', 'class' => 'bg-red-100 text-red-700'];
            case 'taken':
                return ['text' => 'Taken', 'class' => 'bg-blue-100 text-blue-700'];
            default:
                return ['text' => 'Unknown', 'class' => 'bg-gray-100 text-gray-700'];
        }
    }
}