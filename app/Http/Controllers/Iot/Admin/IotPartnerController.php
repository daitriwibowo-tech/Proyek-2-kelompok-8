<?php

namespace App\Http\Controllers\Iot\Admin;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\IotDevice;
use App\Models\IotPartner;
use Illuminate\Http\Request;

class IotPartnerController extends Controller
{
    public function index()
    {
        $assignments = IotPartner::with('client', 'iotDevice', 'devicePairing.bedDryer')->latest()->paginate(10);
        return view('iot.admin.iot_partners.index', compact('assignments'));
    }

    public function create()
    {
        $clients = Client::with('user')->get();
        $availableDevices = IotDevice::where('status', 'normal')->doesntHave('iotPartner')->get();
        return view('iot.admin.iot_partners.create', compact('clients', 'availableDevices'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'client_id' => 'required|exists:clients,id',
            'iot_device_id' => 'required|exists:iot_devices,id|unique:iot_partners,iot_device_id'
        ]);

        // Update status device menjadi 'taken'
        $device = IotDevice::find($validated['iot_device_id']);
        $device->update(['status' => 'taken']);

        // Buat kepemilikan
        IotPartner::create([
            'client_id' => $validated['client_id'],
            'iot_device_id' => $validated['iot_device_id'],
            'status' => 'off'
        ]);

        return redirect()->route('iot.admin.iot_partners.index')->with('success', 'Device berhasil diberikan ke client');
    }

    public function destroy(IotPartner $iotPartner)
    {
        // Update status device kembali ke normal
        $iotPartner->iotDevice->update(['status' => 'normal']);
        
        // Hapus instalasi jika ada
        if ($iotPartner->devicePairing) {
            $iotPartner->devicePairing->delete();
        }
        
        $iotPartner->delete();
        
        return redirect()->route('iot.admin.iot_partners.index')->with('success', 'Kepemilikan device berhasil dihapus');
    }
}