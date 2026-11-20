<?php

namespace App\Http\Controllers\Iot\Client;

use App\Http\Controllers\Controller;
use App\Models\Address;
use App\Services\RajaOngkirService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AddressController extends Controller
{
    protected $rajaOngkirService;

    public function __construct(RajaOngkirService $rajaOngkirService)
    {
        $this->rajaOngkirService = $rajaOngkirService;
    }

    public function index()
    {
        $client = Auth::user()->client;
        $addresses = Address::where('client_id', $client->id)
            ->orderBy('is_default', 'desc')
            ->orderBy('created_at', 'desc')
            ->get();

        return view('iot.client.addresses.index', compact('addresses'));
    }

    public function create()
    {
        return view('iot.client.addresses.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'label' => 'nullable|string|max:255',
            'subdistrict_id' => 'nullable|string|max:255',
            'subdistrict_name' => 'nullable|string|max:255',
            'district_name' => 'nullable|string|max:255',
            'city_name' => 'nullable|string|max:255',
            'province_name' => 'nullable|string|max:255',
            'postal_code' => 'nullable|string|max:10',
            'full_address' => 'required|string',
            'is_default' => 'boolean',
            'is_active' => 'boolean'
        ]);

        $client = Auth::user()->client;
        $validated['client_id'] = $client->id;
        $validated['is_active'] = $request->has('is_active') ? $request->boolean('is_active') : true;

        // If this is the first address, make it default
        $isFirstAddress = Address::where('client_id', $client->id)->count() === 0;
        
        if ($isFirstAddress) {
            $validated['is_default'] = true;
        }

        Address::create($validated);

        return redirect()->route('iot.client.addresses.index')
            ->with('success', 'Alamat berhasil ditambahkan');
    }

    public function edit(Address $address)
    {
        $client = Auth::user()->client;
        
        if ($address->client_id != $client->id) {
            abort(403);
        }

        return view('iot.client.addresses.edit', compact('address'));
    }

    public function update(Request $request, Address $address)
    {
        $client = Auth::user()->client;
        
        if ($address->client_id != $client->id) {
            abort(403);
        }

        $validated = $request->validate([
            'label' => 'nullable|string|max:255',
            'subdistrict_id' => 'nullable|string|max:255',
            'subdistrict_name' => 'nullable|string|max:255',
            'district_name' => 'nullable|string|max:255',
            'city_name' => 'nullable|string|max:255',
            'province_name' => 'nullable|string|max:255',
            'postal_code' => 'nullable|string|max:10',
            'full_address' => 'required|string',
            'is_default' => 'boolean',
            'is_active' => 'boolean'
        ]);

        if ($request->has('is_active')) {
            $validated['is_active'] = $request->boolean('is_active');
            if (!$validated['is_active'] && $address->hasActiveDryerSession()) {
                return back()->with('error', 'Alamat tidak dapat dinonaktifkan karena terdapat bed dryer di gudang terkait yang sedang melakukan proses pengeringan.')->withInput();
            }
        }

        // If setting as default, remove default from other addresses
        if (isset($validated['is_default']) && $validated['is_default']) {
            Address::where('client_id', $client->id)
                ->where('id', '!=', $address->id)
                ->update(['is_default' => false]);
        }

        $address->update($validated);

        return redirect()->route('iot.client.addresses.index')
            ->with('success', 'Alamat berhasil diupdate');
    }

    public function toggleActive(Address $address)
    {
        $client = Auth::user()->client;
        
        if ($address->client_id != $client->id) {
            abort(403);
        }

        $newStatus = !$address->is_active;

        if (!$newStatus && $address->hasActiveDryerSession()) {
            return back()->with('error', 'Alamat tidak dapat dinonaktifkan karena terdapat bed dryer di gudang terkait yang sedang melakukan proses pengeringan.');
        }

        $address->update(['is_active' => $newStatus]);

        $statusText = $newStatus ? 'diaktifkan' : 'dinonaktifkan';
        return back()->with('success', "Alamat berhasil {$statusText}.");
    }

    public function destroy(Address $address)
    {
        $client = Auth::user()->client;
        
        if ($address->client_id != $client->id) {
            abort(403);
        }

        // Check if address is used by warehouses
        if ($address->warehouses()->count() > 0) {
            return back()->with('error', 'Alamat tidak dapat dihapus karena masih memiliki warehouse. Hapus warehouse terlebih dahulu.');
        }

        $wasDefault = $address->is_default;
        $address->delete();

        // If deleted address was default, set another address as default
        if ($wasDefault) {
            $newDefault = Address::where('client_id', $client->id)->first();
            if ($newDefault) {
                $newDefault->update(['is_default' => true]);
            }
        }

        return redirect()->route('iot.client.addresses.index')
            ->with('success', 'Alamat berhasil dihapus');
    }

    public function setDefault(Address $address)
    {
        $client = Auth::user()->client;
        
        if ($address->client_id != $client->id) {
            abort(403);
        }

        Address::where('client_id', $client->id)->update(['is_default' => false]);
        $address->update(['is_default' => true]);

        return redirect()->route('iot.client.addresses.index')
            ->with('success', 'Alamat default berhasil diubah');
    }

    /**
     * Search locations via RajaOngkir API
     */
    public function searchLocation(Request $request)
    {
        $request->validate([
            'search' => 'required|string|min:2'
        ]);

        $results = $this->rajaOngkirService->searchDestinations($request->search, 20);
        
        return response()->json([
            'success' => true,
            'data' => $results
        ]);
    }

    /**
     * Get location details by ID
     */
    public function getLocationDetail($id)
    {
        $location = $this->rajaOngkirService->getLocationById($id);
        
        if ($location) {
            return response()->json([
                'success' => true,
                'data' => $location
            ]);
        }
        
        return response()->json([
            'success' => false,
            'message' => 'Location not found'
        ], 404);
    }
}