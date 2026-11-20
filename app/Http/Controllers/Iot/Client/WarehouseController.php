<?php

namespace App\Http\Controllers\Iot\Client;

use App\Http\Controllers\Controller;
use App\Models\Address;
use App\Models\Warehouse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class WarehouseController extends Controller
{
    public function index()
    {
        $client = Auth::user()->client;
        
        $warehouses = Warehouse::whereHas('address', function($q) use ($client) {
            $q->where('client_id', $client->id)
              ->where('is_active', true);
        })->with(['address', 'bedDryers.devicePairings'])->get();

        $hasAddress = Address::where('client_id', $client->id)->where('is_active', true)->exists();
        $addressesCount = Address::where('client_id', $client->id)->where('is_active', true)->count();

        return view('iot.client.warehouses.index', compact('warehouses', 'hasAddress', 'addressesCount'));
    }

    public function create()
    {
        $client = Auth::user()->client;
        $addresses = Address::where('client_id', $client->id)
            ->where('is_active', true)
            ->orderBy('is_default', 'desc')
            ->orderBy('created_at', 'desc')
            ->get();

        if ($addresses->isEmpty()) {
            return redirect()->route('iot.client.addresses.create')->with('error', 'Silakan buat alamat aktif terlebih dahulu sebelum membuat warehouse.');
        }

        return view('iot.client.warehouses.create', compact('addresses'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'address_id' => 'required|exists:addresses,id',
            'name' => 'required|string|max:255',
            'is_active' => 'nullable|boolean'
        ]);

        $client = Auth::user()->client;
        $address = Address::find($validated['address_id']);

        // Validasi bahwa address milik client ini dan aktif
        if ($address->client_id != $client->id || !$address->is_active) {
            abort(403);
        }

        Warehouse::create([
            'address_id' => $validated['address_id'],
            'name' => $validated['name'],
            'is_active' => $request->has('is_active') ? $request->boolean('is_active') : true
        ]);

        return redirect()->route('iot.client.warehouses.index')->with('success', 'Warehouse berhasil ditambahkan');
    }

    public function edit(Warehouse $warehouse)
    {
        $client = Auth::user()->client;
        
        if ($warehouse->address->client_id != $client->id) {
            abort(403);
        }

        $addresses = Address::where('client_id', $client->id)
            ->where('is_active', true)
            ->orderBy('is_default', 'desc')
            ->orderBy('created_at', 'desc')
            ->get();
            
        return view('iot.client.warehouses.edit', compact('warehouse', 'addresses'));
    }

    public function update(Request $request, Warehouse $warehouse)
    {
        $client = Auth::user()->client;
        
        if ($warehouse->address->client_id != $client->id) {
            abort(403);
        }

        $validated = $request->validate([
            'address_id' => 'required|exists:addresses,id',
            'name' => 'required|string|max:255',
            'is_active' => 'nullable|boolean'
        ]);

        $address = Address::find($validated['address_id']);
        
        if ($address->client_id != $client->id || !$address->is_active) {
            abort(403);
        }

        $updateData = [
            'address_id' => $validated['address_id'],
            'name' => $validated['name']
        ];
        if ($request->has('is_active')) {
            $updateData['is_active'] = $request->boolean('is_active');
            if (!$updateData['is_active'] && $warehouse->hasActiveDryerSession()) {
                return back()->with('error', 'Gudang tidak dapat dinonaktifkan karena terdapat bed dryer yang sedang melakukan proses pengeringan.')->withInput();
            }
        }

        $warehouse->update($updateData);

        return redirect()->route('iot.client.warehouses.index')->with('success', 'Warehouse berhasil diupdate');
    }

    public function toggleActive(Warehouse $warehouse)
    {
        $client = Auth::user()->client;
        
        if ($warehouse->address->client_id != $client->id) {
            abort(403);
        }

        $newStatus = !$warehouse->is_active;

        if (!$newStatus && $warehouse->hasActiveDryerSession()) {
            return back()->with('error', 'Gudang tidak dapat dinonaktifkan karena terdapat bed dryer yang sedang melakukan proses pengeringan.');
        }

        $warehouse->update(['is_active' => $newStatus]);

        $statusText = $newStatus ? 'diaktifkan' : 'dinonaktifkan';
        return back()->with('success', "Warehouse berhasil {$statusText}.");
    }

    public function destroy(Warehouse $warehouse)
    {
        $client = Auth::user()->client;
        
        if ($warehouse->address->client_id != $client->id) {
            abort(403);
        }

        // Cek apakah ada bed dryer di warehouse ini
        if ($warehouse->bedDryers()->count() > 0) {
            return back()->with('error', 'Warehouse tidak dapat dihapus karena masih memiliki bed dryer. Hapus bed dryer terlebih dahulu.');
        }

        $warehouse->delete();

        return redirect()->route('iot.client.warehouses.index')->with('success', 'Warehouse berhasil dihapus');
    }
}