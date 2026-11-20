<?php

namespace App\Http\Controllers\Iot\Admin;

use App\Http\Controllers\Controller;
use App\Models\MLModel;
use Illuminate\Http\Request;

class MLModelController extends Controller
{
    /**
     * Display a listing of the models.
     */
    public function index(Request $request)
    {
        $query = MLModel::query();
        
        // Server-side search
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where('name', 'like', "%{$search}%");
        }
        
        $models = $query->orderBy('created_at', 'asc')->paginate(10);
        
        if ($request->filled('search')) {
            $models->appends(['search' => $request->search]);
        }
        
        $defaultModel = MLModel::where('is_default', true)->first();
        
        if ($request->ajax()) {
            return response()->json([
                'tableRows' => view('iot.admin.ml_models.partials.table_rows', compact('models'))->render(),
                'mobileCards' => view('iot.admin.ml_models.partials.mobile_cards', compact('models'))->render(),
                'pagination' => $models->links()->render(),
                'total' => $models->total(),
                'defaultModelName' => $defaultModel?->name ?? '-',
            ]);
        }
        
        return view('iot.admin.ml_models.index', compact('models', 'defaultModel'));
    }

    /**
     * Show the form for creating a new model.
     */
    public function create()
    {
        return view('iot.admin.ml_models.create');
    }

    /**
     * Store a newly created model in storage.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255|unique:models,name',
            'is_default' => 'nullable|boolean'
        ]);

        if ($request->boolean('is_default')) {
            MLModel::query()->update(['is_default' => false]);
            $validated['is_default'] = true;
        } else {
            if (MLModel::where('is_default', true)->count() === 0) {
                $validated['is_default'] = true;
            } else {
                $validated['is_default'] = false;
            }
        }

        MLModel::create($validated);

        return redirect()->route('iot.admin.ml-models.index')
            ->with('success', 'Model machine learning berhasil ditambahkan');
    }

    /**
     * Display the specified model.
     */
    public function show(MLModel $mlModel)
    {
        return view('iot.admin.ml_models.show', compact('mlModel'));
    }

    /**
     * Show the form for editing the specified model.
     */
    public function edit(MLModel $mlModel)
    {
        return view('iot.admin.ml_models.edit', compact('mlModel'));
    }

    /**
     * Update the specified model in storage.
     */
    public function update(Request $request, MLModel $mlModel)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255|unique:models,name,' . $mlModel->id,
            'is_default' => 'nullable|boolean'
        ]);

        if ($request->boolean('is_default')) {
            MLModel::query()->update(['is_default' => false]);
            $validated['is_default'] = true;
        } else {
            if ($mlModel->is_default) {
                $otherModel = MLModel::where('id', '!=', $mlModel->id)->first();
                if ($otherModel) {
                    $otherModel->update(['is_default' => true]);
                    $validated['is_default'] = false;
                } else {
                    $validated['is_default'] = true;
                }
            } else {
                $validated['is_default'] = false;
            }
        }

        $mlModel->update($validated);

        return redirect()->route('iot.admin.ml-models.index')
            ->with('success', 'Model machine learning berhasil diupdate');
    }

    /**
     * Remove the specified model from storage.
     */
    public function destroy(MLModel $mlModel)
    {
        // If the model being deleted is the default, assign another one if available
        if ($mlModel->is_default) {
            $otherModel = MLModel::where('id', '!=', $mlModel->id)->first();
            if ($otherModel) {
                $otherModel->update(['is_default' => true]);
            }
        }

        $mlModel->delete();

        return redirect()->route('iot.admin.ml-models.index')
            ->with('success', 'Model machine learning berhasil dihapus');
    }

    public function setDefault(MLModel $mlModel)
    {
        // Reset all models is_default to false
        MLModel::query()->update(['is_default' => false]);
        
        // Set selected model as default
        $mlModel->update(['is_default' => true]);
        
        return redirect()->route('iot.admin.ml-models.index')
            ->with('success', 'Model "' . $mlModel->name . '" berhasil ditetapkan sebagai default untuk semua client.');
    }
}