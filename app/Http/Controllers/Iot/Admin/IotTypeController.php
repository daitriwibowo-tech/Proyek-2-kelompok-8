<?php

namespace App\Http\Controllers\Iot\Admin;

use App\Http\Controllers\Controller;
use App\Models\IotType;
use Illuminate\Http\Request;
use App\Models\ComponentCategory;

class IotTypeController extends Controller
{
    public function index()
    {
        $iotTypes = IotType::where('component_category_id', 1)
            ->with(['componentCategory', 'devices'])
            ->paginate(10);
        return view('iot.admin.iot_types.index', compact('iotTypes'));
    }

    public function create()
    {
        $categories = ComponentCategory::all();
        return view('iot.admin.iot_types.create', compact('categories'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255|unique:iot_types',
            'component_category_id' => 'required|exists:component_categories,id'
        ]);
        
        $iotType = IotType::create($request->only('name', 'component_category_id'));
        return redirect()->route('iot.admin.iot_types.index')->with('success', "IoT Type {$iotType->name} created");
    }

    public function edit(IotType $iotType)
    {
        if ($iotType->devices()->exists()) {
            return redirect()->route('iot.admin.iot_types.index')->with('error', "Tipe IoT {$iotType->name} tidak dapat diubah karena sedang digunakan oleh perangkat.");
        }

        $categories = ComponentCategory::all();
        return view('iot.admin.iot_types.edit', compact('iotType', 'categories'));
    }

    public function update(Request $request, IotType $iotType)
    {
        if ($iotType->devices()->exists()) {
            return redirect()->route('iot.admin.iot_types.index')->with('error', "Tipe IoT {$iotType->name} tidak dapat diubah karena sedang digunakan oleh perangkat.");
        }

        $request->validate([
            'name' => 'required|string|max:255|unique:iot_types,name,' . $iotType->id,
            'component_category_id' => 'required|exists:component_categories,id'
        ]);

        $iotType->update($request->only('name', 'component_category_id'));
        return redirect()->route('iot.admin.iot_types.index')->with('success', "IoT Type {$iotType->name} updated");
    }

    public function destroy(IotType $iotType)
    {
        if ($iotType->devices()->exists()) {
            return redirect()->route('iot.admin.iot_types.index')->with('error', "Tipe IoT {$iotType->name} tidak dapat dihapus karena sedang digunakan oleh perangkat.");
        }

        $iotType->delete();
        return redirect()->route('iot.admin.iot_types.index')->with('success', "IoT Type {$iotType->name} deleted");
    }
}