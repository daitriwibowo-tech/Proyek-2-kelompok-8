<?php

namespace App\Http\Controllers\Iot\Admin;

use App\Http\Controllers\Controller;
use App\Models\GrainType;
use Illuminate\Http\Request;

class GrainTypeController extends Controller
{
    public function index(Request $request)
    {
        $query = GrainType::withCount('dryerGrainTypes');
        
        // Server-side search
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where('name', 'like', "%{$search}%");
        }
        
        $grainTypes = $query->orderBy('id', 'asc')->paginate(10);
        
        if ($request->filled('search')) {
            $grainTypes->appends(['search' => $request->search]);
        }
        
        if ($request->ajax()) {
            return response()->json([
                'tableRows' => view('iot.admin.grain_types.partials.table_rows', compact('grainTypes'))->render(),
                'mobileCards' => view('iot.admin.grain_types.partials.mobile_cards', compact('grainTypes'))->render(),
                'pagination' => $grainTypes->links()->render(),
                'total' => $grainTypes->total(),
                'latestName' => $grainTypes->first()?->name ?? '-',
            ]);
        }
        
        return view('iot.admin.grain_types.index', compact('grainTypes'));
    }

    public function create()
    {
        return view('iot.admin.grain_types.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255|unique:grain_types',
            'bulk_density' => 'required|numeric|min:100|max:2000',
        ]);

        $grainType = GrainType::create($validated);

        return redirect()->route('iot.admin.grain_types.index')
            ->with('success', "Tipe Gabah {$grainType->name} berhasil ditambahkan");
    }

    public function show(GrainType $grainType)
    {
        return view('iot.admin.grain_types.show', compact('grainType'));
    }

    public function edit(GrainType $grainType)
    {
        return view('iot.admin.grain_types.edit', compact('grainType'));
    }

    public function update(Request $request, GrainType $grainType)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255|unique:grain_types,name,' . $grainType->id,
            'bulk_density' => 'required|numeric|min:100|max:2000',
        ]);

        $grainType->update($validated);

        return redirect()->route('iot.admin.grain_types.index')
            ->with('success', "Tipe Gabah {$grainType->name} berhasil diupdate");
    }

    public function destroy(GrainType $grainType)
    {
        if ($grainType->isUsed()) {
            return redirect()->route('iot.admin.grain_types.index')
                ->with('error', "Tipe Gabah '{$grainType->name}' tidak dapat dihapus karena sudah pernah terpakai pada data pengeringan.");
        }

        $grainType->delete();

        return redirect()->route('iot.admin.grain_types.index')
            ->with('success', "Tipe Gabah {$grainType->name} berhasil dihapus.");
    }
}