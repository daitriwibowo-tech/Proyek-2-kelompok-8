<?php

namespace App\Http\Controllers\Iot\Admin;

use App\Http\Controllers\Controller;
use App\Models\AgitatorThreshold;
use App\Models\BlowerThreshold;
use App\Models\OperationType;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class OperationThresholdController extends Controller
{
    /**
     * Display a unified view for Operation Types and Thresholds settings.
     */
    /**
     * Display a unified view for Operation Types and Thresholds settings.
     */
    public function index()
    {
        $operationTypes = OperationType::orderBy('id', 'asc')->get();
        
        // Threshold operations strictly limited to ID 1-4 (>, <, >=, <=)
        $thresholdOperationTypes = OperationType::whereIn('id', [1, 2, 3, 4])->orderBy('id', 'asc')->get();
        if ($thresholdOperationTypes->isEmpty()) {
            $thresholdOperationTypes = OperationType::whereIn('symbol', ['>', '<', '>=', '<='])->orderBy('id', 'asc')->get();
        }

        $agitatorThreshold = AgitatorThreshold::with('operationType')->first();
        $blowerThreshold = BlowerThreshold::with('operationType')->first();

        // Auto-correct existing records if they were set outside ID 1-4
        $defaultOp = $thresholdOperationTypes->first();
        if ($agitatorThreshold && $defaultOp && !in_array($agitatorThreshold->operation_type_id, [1, 2, 3, 4])) {
            $agitatorThreshold->update(['operation_type_id' => $defaultOp->id]);
            $agitatorThreshold->load('operationType');
        }
        if ($blowerThreshold && $defaultOp && !in_array($blowerThreshold->operation_type_id, [1, 2, 3, 4])) {
            $blowerThreshold->update(['operation_type_id' => $defaultOp->id]);
            $blowerThreshold->load('operationType');
        }

        return view('iot.admin.operation_thresholds.index', compact(
            'operationTypes',
            'thresholdOperationTypes',
            'agitatorThreshold',
            'blowerThreshold'
        ));
    }

    /**
     * Store a new operation type.
     */
    public function storeOperationType(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'symbol' => 'required|string|max:50',
        ]);

        OperationType::create($validated);

        return redirect()->back()->with('success', 'Tipe operasi perhitungan berhasil ditambahkan.');
    }

    /**
     * Update an existing operation type.
     */
    public function updateOperationType(Request $request, OperationType $operationType): RedirectResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'symbol' => 'required|string|max:50',
        ]);

        $operationType->update($validated);

        return redirect()->back()->with('success', 'Tipe operasi perhitungan berhasil diperbarui.');
    }

    /**
     * Delete an operation type.
     */
    public function destroyOperationType(OperationType $operationType): RedirectResponse
    {
        // Check if referenced in thresholds
        if ($operationType->agitatorThresholds()->exists() || $operationType->blowerThresholds()->exists()) {
            return redirect()->back()->with('error', 'Tipe operasi tidak dapat dihapus karena sedang digunakan dalam threshold agitator atau blower.');
        }

        $operationType->delete();

        return redirect()->back()->with('success', 'Tipe operasi perhitungan berhasil dihapus.');
    }

    /**
     * Update or create the single Agitator Threshold record.
     */
    public function updateAgitatorThreshold(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'operation_type_id' => [
                'required',
                'exists:operation_types,id',
                function ($attribute, $value, $fail) {
                    $op = OperationType::find($value);
                    if (!$op || (!in_array((int)$value, [1, 2, 3, 4]) && !in_array($op->symbol, ['>', '<', '>=', '<=']))) {
                        $fail('Operasi Agitator Threshold hanya diperbolehkan menggunakan ID 1 - 4 (>, <, >=, <=).');
                    }
                },
            ],
            'threshold_value' => 'required|numeric',
        ]);

        $threshold = AgitatorThreshold::first();

        if ($threshold) {
            $threshold->update($validated);
        } else {
            AgitatorThreshold::create($validated);
        }

        return redirect()->back()->with('success', 'Threshold Agitator berhasil diperbarui.');
    }

    /**
     * Update or create the single Blower Threshold record.
     */
    public function updateBlowerThreshold(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'operation_type_id' => [
                'required',
                'exists:operation_types,id',
                function ($attribute, $value, $fail) {
                    $op = OperationType::find($value);
                    if (!$op || (!in_array((int)$value, [1, 2, 3, 4]) && !in_array($op->symbol, ['>', '<', '>=', '<=']))) {
                        $fail('Operasi Blower Threshold hanya diperbolehkan menggunakan ID 1 - 4 (>, <, >=, <=).');
                    }
                },
            ],
            'threshold_value' => 'required|numeric',
        ]);

        $threshold = BlowerThreshold::first();

        if ($threshold) {
            $threshold->update($validated);
        } else {
            BlowerThreshold::create($validated);
        }

        return redirect()->back()->with('success', 'Threshold Blower berhasil diperbarui.');
    }
}
