<?php

namespace App\Http\Controllers\Iot\Client;

use App\Http\Controllers\Controller;
use App\Models\Dryer;
use App\Models\BedDryer;
use App\Models\Warehouse;
use App\Models\Address;
use App\Models\GrainType;
use App\Models\DryerDetail;
use App\Models\MLModel;
use App\Models\MoistureDetail;
use App\Models\GrainTemperatureDetail;
use App\Models\RoomTemperatureDetail;
use App\Models\RoomHumidityDetail;
use App\Models\InletTemperatureDetail;
use App\Models\InletHumidityDetail;
use App\Models\AgitatorDetail;
use App\Models\AgitatorStatusDetail;
use App\Models\BlowerDetail;
use App\Models\AirFlowDetail;
use App\Models\DevicePairing;
use App\Models\DryerDeviceTargetRequest;
use App\Models\DryerDeviceTarget;
use App\Models\IotPartner;
use App\Models\KategoriKedalamanGabah;
use App\Models\MoistureCalibrationRequest;
use App\Services\DryerTargetMqttService;
use App\Services\DevicePairingMqttService;
use App\Services\MoistureCalibrationMqttService;
use App\Services\MoistureExponentialCalibrationService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class DryerController extends Controller
{
    protected DryerTargetMqttService $targetMqttService;
    protected DevicePairingMqttService $pairingMqttService;

    public function __construct(
        DryerTargetMqttService $targetMqttService,
        DevicePairingMqttService $pairingMqttService
    ) {
        $this->targetMqttService = $targetMqttService;
        $this->pairingMqttService = $pairingMqttService;
    }

    /**
     * Display a listing of dryers with multi-level filters and pagination of 10 per page.
     */
    public function index(Request $request)
    {
        $client = Auth::user()->client;

        // Fetch client addresses for filter dropdown
        $addresses = Address::where('client_id', $client->id)->get();

        // Fetch warehouses for filter dropdown
        $warehousesQuery = Warehouse::whereHas('address', function($q) use ($client) {
            $q->where('client_id', $client->id);
        });
        if ($request->filled('address_id')) {
            $warehousesQuery->where('address_id', $request->address_id);
        }
        $warehouses = $warehousesQuery->get();

        // Fetch bed dryers for filter dropdown
        $bedDryersQuery = BedDryer::whereHas('warehouse.address', function($q) use ($client) {
            $q->where('client_id', $client->id);
        });
        if ($request->filled('warehouse_id')) {
            $bedDryersQuery->where('warehouse_id', $request->warehouse_id);
        } elseif ($request->filled('address_id')) {
            $bedDryersQuery->whereHas('warehouse', function($q) use ($request) {
                $q->where('address_id', $request->address_id);
            });
        }
        $bedDryers = $bedDryersQuery->get();

        // Base query for client's dryers
        $query = Dryer::with([
                'bedDryer.warehouse.address',
                'grainTypes',
                'dryerDetails' => function($q) {
                    $q->latest('date')->latest('time');
                }
            ])
            ->whereHas('bedDryer.warehouse.address', function($q) use ($client) {
                $q->where('client_id', $client->id);
            });

        // Filter: Address
        if ($request->filled('address_id')) {
            $query->whereHas('bedDryer.warehouse', function($q) use ($request) {
                $q->where('address_id', $request->address_id);
            });
        }

        // Filter: Warehouse
        if ($request->filled('warehouse_id')) {
            $query->whereHas('bedDryer', function($q) use ($request) {
                $q->where('warehouse_id', $request->warehouse_id);
            });
        }

        // Filter: Bed Dryer
        if ($request->filled('bed_dryer_id')) {
            $query->where('bed_dryer_id', $request->bed_dryer_id);
        }

        // Filter: Status
        if ($request->filled('status') && $request->status !== 'all') {
            $query->where('status', $request->status);
        }

        // Search Query
        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function($q) use ($search) {
                $q->where('pic_start', 'like', "%{$search}%")
                  ->orWhere('pic_end', 'like', "%{$search}%")
                  ->orWhereHas('bedDryer', function($bq) use ($search) {
                      $bq->where('name', 'like', "%{$search}%")
                         ->orWhereHas('warehouse', function($wq) use ($search) {
                             $wq->where('name', 'like', "%{$search}%")
                                ->orWhereHas('address', function($aq) use ($search) {
                                    $aq->where('label', 'like', "%{$search}%")
                                       ->orWhere('city_name', 'like', "%{$search}%")
                                       ->orWhere('full_address', 'like', "%{$search}%");
                                });
                         });
                  })
                  ->orWhereHas('grainTypes', function($gq) use ($search) {
                      $gq->where('name', 'like', "%{$search}%");
                  });
            });
        }

        // Stats calculation
        $allDryersQuery = Dryer::whereHas('bedDryer.warehouse.address', function($q) use ($client) {
            $q->where('client_id', $client->id);
        });
        $totalCount = (clone $allDryersQuery)->count();
        $ongoingCount = (clone $allDryersQuery)->where('status', Dryer::STATUS_ONGOING)->count();
        $finalizationCount = (clone $allDryersQuery)->where('status', Dryer::STATUS_ON_FINALIZATION)->count();
        $completeCount = (clone $allDryersQuery)->where('status', Dryer::STATUS_COMPLETE)->count();

        // Paginate 10 items per page with query string
        $dryers = $query->orderBy('created_at', 'desc')->paginate(10)->withQueryString();

        return view('iot.client.dryers.index', compact(
            'dryers',
            'addresses',
            'warehouses',
            'bedDryers',
            'totalCount',
            'ongoingCount',
            'finalizationCount',
            'completeCount'
        ));
    }

    /**
     * Show the form for creating a new dryer.
     */
    public function create()
    {
        $client = Auth::user()->client;

        // Get bed dryers that have ACTIVE device paired (status PAIRED) and no active/finalizing dryer
        $bedDryers = BedDryer::where('is_active', true)
        ->whereHas('warehouse', function($q) {
            $q->where('is_active', true);
        })
        ->whereHas('warehouse.address', function($query) use ($client) {
            $query->where('client_id', $client->id)
                  ->where('is_active', true);
        })
        ->whereHas('activeDevicePairings')
        ->with([
            'warehouse.address',
            'activeDevicePairings.iotPartner.iotDevice.iotType'
        ])
        ->get()
        ->filter(function($bedDryer) {
            return !$bedDryer->activeOrFinalizingDryer;
        })
        ->values();

        // Unique warehouses that have at least one ready bed dryer
        $readyWarehouses = $bedDryers->pluck('warehouse')->unique('id')->values();

        $grainTypes = GrainType::all();

        // Get detailed device, calibration offset, and sensor types for each bed dryer
        $bedDryers->each(function($bedDryer) {
            $activePairing = $bedDryer->getCurrentActiveDevicePairing();
            $iotPartner = $activePairing?->iotPartner;
            $device = $iotPartner?->iotDevice;
            $bedDryer->device_name = $device->device_name ?? 'Unknown Device';

            $bedDryer->paired_devices = $bedDryer->activeDevicePairings
                ->map(function($inst) {
                    $partner = $inst->iotPartner;
                    if (!$partner || !$partner->iotDevice) {
                        return null;
                    }
                    $device = $partner->iotDevice;
                    $iotTypeName = $device->iotType->name ?? '';
                    $iotTypeId = $device->iot_type_id ?? null;
                    $isSpr = $this->isSprIotType($iotTypeId, $iotTypeName);

                    $isOnline = $this->pairingMqttService->isDeviceOnline($partner);

                    $moistureOffset = null;
                    $agitatorOffset = null;
                    $blowerOffset = null;

                    if (in_array(strtolower($iotTypeName), ['spr', 'sensor all-in-one', 'spr & spha'])) {
                        $moistureOffset = number_format($partner->getCurrentMoistureOffset(), 2) . ' %';
                    } elseif (in_array(strtolower($iotTypeName), ['spha', 'aktuator agitator & blower', 'burner'])) {
                        $agitatorCal = \App\Models\AgitatorThresholdCalibration::where('iot_partner_id', $partner->id)->with('operatorType')->latest()->first();
                        $blowerCal = \App\Models\BlowerThresholdCalibration::where('iot_partner_id', $partner->id)->with('operatorType')->latest()->first();
                        $agitatorOffset = $agitatorCal ? ($agitatorCal->operatorType->symbol . ' ' . number_format($agitatorCal->threshold_value, 2)) : 'Belum Diatur';
                        $blowerOffset = $blowerCal ? ($blowerCal->operatorType->symbol . ' ' . number_format($blowerCal->threshold_value, 2)) : 'Belum Diatur';
                    }

                    return (object)[
                        'iot_partner_id' => $partner->id,
                        'iot_type_id' => $iotTypeId,
                        'is_spr' => $isSpr,
                        'device_name' => $device->device_name ?? 'Perangkat IoT',
                        'iot_type' => $iotTypeName,
                        'is_online' => $isOnline,
                        'moisture_offset' => $moistureOffset,
                        'agitator_offset' => $agitatorOffset,
                        'blower_offset' => $blowerOffset,
                        'sensor_types' => $this->getSensorTypesByIotType($iotTypeName)
                    ];
                })->filter()->values();
        });

        return view('iot.client.dryers.create', compact('bedDryers', 'readyWarehouses', 'grainTypes'));
    }

    /**
     * Store a newly created dryer.
     */
    public function store(Request $request)
    {
        $request->validate([
            'bed_dryer_id' => 'required|exists:bed_dryers,id',
            'grain_type_ids' => 'required|array|min:1',
            'grain_type_ids.*' => 'exists:grain_types,id',
            'target_moisture' => 'required|numeric|min:1|max:100',
            'initial_weight' => 'required|numeric|min:1',
            'custom_composition' => 'sometimes|boolean',
            'weight_composition' => 'required_if:custom_composition,1|array',
            'weight_composition.*' => 'nullable|numeric|min:0',
            'percent_composition' => 'required_if:custom_composition,1|array',
            'percent_composition.*' => 'nullable|numeric|min:0|max:100',
        ]);

        $client = Auth::user()->client;

        // Verify bed dryer belongs to client
        $bedDryer = BedDryer::whereHas('warehouse.address', function($query) use ($client) {
            $query->where('client_id', $client->id);
        })->find($request->bed_dryer_id);

        if (!$bedDryer) {
            $msg = 'Bed dryer tidak ditemukan atau Anda tidak memiliki akses.';
            return $request->ajax()
                ? response()->json(['success' => false, 'message' => $msg], 404)
                : redirect()->back()->with('error', $msg);
        }

        // Check if bed dryer already has active dryer or dryer on finalization
        if ($bedDryer->activeOrFinalizingDryer) {
            $existingDryer = $bedDryer->activeOrFinalizingDryer;
            $msg = $existingDryer->status === Dryer::STATUS_ON_FINALIZATION
                ? 'Bed dryer ini masih memiliki proses pengeringan yang belum diisi berat aksirnya (Status: Finalisasi). Silakan isi berat akhir terlebih dahulu.'
                : 'Bed dryer ini sedang digunakan dalam proses pengeringan lain yang masih berjalan.';
            return $request->ajax()
                ? response()->json(['success' => false, 'message' => $msg], 422)
                : redirect()->back()->with('error', $msg);
        }

        // Check if device is paired
        if (!$bedDryer->hasActiveDevicePaired()) {
            $msg = 'Tidak ada perangkat IoT terpasang yang aktif pada Bed Dryer ini.';
            return $request->ajax()
                ? response()->json(['success' => false, 'message' => $msg], 422)
                : redirect()->back()->with('error', $msg);
        }

        // Validate composition before transaction & Dryer creation
        $grainTypesData = [];
        $grainTypeIds = $request->grain_type_ids;
        $initialWeight = floatval($request->initial_weight);
        $useCustom = $request->boolean('custom_composition', false);

        if ($useCustom) {
            $weights = $request->input('weight_composition', []);
            $percents = $request->input('percent_composition', []);
            $totalWeight = 0;

            foreach ($grainTypeIds as $id) {
                $weight = isset($weights[$id]) && $weights[$id] !== '' ? floatval($weights[$id]) : 0.0;
                $percent = isset($percents[$id]) && $percents[$id] !== '' ? floatval($percents[$id]) : 0.0;

                if ($weight <= 0 && $percent > 0) {
                    $weight = ($percent / 100) * $initialWeight;
                } elseif ($percent <= 0 && $weight > 0) {
                    $percent = $initialWeight > 0 ? ($weight / $initialWeight) * 100 : 0.0;
                }

                $totalWeight += $weight;

                $grainTypesData[$id] = [
                    'weight_composition' => round($weight, 2),
                    'percent_composition' => round($percent, 2),
                ];
            }

            if (abs($totalWeight - $initialWeight) > 0.5) {
                $msg = 'Total berat komposisi (' . round($totalWeight, 2) . ' kg) harus pas 100% dengan total berat awal (' . $initialWeight . ' kg).';
                return $request->ajax()
                    ? response()->json(['success' => false, 'message' => $msg], 422)
                    : redirect()->back()->with('error', $msg);
            }
        } else {
            $count = count($grainTypeIds);
            if ($count > 0) {
                $equalWeight = $initialWeight / $count;
                $equalPercent = 100 / $count;

                foreach ($grainTypeIds as $id) {
                    $grainTypesData[$id] = [
                        'weight_composition' => round($equalWeight, 2),
                        'percent_composition' => round($equalPercent, 2),
                    ];
                }
            }
        }

        $now = Carbon::now();

        DB::beginTransaction();
        try {
            $adminDefault = MLModel::getAdminDefault();

            // Hitung rata-rata tertimbang densitas curah (kg/m3) dari varietas gabah yang dipilih
            $selectedGrainTypes = GrainType::whereIn('id', $grainTypeIds)->get()->keyBy('id');
            $weightedDensitySum = 0.0;
            $percentSum = 0.0;

            foreach ($grainTypesData as $grainId => $composition) {
                $grain = $selectedGrainTypes->get($grainId);
                $density = ($grain && $grain->bulk_density > 0)
                    ? (float) $grain->bulk_density
                    : GrainType::DEFAULT_BULK_DENSITY_KG_M3;
                $percent = (float) ($composition['percent_composition'] ?? 0.0);

                if ($percent > 0) {
                    $weightedDensitySum += $density * $percent;
                    $percentSum += $percent;
                }
            }

            $effectiveBulkDensity = $percentSum > 0
                ? ($weightedDensitySum / $percentSum)
                : GrainType::DEFAULT_BULK_DENSITY_KG_M3;

            // Calculate grain_length (cm) = ((initial_weight / bulk_density) / (length * width)) * 100
            $grainLength = null;
            if (!empty($bedDryer->length) && !empty($bedDryer->width) && $bedDryer->length > 0 && $bedDryer->width > 0) {
                $grainLength = (($request->initial_weight / $effectiveBulkDensity) / ($bedDryer->length * $bedDryer->width)) * 100;
            }

            // Create dryer (use_token set to true automatically, no token balance check)
            $dryer = Dryer::create([
                'bed_dryer_id' => $request->bed_dryer_id,
                'target_moisture' => $request->target_moisture,
                'initial_weight' => $request->initial_weight,
                'grain_length' => $grainLength,
                'pic_start' => Auth::id(),
                'start_date' => $now->format('Y-m-d'),
                'start_time' => $now->format('H:i:s'),
                'status' => Dryer::STATUS_PENDING,
                'use_token' => true,
                'model_id' => $adminDefault?->id
            ]);

            $dryer->grainTypes()->attach($grainTypesData);

            DB::commit();

            // Send target moisture & grain length to devices via MQTT (OUTSIDE DB transaction to prevent lock contention)
            $sendResults = $this->targetMqttService->sendTargetToNeededDevices($dryer);

            // Process PRE Dry remote calibration (Mode B live trim) if submitted
            $this->processRemoteCalibrationInputs($request, $dryer, 'pre dry');

            session()->flash('target_send_results', $sendResults);
            session()->flash('dryer_id', $dryer->id);

            if ($request->ajax()) {
                return response()->json([
                    'success' => true,
                    'dryer_id' => $dryer->id,
                    'send_results' => $sendResults,
                    'redirect_url' => route('iot.client.dryers.show', $dryer->id)
                ]);
            }

            return redirect()->route('iot.client.dryers.show', $dryer->id)
                ->with('info', 'Proses pengeringan berhasil dibuat. Parameter target sedang dikirimkan ke perangkat.');

        } catch (\Exception $e) {
            DB::rollBack();
            if ($request->ajax()) {
                return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
            }
            return redirect()->back()->with('error', 'Gagal membuat pengeringan: ' . $e->getMessage());
        }
    }

    /**
     * Display the specified dryer with real-time monitoring.
     */
    public function show(Dryer $dryer)
    {
        $client = Auth::user()->client;

        if (!$this->verifyOwnership($dryer, $client)) {
            abort(403, 'Unauthorized action.');
        }

        // Jika status masih PENDING, cek apakah semua target sudah terkonfirmasi
        if ($dryer->status === Dryer::STATUS_PENDING) {
            $allConfirmed = $this->targetMqttService->areAllTargetsConfirmed($dryer);
            $devicesNeedingTarget = $this->targetMqttService->getDevicesNeedingTarget($dryer);

            if ($allConfirmed || empty($devicesNeedingTarget)) {
                $dryer->update(['status' => Dryer::STATUS_ONGOING]);

                if ($dryer->use_token && $client->tokenBalance) {
                    $client->tokenBalance->deductToken(1);
                }
            }
        }

        // Load relationships
        $dryer->load(['bedDryer.warehouse.address', 'grainTypes', 'mlModel']);

        // Get device pairing info - HANYA yang AKTIF (status PAIRED)
        $activePairing = $dryer->bedDryer->getCurrentActiveDevicePairing();
        $deviceName = $activePairing?->iotPartner?->iotDevice?->device_name ?? 'Unknown';

        // Get active paired devices with their sensor types and calibration for this dryer session
        $pairedDevices = $dryer->getDevicePairings()->map(function($inst) use ($dryer) {
            $partner = $inst->iotPartner;
            if (!$partner || !$partner->iotDevice) {
                return null;
            }
            $iotType = $partner->iotDevice->iotType;
            $iotTypeName = $iotType->name ?? '';
            $device = $partner->iotDevice;

            $calibrationOffset = null;
            if (in_array($iotTypeName, ['spr', 'Spr', 'Sensor All-in-One'])) {
                $calibrationOffset = $partner->getCurrentMoistureOffset();
            }

            $sensorData = $this->getSensorDataStructure($iotTypeName);
            $latestValues = $this->getLatestDeviceSensorValuesForDryer($inst->id, $iotTypeName, $dryer);

            return (object)[
                'id' => $inst->id,
                'iot_partner_id' => $partner->id,
                'iot_type_id' => $device->iot_type_id ?? null,
                'is_spr' => $this->isSprIotType($device->iot_type_id ?? null, $iotTypeName),
                'device_name' => $device->device_name ?? 'Unknown',
                'iot_type' => $iotTypeName,
                'iot_type_name' => $iotTypeName,
                'calibration_offset' => $calibrationOffset,
                'sensor_data_structure' => $sensorData,
                'latest_values' => $latestValues
            ];
        })->filter();

        $calibrationDevices = $pairedDevices->unique('iot_partner_id')->values();
        if ($calibrationDevices->isEmpty() && $dryer->bedDryer) {
            $calibrationDevices = $dryer->bedDryer->activeDevicePairings->map(function($inst) {
                $partner = $inst->iotPartner;
                if (!$partner || !$partner->iotDevice) {
                    return null;
                }
                $device = $partner->iotDevice;
                $iotTypeName = $device->iotType->name ?? '';
                return (object)[
                    'iot_partner_id' => $partner->id,
                    'iot_type_id' => $device->iot_type_id ?? null,
                    'is_spr' => $this->isSprIotType($device->iot_type_id ?? null, $iotTypeName),
                    'device_name' => $device->device_name ?? 'Perangkat IoT',
                    'iot_type' => $iotTypeName,
                ];
            })->filter()->values();
        }

        // Get latest aggregated data from dryer_details
        $latestData = $dryer->dryerDetails()
            ->latest('date')
            ->latest('time')
            ->first();

        // Get statistics
        $statistics = $this->getStatistics($dryer);

        // Get grain types list
        $grainTypesList = $dryer->grainTypes->pluck('name')->implode(', ');

        // Calculate progress to target moisture
        $progress = 0;
        if ($latestData && $latestData->moisture_avg && $dryer->target_moisture) {
            $initialMoisture = 25;
            $moistureReduction = $initialMoisture - $latestData->moisture_avg;
            $totalReductionNeeded = $initialMoisture - $dryer->target_moisture;
            $progress = $totalReductionNeeded > 0 ? min(100, max(0, ($moistureReduction / $totalReductionNeeded) * 100)) : 0;
        }

        // Calculate estimated remaining time
        $estimatedRemaining = $this->calculateEstimatedRemaining($dryer, $latestData);

        return view('iot.client.dryers.show', compact(
            'dryer',
            'latestData',
            'statistics',
            'deviceName',
            'pairedDevices',
            'calibrationDevices',
            'grainTypesList',
            'progress',
            'estimatedRemaining'
        ));
    }

    /**
     * Determine whether an IoT device type represents an SPR moisture sensor.
     */
    private function isSprIotType($iotTypeId, string $iotTypeName): bool
    {
        return in_array((int) $iotTypeId, [1, 4], true)
            || in_array(strtolower($iotTypeName), ['spr', 'sensor all-in-one', 'spr & spha', 'tombak'], true);
    }

    /**
     * Edit the specified dryer.
     */
    public function edit(Dryer $dryer)
    {
        $client = Auth::user()->client;

        if (!$this->verifyOwnership($dryer, $client)) {
            abort(403, 'Unauthorized action.');
        }

        $grainTypes = GrainType::all();

        return view('iot.client.dryers.edit', compact('dryer', 'grainTypes'));
    }

    /**
     * Update the specified dryer.
     */
    public function update(Request $request, Dryer $dryer)
    {
        $client = Auth::user()->client;

        if (!$this->verifyOwnership($dryer, $client)) {
            abort(403, 'Unauthorized action.');
        }

        $request->validate([
            'target_moisture' => 'required|numeric|min:1|max:100',
            'initial_weight' => 'required|numeric|min:0',
            'grain_type_ids' => 'required|array|min:1',
            'grain_type_ids.*' => 'exists:grain_types,id',
            'custom_composition' => 'sometimes|boolean',
            'weight_composition' => 'required_if:custom_composition,1|array',
            'weight_composition.*' => 'nullable|numeric|min:0',
            'percent_composition' => 'required_if:custom_composition,1|array',
            'percent_composition.*' => 'nullable|numeric|min:0|max:100',
        ]);

        $grainTypesData = [];
        $grainTypeIds = $request->grain_type_ids;
        $initialWeight = floatval($request->initial_weight);
        $useCustom = $request->boolean('custom_composition', false);

        if ($useCustom) {
            $weights = $request->input('weight_composition', []);
            $percents = $request->input('percent_composition', []);
            $totalWeight = 0;

            foreach ($grainTypeIds as $id) {
                $weight = isset($weights[$id]) && $weights[$id] !== '' ? floatval($weights[$id]) : 0.0;
                $percent = isset($percents[$id]) && $percents[$id] !== '' ? floatval($percents[$id]) : 0.0;

                // Sync calculations
                if ($weight <= 0 && $percent > 0) {
                    $weight = ($percent / 100) * $initialWeight;
                } elseif ($percent <= 0 && $weight > 0) {
                    $percent = $initialWeight > 0 ? ($weight / $initialWeight) * 100 : 0.0;
                }

                $totalWeight += $weight;

                $grainTypesData[$id] = [
                    'weight_composition' => round($weight, 2),
                    'percent_composition' => round($percent, 2),
                ];
            }

            if (round($totalWeight, 2) > round($initialWeight, 2)) {
                return redirect()->back()->with('error', 'Total berat komposisi (' . round($totalWeight, 2) . ' kg) tidak boleh melebihi berat awal (' . $initialWeight . ' kg).');
            }
        } else {
            // Split equally
            $count = count($grainTypeIds);
            if ($count > 0) {
                $equalWeight = $initialWeight / $count;
                $equalPercent = 100 / $count;

                foreach ($grainTypeIds as $id) {
                    $grainTypesData[$id] = [
                        'weight_composition' => round($equalWeight, 2),
                        'percent_composition' => round($equalPercent, 2),
                    ];
                }
            }
        }

        $dryer->update([
            'target_moisture' => $request->target_moisture,
            'initial_weight' => $request->initial_weight,
        ]);

        $dryer->grainTypes()->sync($grainTypesData);

        return redirect()->route('iot.client.dryers.show', $dryer->id)
            ->with('success', 'Drying process updated successfully.');
    }

    /**
     * Remove the specified dryer.
     */
    public function destroy(Dryer $dryer)
    {
        $client = Auth::user()->client;

        if (!$this->verifyOwnership($dryer, $client)) {
            abort(403, 'Unauthorized action.');
        }

        if ($dryer->status === Dryer::STATUS_ONGOING) {
            return redirect()->back()->with('error', 'Cannot delete an ongoing drying process.');
        }

        $dryer->delete();

        return redirect()->route('iot.client.dryers.index')
            ->with('success', 'Drying process deleted successfully.');
    }

    /**
     * Complete the dryer process (either fully complete with final_weight or on_finalization).
     */
    public function complete(Request $request, Dryer $dryer)
    {
        $client = Auth::user()->client;
        
        if (!$this->verifyOwnership($dryer, $client)) {
            return redirect()->back()->with('error', 'Unauthorized action.');
        }

        if ($dryer->status !== Dryer::STATUS_ONGOING) {
            return redirect()->back()->with('error', 'Proses pengeringan ini tidak dalam status berlangsung.');
        }

        $finishOption = $request->input('finish_option', 'complete'); // 'complete' or 'on_finalization'
        $finalWeight = null;

        if ($finishOption === 'complete' || $request->filled('final_weight')) {
            $request->validate([
                'final_weight' => 'required|numeric|min:0|max:' . $dryer->initial_weight,
                'use_custom_datetime' => 'sometimes|boolean',
                'end_date' => 'required_if:use_custom_datetime,1|nullable|date',
                'end_time' => 'required_if:use_custom_datetime,1|nullable|date_format:H:i:s'
            ]);
            $finalWeight = $request->final_weight;
            $newStatus = Dryer::STATUS_COMPLETE;
        } else {
            $request->validate([
                'use_custom_datetime' => 'sometimes|boolean',
                'end_date' => 'required_if:use_custom_datetime,1|nullable|date',
                'end_time' => 'required_if:use_custom_datetime,1|nullable|date_format:H:i:s'
            ]);
            $newStatus = Dryer::STATUS_ON_FINALIZATION;
        }

        $now = Carbon::now();
        $startDateTime = Carbon::parse($dryer->start_date->format('Y-m-d') . ' ' . $dryer->start_time->format('H:i:s'));
        
        $endDate = $now->format('Y-m-d');
        $endTime = $now->format('H:i:s');

        // Check if using custom datetime
        if ($request->boolean('use_custom_datetime', false)) {
            $endDate = $request->end_date;
            $endTime = $request->end_time;
            
            $endDateTime = Carbon::parse($endDate . ' ' . $endTime);
            
            // Validate end date cannot be before start date
            if ($endDateTime->lt($startDateTime)) {
                return redirect()->back()->with('error', 'End date/time cannot be earlier than start date/time (' . $startDateTime->format('Y-m-d H:i:s') . ').');
            }
            
            // Validate end date cannot be after current time
            if ($endDateTime->gt($now)) {
                return redirect()->back()->with('error', 'End date/time cannot be in the future. Please select a time up to now.');
            }
            
            // Validate date range - end date must be same as start date or current date
            $startDateStr = $startDateTime->format('Y-m-d');
            $endDateStr = $endDateTime->format('Y-m-d');
            $currentDateStr = $now->format('Y-m-d');
            
            if ($endDateStr !== $startDateStr && $endDateStr !== $currentDateStr) {
                return redirect()->back()->with('error', 'End date can only be the same as start date (' . $startDateStr . ') or today (' . $currentDateStr . ').');
            }
            
            $duration = (int) round($startDateTime->diffInMinutes($endDateTime));
        } else {
            $duration = (int) round($startDateTime->diffInMinutes($now));
        }

        $dryer->update([
            'status' => $newStatus,
            'end_date' => $endDate,
            'end_time' => $endTime,
            'final_weight' => $finalWeight,
            'pic_end' => Auth::id(),
            'actual_duration' => $duration
        ]);

        // Process POST Dry remote calibration (Mode B live trim) if submitted
        $this->processRemoteCalibrationInputs($request, $dryer, 'post dry');
        
        $message = $newStatus === Dryer::STATUS_COMPLETE 
            ? 'Proses pengeringan berhasil diselesaikan.' 
            : 'Proses pengeringan selesai (Status: Finalisasi). Silakan isi berat akhir nanti.';

        return redirect()->route('iot.client.dryers.show', $dryer->id)
            ->with('success', $message);
    }

    /**
     * Submit final weight for a dryer with status on_finalization.
     */
    public function submitFinalWeight(Request $request, Dryer $dryer)
    {
        $client = Auth::user()->client;

        if (!$this->verifyOwnership($dryer, $client)) {
            return redirect()->back()->with('error', 'Unauthorized action.');
        }

        if ($dryer->status !== Dryer::STATUS_ON_FINALIZATION) {
            return redirect()->back()->with('error', 'Proses pengeringan ini tidak dalam tahap finalisasi.');
        }

        $request->validate([
            'final_weight' => 'required|numeric|min:0|max:' . $dryer->initial_weight,
        ]);

        $dryer->update([
            'final_weight' => $request->final_weight,
            'status' => Dryer::STATUS_COMPLETE,
            'pic_end' => $dryer->pic_end ?? Auth::id()
        ]);

        // Process POST Dry remote calibration (Mode B live trim) if submitted during finalization
        $this->processRemoteCalibrationInputs($request, $dryer, 'post dry');

        return redirect()->route('iot.client.dryers.show', $dryer->id)
            ->with('success', 'Berat akhir berhasil disimpan dan status pengeringan menjadi Selesai.');
    }

    /**
     * Process remote SPR calibration inputs (PRE Dry / POST Dry) via Mode B live trim and send via MQTT.
     */
    protected function processRemoteCalibrationInputs(Request $request, Dryer $dryer, string $phase): void
    {
        $kalibrasi = $request->input('kalibrasi_jarak_jauh');
        if (!is_array($kalibrasi)) {
            return;
        }

        $partnerIds = $kalibrasi['iot_partner_id'] ?? [];
        $lowers = $kalibrasi['lower'] ?? [];
        $uppers = $kalibrasi['upper'] ?? [];
        $arDevices = $kalibrasi['ar_device'] ?? [];
        $manualAdcs = $kalibrasi['median_adc'] ?? [];

        if (!is_array($partnerIds) || empty($partnerIds)) {
            return;
        }

        $client = Auth::user()->client;
        $calcService = app(MoistureExponentialCalibrationService::class);
        $calibMqttService = app(MoistureCalibrationMqttService::class);

        $bedDryer = $dryer->bedDryer;
        $baseAreaM2 = ($bedDryer && $bedDryer->length > 0 && $bedDryer->width > 0)
            ? ((float) $bedDryer->length * (float) $bedDryer->width)
            : MoistureExponentialCalibrationService::DEFAULT_BASE_AREA_M2;

        $dryer->loadMissing('grainTypes');
        $weightedDensitySum = 0.0;
        $percentSum = 0.0;
        foreach ($dryer->grainTypes as $grain) {
            $density = ($grain->bulk_density !== null && $grain->bulk_density > 0)
                ? (float) $grain->bulk_density
                : GrainType::DEFAULT_BULK_DENSITY_KG_M3;
            $percent = (float) ($grain->pivot?->percent_composition ?? 0.0);
            if ($percent > 0) {
                $weightedDensitySum += $density * $percent;
                $percentSum += $percent;
            }
        }
        $effectiveDensityKgM3 = $percentSum > 0
            ? ($weightedDensitySum / $percentSum)
            : GrainType::DEFAULT_BULK_DENSITY_KG_M3;

        $heightCm = ($dryer->grain_length !== null && (float) $dryer->grain_length > 0)
            ? (float) $dryer->grain_length
            : $calcService->estimateHeightCm((float) $dryer->initial_weight, $effectiveDensityKgM3, $baseAreaM2);
        $depthMeter = $calcService->resolveClosestDepthMeter($heightCm);

        foreach ($partnerIds as $index => $partnerIdRaw) {
            if ($partnerIdRaw === null || $partnerIdRaw === '' || !is_numeric($partnerIdRaw)) {
                continue;
            }

            $lowerVal = isset($lowers[$index]) && is_numeric($lowers[$index]) ? (float) $lowers[$index] : null;
            $upperVal = isset($uppers[$index]) && is_numeric($uppers[$index]) ? (float) $uppers[$index] : null;

            if ($lowerVal === null && $upperVal === null) {
                continue;
            }

            $iotPartner = IotPartner::where('id', (int) $partnerIdRaw)
                ->where('client_id', $client->id)
                ->first();

            if ($iotPartner === null) {
                continue;
            }

            $medianAdc = isset($manualAdcs[$index]) && is_numeric($manualAdcs[$index])
                ? (float) $manualAdcs[$index]
                : $calcService->resolveLatestMedianAdc($iotPartner);

            if ($medianAdc === null) {
                Log::warning('Skipping remote Mode B calibration because no live median ADC is available yet.', [
                    'dryer_id' => $dryer->id,
                    'iot_partner_id' => $iotPartner->id,
                    'phase' => $phase,
                ]);
                continue;
            }

            $pairing = DevicePairing::where('iot_partner_id', $iotPartner->id)
                ->where('bed_dryer_id', $dryer->bed_dryer_id)
                ->latest('id')
                ->first();

            $arDevice = isset($arDevices[$index]) && is_string($arDevices[$index]) && $arDevices[$index] !== ''
                ? $arDevices[$index]
                : 'AR1';

            try {
                $result = $calcService->applyModeB(
                    iotPartner: $iotPartner,
                    medianAdc: $medianAdc,
                    bottomReadings: $lowerVal !== null ? [$lowerVal] : [],
                    topReadings: $upperVal !== null ? [$upperVal] : [],
                    arDevice: $arDevice,
                    depthMeter: $depthMeter,
                    dryerId: $dryer->id,
                    devicePairingId: $pairing?->id,
                    userId: Auth::id(),
                    phase: $phase
                );

                $calibMqttService->sendExponentialProfile(
                    iotPartner: $iotPartner,
                    profile: $result['profile'],
                    action: MoistureCalibrationRequest::ACTION_MODE_B,
                    compensation: $result['compensation'],
                    calibration: $result['calibration'],
                    pileHeightCm: $heightCm
                );
            } catch (\Throwable $e) {
                Log::error('Failed to apply remote Mode B calibration', [
                    'dryer_id' => $dryer->id,
                    'iot_partner_id' => $iotPartner->id,
                    'phase' => $phase,
                    'error' => $e->getMessage(),
                ]);
            }
        }
    }

    /**
     * Stop drying process manually.
     */
    public function stopDrying(Request $request, Dryer $dryer)
    {
        $client = Auth::user()->client;

        if (!$this->verifyOwnership($dryer, $client)) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        if ($dryer->status !== Dryer::STATUS_ONGOING) {
            return response()->json(['error' => 'Drying process is already completed.'], 422);
        }

        $now = Carbon::now();

        // Calculate duration in minutes
        $start = Carbon::parse($dryer->start_date->format('Y-m-d') . ' ' . $dryer->start_time->format('H:i:s'));
        $duration = (int) round($start->diffInMinutes($now));

        $dryer->update([
            'status' => Dryer::STATUS_ON_FINALIZATION,
            'end_date' => $now->format('Y-m-d'),
            'end_time' => $now->format('H:i:s'),
            'pic_end' => Auth::id(),
            'actual_duration' => $duration
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Proses pengeringan berhasil diselesaikan (dalam tahap finalisasi).'
        ]);
    }

    /**
     * Start drying manually (if user doesn't want to wait)
     */
    public function startDrying(Request $request, Dryer $dryer)
    {
        $client = Auth::user()->client;

        if (!$this->verifyOwnership($dryer, $client)) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        if ($dryer->status !== Dryer::STATUS_PENDING) {
            return response()->json(['error' => 'Drying process is already ' . $dryer->status], 422);
        }

        // Update status to ongoing
        $dryer->update(['status' => Dryer::STATUS_ONGOING]);

        // Deduct token if using
        if ($dryer->use_token && $client->tokenBalance) {
            $client->tokenBalance->deductToken(1);
        }

        try {
            broadcast(new \App\Events\DryerStarted($dryer));
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('Gagal broadcast DryerStarted pada startDrying: ' . $e->getMessage());
        }

        return response()->json([
            'success' => true,
            'message' => 'Drying process started successfully.'
        ]);
    }

    /**
     * Get history data with pagination (100 items per page).
     * DATA PER DETIK dari dryer_details
     */
    public function getHistory(Dryer $dryer, Request $request)
    {
        $client = Auth::user()->client;

        if (!$this->verifyOwnership($dryer, $client)) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        // Only return data if using token
        if (!$dryer->use_token) {
            return response()->json([
                'success' => true,
                'data' => [],
                'current_page' => 1,
                'last_page' => 1,
                'total' => 0,
                'per_page' => 100
            ]);
        }

        $page = $request->get('page', 1);
        $perPage = 100; // Fixed 100 items per page

        $history = $dryer->dryerDetails()
            ->orderBy('date', 'desc')
            ->orderBy('time', 'desc')
            ->paginate($perPage, ['*'], 'page', $page);

        // Format data untuk frontend - FIX: Format date dan time dengan benar
        $formattedHistory = $history->map(function($detail) {
            // Extract date and time properly
            $date = $detail->date;
            $time = $detail->time;

            // Jika date adalah Carbon object, format dengan benar
            if ($date instanceof Carbon) {
                $date = $date->format('Y-m-d');
            } elseif (is_string($date)) {
                try {
                    $date = Carbon::parse($date)->format('Y-m-d');
                } catch (\Exception $e) {}
            }

            // Jika time adalah Carbon object, format dengan benar
            if ($time instanceof Carbon) {
                $time = $time->format('H:i:s');
            } elseif (is_string($time)) {
                try {
                    $time = Carbon::parse($time)->format('H:i:s');
                } catch (\Exception $e) {}
            }

            // Format duration
            $duration = $detail->duration;
            $durationFormatted = '-';
            if ($duration) {
                $hours = floor($duration / 3600);
                $minutes = floor(($duration % 3600) / 60);
                $seconds = $duration % 60;
                $durationFormatted = sprintf("%02d:%02d:%02d", $hours, $minutes, $seconds);
            }

            return [
                'date' => $date,
                'time' => $time,
                'moisture_avg' => $detail->moisture_avg,
                'inlet_temperature_avg' => $detail->inlet_temperature_avg,
                'inlet_temperature_value' => $detail->inlet_temperature_avg,
                'inlet_humidity_avg' => $detail->inlet_humidity_avg,
                'inlet_humidity_value' => $detail->inlet_humidity_avg,
                'grain_temperature_avg' => $detail->grain_temperature_avg,
                'room_temperature_avg' => $detail->room_temperature_avg,
                'room_humidity_avg' => $detail->room_humidity_avg,
                'or_agitator_status' => $detail->or_agitator_status,
                'or_blower_status' => $detail->or_blower_status,
                'air_flow_avg' => $detail->air_flow_avg,
                'agitator_status' => $detail->or_agitator_status,
                'duration' => $duration,
                'duration_formatted' => $durationFormatted,
            ];
        });

        return response()->json([
            'success' => true,
            'data' => $formattedHistory,
            'current_page' => $history->currentPage(),
            'last_page' => $history->lastPage(),
            'total' => $history->total(),
            'per_page' => $history->perPage(),
        ]);
    }

    /**
     * Get initial data for WebSocket connection
     */
    public function getWebsocketInitialData(Dryer $dryer)
    {
        $client = Auth::user()->client;

        if (!$this->verifyOwnership($dryer, $client)) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        // Get latest data - OPTIMIZED QUERY
        $latestData = $dryer->dryerDetails()
            ->select(['moisture_avg', 'inlet_temperature_avg', 'inlet_humidity_avg', 'grain_temperature_avg', 
                    'room_temperature_avg', 'room_humidity_avg', 'or_agitator_status', 'or_blower_status', 'air_flow_avg', 'date', 'time'])
            ->latest('date')
            ->latest('time')
            ->first();

        // Get chart data - FULL HISTORY FROM START TO END OF DRYING
        $chartData = $dryer->dryerDetails()
            ->select(['date', 'time', 'moisture_avg', 'inlet_temperature_avg', 'inlet_humidity_avg', 
                    'grain_temperature_avg', 'room_temperature_avg', 'room_humidity_avg', 'air_flow_avg'])
            ->orderBy('date', 'asc')
            ->orderBy('time', 'asc')
            ->get();

        // Get paired devices with sensor data for this dryer session
        $pairedDevices = $dryer->getDevicePairings()->map(function($inst) use ($dryer) {
            $partner = $inst->iotPartner;
            if (!$partner || !$partner->iotDevice) {
                return null;
            }
            $iotTypeName = $partner->iotDevice->iotType->name ?? '';
            $device = $partner->iotDevice;

            $calibrationOffset = null;
            if (in_array($iotTypeName, ['spr', 'Spr', 'Sensor All-in-One'])) {
                $calibrationOffset = $partner->getCurrentMoistureOffset();
            }

            $sensorDataStructure = $this->getSensorDataStructure($iotTypeName);
            $latestValues = $this->getLatestDeviceSensorValuesForDryer($inst->id, $iotTypeName, $dryer);

            return [
                'id' => $inst->id,
                'iot_partner_id' => $partner->id,
                'iot_device_id' => $device->id,
                'device_name' => $device->device_name ?? 'Unknown',
                'iot_type_name' => $iotTypeName,
                'calibration_offset' => $calibrationOffset,
                'sensor_data_structure' => $sensorDataStructure,
                'latest_values' => $latestValues
            ];
        })->filter();

        // Get agitator stats - OPTIMIZED
        $agitatorStats = $this->getRealtimeAgitatorStats($dryer);

        // Get history data - FIRST PAGE ONLY
        $history = $dryer->dryerDetails()
            ->select(['date', 'time', 'moisture_avg', 'inlet_temperature_avg', 'inlet_humidity_avg', 
                    'grain_temperature_avg', 'room_temperature_avg', 'room_humidity_avg', 
                    'or_agitator_status', 'or_blower_status', 'air_flow_avg', 'duration'])
            ->orderBy('date', 'desc')
            ->orderBy('time', 'desc')
            ->paginate(50);

        return response()->json([
            'success' => true,
            'dryer' => [
                'id' => $dryer->id,
                'status' => $dryer->status,
                'target_moisture' => $dryer->target_moisture,
                'start_date' => $dryer->start_date?->format('Y-m-d'),
                'start_time' => $dryer->start_time?->format('H:i:s'),
                'use_token' => $dryer->use_token,
                'grain_types' => $dryer->grainTypes->pluck('name')->implode(', '),
                'grain_types_details' => $dryer->grainTypes->map(function($gt) {
                    return [
                        'name' => $gt->name,
                        'weight_composition' => $gt->pivot->weight_composition,
                        'percent_composition' => $gt->pivot->percent_composition
                    ];
                }),
                'ml_model' => $dryer->mlModel?->name,
                'warehouse_name' => $dryer->bedDryer->warehouse->name ?? 'Unknown',
                'final_weight' => $dryer->final_weight,
                'pic_start_name' => $dryer->picStartUser?->name ?? '-',
                'pic_end_name' => $dryer->picEndUser?->name ?? '-',
            ],
            'latest_data' => $latestData ? [
                'moisture_avg' => $latestData->moisture_avg,
                'inlet_temperature_avg' => $latestData->inlet_temperature_avg,
                'inlet_humidity_avg' => $latestData->inlet_humidity_avg,
                'grain_temperature_avg' => $latestData->grain_temperature_avg,
                'room_temperature_avg' => $latestData->room_temperature_avg,
                'room_humidity_avg' => $latestData->room_humidity_avg,
                'date' => $this->formatDate($latestData->date),
                'time' => $this->formatTime($latestData->time)
            ] : null,
            'chart_data' => $this->formatChartData($chartData),
            'paired_devices' => $pairedDevices,
            'agitator_stats' => $agitatorStats,
            'history' => [
                'data' => $this->formatHistoryData($history->items()),
                'current_page' => $history->currentPage(),
                'last_page' => $history->lastPage(),
                'total' => $history->total(),
                'per_page' => $history->perPage()
            ]
        ]);
    }

    /**
     * Get target status for all devices (for modal polling)
     */
    public function getTargetStatusPerDevice(Dryer $dryer)
    {
        $client = Auth::user()->client;

        if (!$this->verifyOwnership($dryer, $client)) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $targetStatus = $this->targetMqttService->getTargetStatus($dryer);
        $allConfirmed = $this->targetMqttService->areAllTargetsConfirmed($dryer);

        $devices = [];
        $allDevicesConfirmed = true;
        if (!empty($targetStatus['devices'])) {
            foreach ($targetStatus['devices'] as $dev) {
                $status = $dev['status'] ?? 'pending';
                // Consider confirmed if confirmed, sent, or skipped
                $isConfirmed = in_array($status, ['confirmed', 'sent', 'skipped']);
                if (!$isConfirmed) {
                    $allDevicesConfirmed = false;
                }

                $devices[] = [
                    'iot_partner_id' => $dev['iot_partner_id'] ?? null,
                    'iot_device_id' => $dev['iot_device_id'] ?? null,
                    'device_name' => $dev['device_name'] ?? 'Perangkat Spr',
                    'status' => $status,
                    'is_confirmed' => $isConfirmed,
                    'is_skipped' => $dev['is_skipped'] ?? false,
                    'skip_reason' => $dev['skip_reason'] ?? null
                ];
            }
        }

        if (!empty($devices) && $allDevicesConfirmed) {
            $allConfirmed = true;
        }

        return response()->json([
            'success' => true,
            'all_confirmed' => $allConfirmed,
            'dryer_status' => $dryer->status,
            'target_status' => $targetStatus,
            'devices' => $devices
        ]);
    }

    /**
     * Check target status via AJAX
     */
    public function checkTargetStatus(Dryer $dryer)
    {
        $client = Auth::user()->client;

        if (!$this->verifyOwnership($dryer, $client)) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $targetStatus = $this->targetMqttService->getTargetStatus($dryer);
        $allConfirmed = $this->targetMqttService->areAllTargetsConfirmed($dryer);

        Log::info('Checking target status', [
            'dryer_id' => $dryer->id,
            'total_devices' => $targetStatus['total_devices'],
            'confirmed_count' => $targetStatus['confirmed_count'],
            'all_confirmed' => $allConfirmed,
            'dryer_status' => $dryer->status,
            'target_status_devices' => $targetStatus['devices']
        ]);

        // If all confirmed and dryer is still pending, start the drying process
        if ($allConfirmed && $dryer->status === Dryer::STATUS_PENDING) {
            $dryer->update(['status' => Dryer::STATUS_ONGOING]);

            // Deduct token if using
            if ($dryer->use_token && $client->tokenBalance) {
                $client->tokenBalance->deductToken(1);
            }

            Log::info('All targets confirmed, starting drying process', [
                'dryer_id' => $dryer->id
            ]);
        }

        return response()->json([
            'success' => true,
            'all_confirmed' => $allConfirmed,
            'dryer_status' => $dryer->status,
            'target_status' => $targetStatus
        ]);
    }

    /**
     * Get current moisture value for a dryer.
     */
    public function getCurrentMoisture(Dryer $dryer)
    {
        $client = Auth::user()->client;

        if (!$this->verifyOwnership($dryer, $client)) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $latestData = $dryer->dryerDetails()
            ->latest('date')
            ->latest('time')
            ->first();

        return response()->json([
            'success' => true,
            'moisture' => $latestData?->moisture_avg,
            'target_moisture' => $dryer->target_moisture
        ]);
    }

    /**
     * Get room humidity history for chart.
     */
    public function getRoomHumidityHistory(Dryer $dryer)
    {
        $client = Auth::user()->client;

        if (!$this->verifyOwnership($dryer, $client)) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        if (!$dryer->use_token) {
            return response()->json(['success' => true, 'data' => []]);
        }

        $roomHumidityHistory = $dryer->dryerDetails()
            ->whereNotNull('room_humidity_avg')
            ->orderBy('date', 'asc')
            ->orderBy('time', 'asc')
            ->limit(200)
            ->get(['date', 'time', 'room_humidity_avg']);

        return response()->json([
            'success' => true,
            'data' => $roomHumidityHistory
        ]);
    }

    /**
     * Display device detail page with all sensor data.
     * Menampilkan semua data per detik dari device tersebut pada session pengeringan ini SAJA
     */
    public function deviceDetail(Request $request, Dryer $dryer, $devicePairingId)
    {
        $client = Auth::user()->client;

        // Verify ownership
        if (!$this->verifyOwnership($dryer, $client)) {
            abort(403, 'Unauthorized action.');
        }

        // Get device pairing dynamically
        $devicePairing = $this->resolveDevicePairing($dryer, $devicePairingId);

        if (!$devicePairing) {
            return redirect()->route('iot.client.dryers.show', $dryer->id)
                ->with('error', 'Perangkat IoT (Device Pairing) tidak ditemukan pada pengeringan ini.');
        }

        $iotTypeName = $devicePairing->iotPartner->iotDevice->iotType->name ?? '';
        $deviceName = $devicePairing->iotPartner->iotDevice->device_name ?? 'Unknown Device';

        // === KRUSIAL: Hanya ambil data dari dryer session ini ===
        // Gunakan start_date dan start_time dari dryer sebagai batas bawah
        $startDate = $dryer->start_date;
        $startTime = $dryer->start_time;

        // Gunakan end_date dan end_time jika ada, jika tidak pakai sekarang
        $endDate = $dryer->end_date ?? Carbon::now();
        $endTime = $dryer->end_time ?? Carbon::now();

        // Parse start datetime dengan benar
        $startDateTime = $this->parseDateTime($startDate, $startTime);
        
        // Parse end datetime
        $endDateTime = $this->parseDateTime($endDate, $endTime);

        // Format tanggal dan waktu untuk query
        $startDateStr = $startDateTime->format('Y-m-d');
        $startTimeStr = $startDateTime->format('H:i:s');
        $endDateStr = $endDateTime->format('Y-m-d');
        $endTimeStr = $endDateTime->format('H:i:s');

        // Get per page from request, default 100
        $perPage = $request->get('per_page', 100);
        $page = $request->get('page', 1);

        // === QUERY KHUSUS UNTUK SPR ===
        if (in_array($iotTypeName, ['spr', 'Spr', 'Sensor All-in-One'])) {
            // Ambil moisture data dengan pagination - HANYA dari start_date sampai end_date
            $moistureQuery = MoistureDetail::where('device_pairing_id', $devicePairingId)
                ->where(function($query) use ($startDateStr, $startTimeStr, $endDateStr, $endTimeStr) {
                    // Data harus antara start_date sampai end_date (dengan waktu)
                    $query->where(function($q) use ($startDateStr, $startTimeStr) {
                        $q->where('date', '>', $startDateStr)
                            ->orWhere(function($subq) use ($startDateStr, $startTimeStr) {
                                $subq->where('date', $startDateStr)
                                    ->where('time', '>=', $startTimeStr);
                            });
                    });
                    // Dan sebelum end_date
                    $query->where(function($q) use ($endDateStr, $endTimeStr) {
                        $q->where('date', '<', $endDateStr)
                            ->orWhere(function($subq) use ($endDateStr, $endTimeStr) {
                                $subq->where('date', $endDateStr)
                                    ->where('time', '<=', $endTimeStr);
                            });
                    });
                })
                ->orderBy('date', 'desc')
                ->orderBy('time', 'desc');

            $moistureData = $moistureQuery->paginate($perPage, ['*'], 'page', $page);

            // Build data dari moisture sebagai base
            $sensorData = [];
            foreach ($moistureData as $item) {
                $key = $this->formatDate($item->date) . ' ' . $this->formatTime($item->time);
                $sensorData[$key] = [
                    'date' => $this->formatDate($item->date),
                    'time' => $this->formatTime($item->time),
                    'moisture' => $item->moisture_value,
                    'grain_temperature' => null,
                    'room_temperature' => null,
                    'room_humidity' => null,
                ];
            }

            // Get grain temperature untuk timestamp yang sama (dengan batasan session yang sama)
            $timestamps = array_keys($sensorData);
            if (!empty($timestamps)) {
                $grainTempData = GrainTemperatureDetail::where('device_pairing_id', $devicePairingId)
                    ->where(function($query) use ($startDateStr, $startTimeStr, $endDateStr, $endTimeStr) {
                        $query->where(function($q) use ($startDateStr, $startTimeStr) {
                            $q->where('date', '>', $startDateStr)
                                ->orWhere(function($subq) use ($startDateStr, $startTimeStr) {
                                    $subq->where('date', $startDateStr)
                                        ->where('time', '>=', $startTimeStr);
                                });
                        });
                        $query->where(function($q) use ($endDateStr, $endTimeStr) {
                            $q->where('date', '<', $endDateStr)
                                ->orWhere(function($subq) use ($endDateStr, $endTimeStr) {
                                    $subq->where('date', $endDateStr)
                                        ->where('time', '<=', $endTimeStr);
                                });
                        });
                    })
                    ->whereIn(DB::raw("CONCAT(date, ' ', time)"), $timestamps)
                    ->get();

                foreach ($grainTempData as $item) {
                    $key = $this->formatDate($item->date) . ' ' . $this->formatTime($item->time);
                    if (isset($sensorData[$key])) {
                        $sensorData[$key]['grain_temperature'] = $item->grain_temperature_value;
                    }
                }

                // Get room temperature
                $roomTempData = RoomTemperatureDetail::where('device_pairing_id', $devicePairingId)
                    ->where(function($query) use ($startDateStr, $startTimeStr, $endDateStr, $endTimeStr) {
                        $query->where(function($q) use ($startDateStr, $startTimeStr) {
                            $q->where('date', '>', $startDateStr)
                                ->orWhere(function($subq) use ($startDateStr, $startTimeStr) {
                                    $subq->where('date', $startDateStr)
                                        ->where('time', '>=', $startTimeStr);
                                });
                        });
                        $query->where(function($q) use ($endDateStr, $endTimeStr) {
                            $q->where('date', '<', $endDateStr)
                                ->orWhere(function($subq) use ($endDateStr, $endTimeStr) {
                                    $subq->where('date', $endDateStr)
                                        ->where('time', '<=', $endTimeStr);
                                });
                        });
                    })
                    ->whereIn(DB::raw("CONCAT(date, ' ', time)"), $timestamps)
                    ->get();

                foreach ($roomTempData as $item) {
                    $key = $this->formatDate($item->date) . ' ' . $this->formatTime($item->time);
                    if (isset($sensorData[$key])) {
                        $sensorData[$key]['room_temperature'] = $item->room_temperature_value;
                    }
                }

                // Get room humidity
                $roomHumidityData = RoomHumidityDetail::where('device_pairing_id', $devicePairingId)
                    ->where(function($query) use ($startDateStr, $startTimeStr, $endDateStr, $endTimeStr) {
                        $query->where(function($q) use ($startDateStr, $startTimeStr) {
                            $q->where('date', '>', $startDateStr)
                                ->orWhere(function($subq) use ($startDateStr, $startTimeStr) {
                                    $subq->where('date', $startDateStr)
                                        ->where('time', '>=', $startTimeStr);
                                });
                        });
                        $query->where(function($q) use ($endDateStr, $endTimeStr) {
                            $q->where('date', '<', $endDateStr)
                                ->orWhere(function($subq) use ($endDateStr, $endTimeStr) {
                                    $subq->where('date', $endDateStr)
                                        ->where('time', '<=', $endTimeStr);
                                });
                        });
                    })
                    ->whereIn(DB::raw("CONCAT(date, ' ', time)"), $timestamps)
                    ->get();

                foreach ($roomHumidityData as $item) {
                    $key = $this->formatDate($item->date) . ' ' . $this->formatTime($item->time);
                    if (isset($sensorData[$key])) {
                        $sensorData[$key]['room_humidity'] = $item->room_humidity_value;
                    }
                }
            }

            // Convert to array and sort by datetime desc
            $sensorDataArray = collect($sensorData)->sortByDesc(function($item) {
                return $item['date'] . ' ' . $item['time'];
            })->values()->toArray();

            // Create manual pagination
            $total = count($sensorDataArray);
            $currentPage = $page;
            $offset = ($currentPage - 1) * $perPage;
            $paginatedData = array_slice($sensorDataArray, $offset, $perPage);
            $lastPage = ceil($total / $perPage);

            $sensorDataPaginated = new \Illuminate\Pagination\LengthAwarePaginator(
                $paginatedData,
                $total,
                $perPage,
                $currentPage,
                ['path' => $request->url(), 'query' => $request->query()]
            );
        }
        // === QUERY KHUSUS UNTUK SPHA/BURNER ===
        elseif (in_array($iotTypeName, ['spha', 'Spha', 'burner', 'Burner'])) {
            // Ambil burner data dengan pagination - HANYA dari start_date sampai end_date
            $burnerQuery = InletTemperatureDetail::where('device_pairing_id', $devicePairingId)
                ->where(function($query) use ($startDateStr, $startTimeStr, $endDateStr, $endTimeStr) {
                    $query->where(function($q) use ($startDateStr, $startTimeStr) {
                        $q->where('date', '>', $startDateStr)
                            ->orWhere(function($subq) use ($startDateStr, $startTimeStr) {
                                $subq->where('date', $startDateStr)
                                    ->where('time', '>=', $startTimeStr);
                            });
                    });
                    $query->where(function($q) use ($endDateStr, $endTimeStr) {
                        $q->where('date', '<', $endDateStr)
                            ->orWhere(function($subq) use ($endDateStr, $endTimeStr) {
                                $subq->where('date', $endDateStr)
                                    ->where('time', '<=', $endTimeStr);
                            });
                    });
                })
                ->orderBy('date', 'desc')
                ->orderBy('time', 'desc');

            $burnerData = $burnerQuery->paginate($perPage, ['*'], 'page', $page);

            // Build data dari burner sebagai base
            $sensorData = [];
            foreach ($burnerData as $item) {
                $key = $this->formatDate($item->date) . ' ' . $this->formatTime($item->time);
                $sensorData[$key] = [
                    'date' => $this->formatDate($item->date),
                    'time' => $this->formatTime($item->time),
                    'inlet_temperature' => $item->inlet_temperature_value,
                    'inlet_humidity' => null,
                    'agitator_value' => null,
                    'agitator_status' => null,
                    'blower_value' => null,
                    'blower_status' => null,
                    'air_flow_value' => null,
                ];
            }

            // Get inlet_humidity, agitator, blower, air_flow untuk timestamp yang sama
            $timestamps = array_keys($sensorData);
            if (!empty($timestamps)) {
                $inletHumidityData = InletHumidityDetail::where('device_pairing_id', $devicePairingId)
                    ->where(function($query) use ($startDateStr, $startTimeStr, $endDateStr, $endTimeStr) {
                        $query->where(function($q) use ($startDateStr, $startTimeStr) {
                            $q->where('date', '>', $startDateStr)
                                ->orWhere(function($subq) use ($startDateStr, $startTimeStr) {
                                    $subq->where('date', $startDateStr)
                                        ->where('time', '>=', $startTimeStr);
                                });
                        });
                        $query->where(function($q) use ($endDateStr, $endTimeStr) {
                            $q->where('date', '<', $endDateStr)
                                ->orWhere(function($subq) use ($endDateStr, $endTimeStr) {
                                    $subq->where('date', $endDateStr)
                                        ->where('time', '<=', $endTimeStr);
                                });
                        });
                    })
                    ->whereIn(DB::raw("CONCAT(date, ' ', time)"), $timestamps)
                    ->get();

                foreach ($inletHumidityData as $item) {
                    $key = $this->formatDate($item->date) . ' ' . $this->formatTime($item->time);
                    if (isset($sensorData[$key])) {
                        $sensorData[$key]['inlet_humidity'] = $item->inlet_humidity_value;
                    }
                }

                $agitatorData = AgitatorDetail::where('device_pairing_id', $devicePairingId)
                    ->where(function($query) use ($startDateStr, $startTimeStr, $endDateStr, $endTimeStr) {
                        $query->where(function($q) use ($startDateStr, $startTimeStr) {
                            $q->where('date', '>', $startDateStr)
                                ->orWhere(function($subq) use ($startDateStr, $startTimeStr) {
                                    $subq->where('date', $startDateStr)
                                        ->where('time', '>=', $startTimeStr);
                                });
                        });
                        $query->where(function($q) use ($endDateStr, $endTimeStr) {
                            $q->where('date', '<', $endDateStr)
                                ->orWhere(function($subq) use ($endDateStr, $endTimeStr) {
                                    $subq->where('date', $endDateStr)
                                        ->where('time', '<=', $endTimeStr);
                                });
                        });
                    })
                    ->whereIn(DB::raw("CONCAT(date, ' ', time)"), $timestamps)
                    ->get();

                foreach ($agitatorData as $item) {
                    $key = $this->formatDate($item->date) . ' ' . $this->formatTime($item->time);
                    if (isset($sensorData[$key])) {
                        $sensorData[$key]['agitator_value'] = $item->agitator_value;
                        $sensorData[$key]['agitator_status'] = $item->agitator_status;
                    }
                }

                $blowerData = BlowerDetail::where('device_pairing_id', $devicePairingId)
                    ->where(function($query) use ($startDateStr, $startTimeStr, $endDateStr, $endTimeStr) {
                        $query->where(function($q) use ($startDateStr, $startTimeStr) {
                            $q->where('date', '>', $startDateStr)
                                ->orWhere(function($subq) use ($startDateStr, $startTimeStr) {
                                    $subq->where('date', $startDateStr)
                                        ->where('time', '>=', $startTimeStr);
                                });
                        });
                        $query->where(function($q) use ($endDateStr, $endTimeStr) {
                            $q->where('date', '<', $endDateStr)
                                ->orWhere(function($subq) use ($endDateStr, $endTimeStr) {
                                    $subq->where('date', $endDateStr)
                                        ->where('time', '<=', $endTimeStr);
                                });
                        });
                    })
                    ->whereIn(DB::raw("CONCAT(date, ' ', time)"), $timestamps)
                    ->get();

                foreach ($blowerData as $item) {
                    $key = $this->formatDate($item->date) . ' ' . $this->formatTime($item->time);
                    if (isset($sensorData[$key])) {
                        $sensorData[$key]['blower_value'] = $item->blower_value;
                        $sensorData[$key]['blower_status'] = $item->blower_status;
                    }
                }

                $airFlowData = AirFlowDetail::where('device_pairing_id', $devicePairingId)
                    ->where(function($query) use ($startDateStr, $startTimeStr, $endDateStr, $endTimeStr) {
                        $query->where(function($q) use ($startDateStr, $startTimeStr) {
                            $q->where('date', '>', $startDateStr)
                                ->orWhere(function($subq) use ($startDateStr, $startTimeStr) {
                                    $subq->where('date', $startDateStr)
                                        ->where('time', '>=', $startTimeStr);
                                });
                        });
                        $query->where(function($q) use ($endDateStr, $endTimeStr) {
                            $q->where('date', '<', $endDateStr)
                                ->orWhere(function($subq) use ($endDateStr, $endTimeStr) {
                                    $subq->where('date', $endDateStr)
                                        ->where('time', '<=', $endTimeStr);
                                });
                        });
                    })
                    ->whereIn(DB::raw("CONCAT(date, ' ', time)"), $timestamps)
                    ->get();

                foreach ($airFlowData as $item) {
                    $key = $this->formatDate($item->date) . ' ' . $this->formatTime($item->time);
                    if (isset($sensorData[$key])) {
                        $sensorData[$key]['air_flow_value'] = $item->air_flow_value;
                    }
                }
            }

            // Convert to array and sort by datetime desc
            $sensorDataArray = collect($sensorData)->sortByDesc(function($item) {
                return $item['date'] . ' ' . $item['time'];
            })->values()->toArray();

            // Create manual pagination
            $total = count($sensorDataArray);
            $currentPage = $page;
            $offset = ($currentPage - 1) * $perPage;
            $paginatedData = array_slice($sensorDataArray, $offset, $perPage);
            $lastPage = ceil($total / $perPage);

            $sensorDataPaginated = new \Illuminate\Pagination\LengthAwarePaginator(
                $paginatedData,
                $total,
                $perPage,
                $currentPage,
                ['path' => $request->url(), 'query' => $request->query()]
            );
        } else {
            $sensorDataPaginated = new \Illuminate\Pagination\LengthAwarePaginator([], 0, 100, 1);
        }

        // Get statistics for this device dari data yang sudah ada (HANYA dari session ini)
        $statistics = $this->getDeviceStatisticsFromArray($sensorDataArray ?? [], $iotTypeName);

        // Calculate sensor downtime / gap history (jeda >= 3 detik)
        $sensorGaps = $this->calculateDeviceSensorGaps(
            $devicePairingId,
            $iotTypeName,
            $dryer,
            $startDateStr,
            $startTimeStr,
            $endDateStr,
            $endTimeStr
        );

        return view('iot.client.dryers.device-detail', compact(
            'dryer',
            'devicePairing',
            'deviceName',
            'iotTypeName',
            'sensorDataPaginated',
            'statistics',
            'startDateTime',
            'endDateTime',
            'sensorGaps'
        ));
    }

    /**
     * Get WebSocket initial data for device detail
     */
    public function getDeviceWebsocketData(Dryer $dryer, $devicePairingId)
    {
        $client = Auth::user()->client;

        if (!$this->verifyOwnership($dryer, $client)) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        // Resolve device pairing
        $devicePairing = $this->resolveDevicePairing($dryer, $devicePairingId);

        if (!$devicePairing) {
            return response()->json(['error' => 'Device pairing tidak ditemukan.'], 404);
        }

        $iotTypeName = $devicePairing->iotPartner->iotDevice->iotType->name ?? '';
        $deviceName = $devicePairing->iotPartner->iotDevice->device_name ?? 'Unknown Device';

        // === KRUSIAL: Batasi hanya untuk session dryer ini ===
        $startDateTime = $this->parseDateTime($dryer->start_date, $dryer->start_time);
        $endDateTime = $dryer->end_date && $dryer->end_time 
            ? $this->parseDateTime($dryer->end_date, $dryer->end_time)
            : Carbon::now();

        $startDateStr = $startDateTime->format('Y-m-d');
        $startTimeStr = $startDateTime->format('H:i:s');
        $endDateStr = $endDateTime->format('Y-m-d');
        $endTimeStr = $endDateTime->format('H:i:s');

        // Get sensor data with pagination - HANYA dari session ini
        $perPage = 100;
        $page = request()->get('page', 1);
        $sensorData = $this->getDeviceSensorDataPaginated($devicePairingId, $iotTypeName, $dryer, $perPage, $page, $startDateStr, $startTimeStr, $endDateStr, $endTimeStr);

        // Get statistics - HANYA dari session ini
        $statistics = $this->getDeviceStatisticsFromCollection($devicePairingId, $iotTypeName, $dryer, $startDateStr, $startTimeStr, $endDateStr, $endTimeStr);

        // Get chart data - HANYA dari session ini (last 200 records)
        $chartData = $this->getDeviceChartData($devicePairingId, $iotTypeName, $dryer, $startDateStr, $startTimeStr, $endDateStr, $endTimeStr);

        // Calculate sensor downtime / gap history (jeda >= 3 detik)
        $sensorGaps = $this->calculateDeviceSensorGaps(
            $devicePairingId,
            $iotTypeName,
            $dryer,
            $startDateStr,
            $startTimeStr,
            $endDateStr,
            $endTimeStr
        );

        return response()->json([
            'success' => true,
            'device' => [
                'id' => $devicePairing->id,
                'name' => $deviceName,
                'iot_type_name' => $iotTypeName,
                'dryer_id' => $dryer->id,
                'start_date' => $startDateTime->format('Y-m-d'),
                'start_time' => $startDateTime->format('H:i:s'),
                'end_date' => $endDateTime->format('Y-m-d'),
                'end_time' => $endDateTime->format('H:i:s')
            ],
            'statistics' => $statistics,
            'chart_data' => $chartData,
            'sensor_gaps' => $sensorGaps,
            'history' => [
                'data' => $sensorData['data'],
                'current_page' => $sensorData['current_page'],
                'last_page' => $sensorData['last_page'],
                'total' => $sensorData['total'],
                'per_page' => $sensorData['per_page']
            ]
        ]);
    }

    // ==================== PRIVATE METHODS ====================

    /**
     * Calculate downtime / sensor off periods (gaps >= 6 seconds in sensor transmission)
     */
    private function calculateDeviceSensorGaps($devicePairingId, string $iotTypeName, Dryer $dryer, string $startDateStr, string $startTimeStr, string $endDateStr, string $endTimeStr): array
    {
        $gaps = [];
        $gapThresholdSeconds = 6;

        $nameLower = strtolower($iotTypeName);
        if (in_array($nameLower, ['spr', 'sensor all-in-one'])) {
            $records = MoistureDetail::select(['date', 'time'])
                ->where('device_pairing_id', $devicePairingId)
                ->where(function($q) use ($startDateStr, $startTimeStr, $endDateStr, $endTimeStr) {
                    $q->where(function($subq) use ($startDateStr, $startTimeStr) {
                        $subq->where('date', '>', $startDateStr)
                            ->orWhere(function($inner) use ($startDateStr, $startTimeStr) {
                                $inner->where('date', $startDateStr)->where('time', '>=', $startTimeStr);
                            });
                    });
                    $q->where(function($subq) use ($endDateStr, $endTimeStr) {
                        $subq->where('date', '<', $endDateStr)
                            ->orWhere(function($inner) use ($endDateStr, $endTimeStr) {
                                $inner->where('date', $endDateStr)->where('time', '<=', $endTimeStr);
                            });
                    });
                })
                ->orderBy('date', 'asc')
                ->orderBy('time', 'asc')
                ->get();
        } else {
            $records = $this->getSphaTimestampsCombined($devicePairingId, $startDateStr, $startTimeStr, $endDateStr, $endTimeStr);
        }

        $sessionStart = $this->parseDateTime($startDateStr, $startTimeStr);
        $previousTime = null;

        if ($records->isNotEmpty()) {
            $firstRecordTime = $this->parseDateTime($records->first()->date, $records->first()->time);
            $initialDiff = $sessionStart->diffInSeconds($firstRecordTime, false);
            if ($initialDiff >= $gapThresholdSeconds) {
                $gaps[] = [
                    'start_datetime' => $sessionStart->format('Y-m-d H:i:s'),
                    'end_datetime' => $firstRecordTime->format('Y-m-d H:i:s'),
                    'start_time' => $sessionStart->format('H:i:s'),
                    'end_time' => $firstRecordTime->format('H:i:s'),
                    'start_date' => $sessionStart->format('Y-m-d'),
                    'end_date' => $firstRecordTime->format('Y-m-d'),
                    'duration_seconds' => $initialDiff,
                    'duration_formatted' => $this->formatDurationSeconds((int) $initialDiff),
                    'status' => 'Normal Kembali',
                    'is_active' => false,
                ];
            }

            foreach ($records as $item) {
                $currentTime = $this->parseDateTime($item->date, $item->time);

                if ($previousTime !== null) {
                    $diffSeconds = $previousTime->diffInSeconds($currentTime);
                    if ($diffSeconds >= $gapThresholdSeconds) {
                        $gaps[] = [
                            'start_datetime' => $previousTime->format('Y-m-d H:i:s'),
                            'end_datetime' => $currentTime->format('Y-m-d H:i:s'),
                            'start_time' => $previousTime->format('H:i:s'),
                            'end_time' => $currentTime->format('H:i:s'),
                            'start_date' => $previousTime->format('Y-m-d'),
                            'end_date' => $currentTime->format('Y-m-d'),
                            'duration_seconds' => $diffSeconds,
                            'duration_formatted' => $this->formatDurationSeconds((int) $diffSeconds),
                            'status' => 'Normal Kembali',
                            'is_active' => false,
                        ];
                    }
                }

                $previousTime = $currentTime;
            }
        } else {
            $previousTime = $sessionStart;
        }

        if (in_array($dryer->status, [Dryer::STATUS_ONGOING, Dryer::STATUS_PENDING])) {
            $now = Carbon::now();
            $diffFromLast = $previousTime->diffInSeconds($now);

            if ($diffFromLast >= $gapThresholdSeconds) {
                array_unshift($gaps, [
                    'start_datetime' => $previousTime->format('Y-m-d H:i:s'),
                    'end_datetime' => null,
                    'start_time' => $previousTime->format('H:i:s'),
                    'end_time' => 'Masih Terputus',
                    'start_date' => $previousTime->format('Y-m-d'),
                    'end_date' => '-',
                    'duration_seconds' => $diffFromLast,
                    'duration_formatted' => $this->formatDurationSeconds((int) $diffFromLast),
                    'status' => 'Terputus / Mati',
                    'is_active' => true,
                ]);
            }
        } else {
            $sessionEnd = $this->parseDateTime($endDateStr, $endTimeStr);
            $diffFromLast = $previousTime->diffInSeconds($sessionEnd, false);

            if ($diffFromLast >= $gapThresholdSeconds) {
                $gaps[] = [
                    'start_datetime' => $previousTime->format('Y-m-d H:i:s'),
                    'end_datetime' => $sessionEnd->format('Y-m-d H:i:s'),
                    'start_time' => $previousTime->format('H:i:s'),
                    'end_time' => $sessionEnd->format('H:i:s'),
                    'start_date' => $previousTime->format('Y-m-d'),
                    'end_date' => $sessionEnd->format('Y-m-d'),
                    'duration_seconds' => $diffFromLast,
                    'duration_formatted' => $this->formatDurationSeconds((int) $diffFromLast),
                    'status' => 'Normal Kembali',
                    'is_active' => false,
                ];
            }
        }

        $activeGap = null;
        $closedGaps = [];
        foreach ($gaps as $g) {
            if ($g['is_active']) {
                $activeGap = $g;
            } else {
                $closedGaps[] = $g;
            }
        }

        usort($closedGaps, function($a, $b) {
            return strcmp($b['start_datetime'], $a['start_datetime']);
        });

        if ($activeGap) {
            array_unshift($closedGaps, $activeGap);
        }

        return $closedGaps;
    }

    /**
     * Format duration seconds to human readable string (e.g. 5 Detik, 2 Menit 10 Detik)
     */
    private function formatDurationSeconds(int $seconds): string
    {
        if ($seconds < 60) {
            return $seconds . ' Detik';
        }

        $hours = floor($seconds / 3600);
        $minutes = floor(($seconds % 3600) / 60);
        $secs = $seconds % 60;

        $parts = [];
        if ($hours > 0) $parts[] = $hours . ' Jam';
        if ($minutes > 0) $parts[] = $minutes . ' Menit';
        if ($secs > 0) $parts[] = $secs . ' Detik';

        return implode(' ', $parts);
    }

    /**
     * Get combined unique timestamps for SPHA / Burner devices across all SPHA detail tables
     */
    private function getSphaTimestampsCombined($devicePairingId, string $startDateStr, string $startTimeStr, string $endDateStr, string $endTimeStr, string $direction = 'asc')
    {
        $queryConstraint = function($q) use ($startDateStr, $startTimeStr, $endDateStr, $endTimeStr) {
            $q->where(function($subq) use ($startDateStr, $startTimeStr) {
                $subq->where('date', '>', $startDateStr)
                    ->orWhere(function($inner) use ($startDateStr, $startTimeStr) {
                        $inner->where('date', $startDateStr)->where('time', '>=', $startTimeStr);
                    });
            });
            $q->where(function($subq) use ($endDateStr, $endTimeStr) {
                $subq->where('date', '<', $endDateStr)
                    ->orWhere(function($inner) use ($endDateStr, $endTimeStr) {
                        $inner->where('date', $endDateStr)->where('time', '<=', $endTimeStr);
                    });
            });
        };

        $inlet = InletTemperatureDetail::select(['date', 'time'])->where('device_pairing_id', $devicePairingId)->where($queryConstraint);
        $agitator = AgitatorDetail::select(['date', 'time'])->where('device_pairing_id', $devicePairingId)->where($queryConstraint);
        $blower = BlowerDetail::select(['date', 'time'])->where('device_pairing_id', $devicePairingId)->where($queryConstraint);
        $airFlow = AirFlowDetail::select(['date', 'time'])->where('device_pairing_id', $devicePairingId)->where($queryConstraint);
        $humidity = InletHumidityDetail::select(['date', 'time'])->where('device_pairing_id', $devicePairingId)->where($queryConstraint);

        return $inlet->union($agitator)
            ->union($blower)
            ->union($airFlow)
            ->union($humidity)
            ->orderBy('date', $direction)
            ->orderBy('time', $direction)
            ->get();
    }

    /**
     * Resolve DevicePairing model for a given dryer and device pairing identifier.
     */
    private function resolveDevicePairing(Dryer $dryer, $devicePairingId): ?DevicePairing
    {
        // 1. Direct match by DevicePairing ID on this bed dryer
        $pairing = DevicePairing::with(['iotPartner.iotDevice.iotType'])
            ->where('bed_dryer_id', $dryer->bed_dryer_id)
            ->where('id', $devicePairingId)
            ->first();

        if ($pairing) {
            return $pairing;
        }

        // 2. Match by iot_partner_id or iot_device_id on this bed dryer
        $pairing = DevicePairing::with(['iotPartner.iotDevice.iotType'])
            ->where('bed_dryer_id', $dryer->bed_dryer_id)
            ->where(function($query) use ($devicePairingId) {
                $query->where('iot_partner_id', $devicePairingId)
                    ->orWhereHas('iotPartner', function($q) use ($devicePairingId) {
                        $q->where('iot_device_id', $devicePairingId);
                    });
            })
            ->first();

        if ($pairing) {
            return $pairing;
        }

        // 3. Match by DevicePairing ID directly across all bed dryers owned by this client
        $client = Auth::user()?->client;
        if ($client) {
            $pairing = DevicePairing::with(['iotPartner.iotDevice.iotType'])
                ->where('id', $devicePairingId)
                ->whereHas('bedDryer.warehouse.address', function($q) use ($client) {
                    $q->where('client_id', $client->id);
                })
                ->first();

            if ($pairing) {
                return $pairing;
            }
        }

        // 4. Fallback: take latest active DevicePairing on this dryer's bed dryer
        return DevicePairing::with(['iotPartner.iotDevice.iotType'])
            ->where('bed_dryer_id', $dryer->bed_dryer_id)
            ->where('pairing_status', DevicePairing::STATUS_PAIRED)
            ->latest()
            ->first();
    }

    /**
     * Verify dryer ownership.
     */
    private function verifyOwnership(Dryer $dryer, $client): bool
    {
        return $dryer->bedDryer &&
            $dryer->bedDryer->warehouse &&
            $dryer->bedDryer->warehouse->address &&
            $dryer->bedDryer->warehouse->address->client_id === $client->id;
    }

    /**
     * Parse date and time into Carbon instance
     */
    private function parseDateTime($date, $time): Carbon
    {
        if ($date instanceof Carbon) {
            $dateStr = $date->format('Y-m-d');
        } else {
            $dateStr = $date;
        }

        if ($time instanceof Carbon) {
            $timeStr = $time->format('H:i:s');
        } else {
            $timeStr = $time;
        }

        return Carbon::parse($dateStr . ' ' . $timeStr);
    }

    /**
     * Get latest data for a specific device (for real-time updates)
     */
    public function getLatestDeviceData(Dryer $dryer, $devicePairingId)
    {
        $client = Auth::user()->client;

        if (!$this->verifyOwnership($dryer, $client)) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $devicePairing = $this->resolveDevicePairing($dryer, $devicePairingId);
        if (!$devicePairing) {
            return response()->json(['error' => 'Device not found'], 404);
        }

        $iotTypeName = $devicePairing->iotPartner->iotDevice->iotType->name ?? '';

        // Get start and end datetime untuk session ini
        $startDateTime = $this->parseDateTime($dryer->start_date, $dryer->start_time);
        $startDateStr = $startDateTime->format('Y-m-d');
        $startTimeStr = $startDateTime->format('H:i:s');

        $endDateTime = $dryer->end_date && $dryer->end_time
            ? $this->parseDateTime($dryer->end_date, $dryer->end_time)
            : Carbon::now();
        $endDateStr = $endDateTime->format('Y-m-d');
        $endTimeStr = $endDateTime->format('H:i:s');

        // Get latest data dari masing-masing tabel dengan batasan session
        $latestData = null;

        if (in_array($iotTypeName, ['spr', 'Spr', 'Sensor All-in-One'])) {
            $moisture = MoistureDetail::where('device_pairing_id', $devicePairingId)
                ->where(function($q) use ($startDateStr, $startTimeStr, $endDateStr, $endTimeStr) {
                    $q->where(function($subq) use ($startDateStr, $startTimeStr) {
                        $subq->where('date', '>', $startDateStr)
                            ->orWhere(function($inner) use ($startDateStr, $startTimeStr) {
                                $inner->where('date', $startDateStr)
                                    ->where('time', '>=', $startTimeStr);
                            });
                    });
                    $q->where(function($subq) use ($endDateStr, $endTimeStr) {
                        $subq->where('date', '<', $endDateStr)
                            ->orWhere(function($inner) use ($endDateStr, $endTimeStr) {
                                $inner->where('date', $endDateStr)
                                    ->where('time', '<=', $endTimeStr);
                            });
                    });
                })
                ->latest('date')->latest('time')->first();

            $grainTemp = GrainTemperatureDetail::where('device_pairing_id', $devicePairingId)
                ->where(function($q) use ($startDateStr, $startTimeStr, $endDateStr, $endTimeStr) {
                    $q->where(function($subq) use ($startDateStr, $startTimeStr) {
                        $subq->where('date', '>', $startDateStr)
                            ->orWhere(function($inner) use ($startDateStr, $startTimeStr) {
                                $inner->where('date', $startDateStr)
                                    ->where('time', '>=', $startTimeStr);
                            });
                    });
                    $q->where(function($subq) use ($endDateStr, $endTimeStr) {
                        $subq->where('date', '<', $endDateStr)
                            ->orWhere(function($inner) use ($endDateStr, $endTimeStr) {
                                $inner->where('date', $endDateStr)
                                    ->where('time', '<=', $endTimeStr);
                            });
                    });
                })
                ->latest('date')->latest('time')->first();

            $roomTemp = RoomTemperatureDetail::where('device_pairing_id', $devicePairingId)
                ->where(function($q) use ($startDateStr, $startTimeStr, $endDateStr, $endTimeStr) {
                    $q->where(function($subq) use ($startDateStr, $startTimeStr) {
                        $subq->where('date', '>', $startDateStr)
                            ->orWhere(function($inner) use ($startDateStr, $startTimeStr) {
                                $inner->where('date', $startDateStr)
                                    ->where('time', '>=', $startTimeStr);
                            });
                    });
                    $q->where(function($subq) use ($endDateStr, $endTimeStr) {
                        $subq->where('date', '<', $endDateStr)
                            ->orWhere(function($inner) use ($endDateStr, $endTimeStr) {
                                $inner->where('date', $endDateStr)
                                    ->where('time', '<=', $endTimeStr);
                            });
                    });
                })
                ->latest('date')->latest('time')->first();

            $roomHumidity = RoomHumidityDetail::where('device_pairing_id', $devicePairingId)
                ->where(function($q) use ($startDateStr, $startTimeStr, $endDateStr, $endTimeStr) {
                    $q->where(function($subq) use ($startDateStr, $startTimeStr) {
                        $subq->where('date', '>', $startDateStr)
                            ->orWhere(function($inner) use ($startDateStr, $startTimeStr) {
                                $inner->where('date', $startDateStr)
                                    ->where('time', '>=', $startTimeStr);
                            });
                    });
                    $q->where(function($subq) use ($endDateStr, $endTimeStr) {
                        $subq->where('date', '<', $endDateStr)
                            ->orWhere(function($inner) use ($endDateStr, $endTimeStr) {
                                $inner->where('date', $endDateStr)
                                    ->where('time', '<=', $endTimeStr);
                            });
                    });
                })
                ->latest('date')->latest('time')->first();

            $latestData = [
                'date' => $this->formatDate($moisture ? $moisture->date : $grainTemp?->date ?? $roomTemp?->date ?? $roomHumidity?->date),
                'time' => $this->formatTime($moisture ? $moisture->time : $grainTemp?->time ?? $roomTemp?->time ?? $roomHumidity?->time),
                'moisture' => $moisture ? $moisture->moisture_value : null,
                'grain_temperature' => $grainTemp ? $grainTemp->grain_temperature_value : null,
                'room_temperature' => $roomTemp ? $roomTemp->room_temperature_value : null,
                'room_humidity' => $roomHumidity ? $roomHumidity->room_humidity_value : null,
            ];

            // Get updated statistics dengan batasan session
            $allMoisture = MoistureDetail::where('device_pairing_id', $devicePairingId)
                ->where(function($q) use ($startDateStr, $startTimeStr, $endDateStr, $endTimeStr) {
                    $q->where(function($subq) use ($startDateStr, $startTimeStr) {
                        $subq->where('date', '>', $startDateStr)
                            ->orWhere(function($inner) use ($startDateStr, $startTimeStr) {
                                $inner->where('date', $startDateStr)
                                    ->where('time', '>=', $startTimeStr);
                            });
                    });
                    $q->where(function($subq) use ($endDateStr, $endTimeStr) {
                        $subq->where('date', '<', $endDateStr)
                            ->orWhere(function($inner) use ($endDateStr, $endTimeStr) {
                                $inner->where('date', $endDateStr)
                                    ->where('time', '<=', $endTimeStr);
                            });
                    });
                })
                ->get();

            $allGrainTemp = GrainTemperatureDetail::where('device_pairing_id', $devicePairingId)
                ->where(function($q) use ($startDateStr, $startTimeStr, $endDateStr, $endTimeStr) {
                    $q->where(function($subq) use ($startDateStr, $startTimeStr) {
                        $subq->where('date', '>', $startDateStr)
                            ->orWhere(function($inner) use ($startDateStr, $startTimeStr) {
                                $inner->where('date', $startDateStr)
                                    ->where('time', '>=', $startTimeStr);
                            });
                    });
                    $q->where(function($subq) use ($endDateStr, $endTimeStr) {
                        $subq->where('date', '<', $endDateStr)
                            ->orWhere(function($inner) use ($endDateStr, $endTimeStr) {
                                $inner->where('date', $endDateStr)
                                    ->where('time', '<=', $endTimeStr);
                            });
                    });
                })
                ->get();

            $allRoomTemp = RoomTemperatureDetail::where('device_pairing_id', $devicePairingId)
                ->where(function($q) use ($startDateStr, $startTimeStr, $endDateStr, $endTimeStr) {
                    $q->where(function($subq) use ($startDateStr, $startTimeStr) {
                        $subq->where('date', '>', $startDateStr)
                            ->orWhere(function($inner) use ($startDateStr, $startTimeStr) {
                                $inner->where('date', $startDateStr)
                                    ->where('time', '>=', $startTimeStr);
                            });
                    });
                    $q->where(function($subq) use ($endDateStr, $endTimeStr) {
                        $subq->where('date', '<', $endDateStr)
                            ->orWhere(function($inner) use ($endDateStr, $endTimeStr) {
                                $inner->where('date', $endDateStr)
                                    ->where('time', '<=', $endTimeStr);
                            });
                    });
                })
                ->get();

            $allRoomHumidity = RoomHumidityDetail::where('device_pairing_id', $devicePairingId)
                ->where(function($q) use ($startDateStr, $startTimeStr, $endDateStr, $endTimeStr) {
                    $q->where(function($subq) use ($startDateStr, $startTimeStr) {
                        $subq->where('date', '>', $startDateStr)
                            ->orWhere(function($inner) use ($startDateStr, $startTimeStr) {
                                $inner->where('date', $startDateStr)
                                    ->where('time', '>=', $startTimeStr);
                            });
                    });
                    $q->where(function($subq) use ($endDateStr, $endTimeStr) {
                        $subq->where('date', '<', $endDateStr)
                            ->orWhere(function($inner) use ($endDateStr, $endTimeStr) {
                                $inner->where('date', $endDateStr)
                                    ->where('time', '<=', $endTimeStr);
                            });
                    });
                })
                ->get();

            $moistureValues = $allMoisture->pluck('moisture_value')->filter()->toArray();
            $grainValues = $allGrainTemp->pluck('grain_temperature_value')->filter()->toArray();
            $roomValues = $allRoomTemp->pluck('room_temperature_value')->filter()->toArray();
            $roomHumidityValues = $allRoomHumidity->pluck('room_humidity_value')->filter()->toArray();

            $statistics = [
                'total_records' => max(count($moistureValues), count($grainValues), count($roomValues), count($roomHumidityValues)),
                'moisture_min' => !empty($moistureValues) ? round(min($moistureValues), 2) : null,
                'moisture_max' => !empty($moistureValues) ? round(max($moistureValues), 2) : null,
                'moisture_avg' => !empty($moistureValues) ? round(array_sum($moistureValues) / count($moistureValues), 2) : null,
                'grain_temp_min' => !empty($grainValues) ? round(min($grainValues), 2) : null,
                'grain_temp_max' => !empty($grainValues) ? round(max($grainValues), 2) : null,
                'grain_temp_avg' => !empty($grainValues) ? round(array_sum($grainValues) / count($grainValues), 2) : null,
                'room_temp_min' => !empty($roomValues) ? round(min($roomValues), 2) : null,
                'room_temp_max' => !empty($roomValues) ? round(max($roomValues), 2) : null,
                'room_temp_avg' => !empty($roomValues) ? round(array_sum($roomValues) / count($roomValues), 2) : null,
                'room_humidity_min' => !empty($roomHumidityValues) ? round(min($roomHumidityValues), 2) : null,
                'room_humidity_max' => !empty($roomHumidityValues) ? round(max($roomHumidityValues), 2) : null,
                'room_humidity_avg' => !empty($roomHumidityValues) ? round(array_sum($roomHumidityValues) / count($roomHumidityValues), 2) : null,
            ];

        } elseif (in_array($iotTypeName, ['spha', 'Spha', 'burner', 'Burner'])) {
            $burnerTemp = InletTemperatureDetail::where('device_pairing_id', $devicePairingId)
                ->where(function($q) use ($startDateStr, $startTimeStr, $endDateStr, $endTimeStr) {
                    $q->where(function($subq) use ($startDateStr, $startTimeStr) {
                        $subq->where('date', '>', $startDateStr)
                            ->orWhere(function($inner) use ($startDateStr, $startTimeStr) {
                                $inner->where('date', $startDateStr)
                                    ->where('time', '>=', $startTimeStr);
                            });
                    });
                    $q->where(function($subq) use ($endDateStr, $endTimeStr) {
                        $subq->where('date', '<', $endDateStr)
                            ->orWhere(function($inner) use ($endDateStr, $endTimeStr) {
                                $inner->where('date', $endDateStr)
                                    ->where('time', '<=', $endTimeStr);
                            });
                    });
                })
                ->latest('date')->latest('time')->first();

            $agitatorStatus = AgitatorStatusDetail::where('device_pairing_id', $devicePairingId)
                ->where(function($q) use ($startDateStr, $startTimeStr, $endDateStr, $endTimeStr) {
                    $q->where(function($subq) use ($startDateStr, $startTimeStr) {
                        $subq->where('date', '>', $startDateStr)
                            ->orWhere(function($inner) use ($startDateStr, $startTimeStr) {
                                $inner->where('date', $startDateStr)
                                    ->where('time', '>=', $startTimeStr);
                            });
                    });
                    $q->where(function($subq) use ($endDateStr, $endTimeStr) {
                        $subq->where('date', '<', $endDateStr)
                            ->orWhere(function($inner) use ($endDateStr, $endTimeStr) {
                                $inner->where('date', $endDateStr)
                                    ->where('time', '<=', $endTimeStr);
                            });
                    });
                })
                ->latest('date')->latest('time')->first();

            $latestData = [
                'date' => $this->formatDate($burnerTemp ? $burnerTemp->date : $agitatorStatus?->date),
                'time' => $this->formatTime($burnerTemp ? $burnerTemp->time : $agitatorStatus?->time),
                'inlet_temperature' => $burnerTemp ? $burnerTemp->inlet_temperature_value : null,
                'agitator_status' => $agitatorStatus ? $agitatorStatus->agitator_status : null,
            ];

            // Get updated statistics dengan batasan session
            $allBurner = InletTemperatureDetail::where('device_pairing_id', $devicePairingId)
                ->where(function($q) use ($startDateStr, $startTimeStr, $endDateStr, $endTimeStr) {
                    $q->where(function($subq) use ($startDateStr, $startTimeStr) {
                        $subq->where('date', '>', $startDateStr)
                            ->orWhere(function($inner) use ($startDateStr, $startTimeStr) {
                                $inner->where('date', $startDateStr)
                                    ->where('time', '>=', $startTimeStr);
                            });
                    });
                    $q->where(function($subq) use ($endDateStr, $endTimeStr) {
                        $subq->where('date', '<', $endDateStr)
                            ->orWhere(function($inner) use ($endDateStr, $endTimeStr) {
                                $inner->where('date', $endDateStr)
                                    ->where('time', '<=', $endTimeStr);
                            });
                    });
                })
                ->get();

            $allAgitator = AgitatorStatusDetail::where('device_pairing_id', $devicePairingId)
                ->where(function($q) use ($startDateStr, $startTimeStr, $endDateStr, $endTimeStr) {
                    $q->where(function($subq) use ($startDateStr, $startTimeStr) {
                        $subq->where('date', '>', $startDateStr)
                            ->orWhere(function($inner) use ($startDateStr, $startTimeStr) {
                                $inner->where('date', $startDateStr)
                                    ->where('time', '>=', $startTimeStr);
                            });
                    });
                    $q->where(function($subq) use ($endDateStr, $endTimeStr) {
                        $subq->where('date', '<', $endDateStr)
                            ->orWhere(function($inner) use ($endDateStr, $endTimeStr) {
                                $inner->where('date', $endDateStr)
                                    ->where('time', '<=', $endTimeStr);
                            });
                    });
                })
                ->get();

            $burnerValues = $allBurner->pluck('inlet_temperature_value')->filter()->toArray();
            $agitatorValues = $allAgitator->pluck('agitator_status')->filter()->toArray();
            $agitatorOnCount = count(array_filter($agitatorValues));

            $statistics = [
                'total_records' => max(count($burnerValues), count($agitatorValues)),
                'inlet_temp_min' => !empty($burnerValues) ? round(min($burnerValues), 2) : null,
                'inlet_temp_max' => !empty($burnerValues) ? round(max($burnerValues), 2) : null,
                'inlet_temp_avg' => !empty($burnerValues) ? round(array_sum($burnerValues) / count($burnerValues), 2) : null,
                'agitator_on_count' => $agitatorOnCount,
                'agitator_on_percentage' => !empty($agitatorValues) ? round(($agitatorOnCount / count($agitatorValues)) * 100, 2) : 0
            ];
        }

        return response()->json([
            'success' => true,
            'latest_data' => $latestData,
            'statistics' => $statistics
        ]);
    }

    /**
     * Apply date constraints for dryer session
     * Memastikan data hanya dari sesi pengeringan ini
     */
    private function applyDryerDateConstraints($query, Dryer $dryer)
    {
        // Get start datetime
        $startDateTime = $this->parseDateTime($dryer->start_date, $dryer->start_time);
        $startDateStr = $startDateTime->format('Y-m-d');
        $startTimeStr = $startDateTime->format('H:i:s');

        // Filter data >= start datetime
        $query->where(function($q) use ($startDateStr, $startTimeStr) {
            $q->where('date', '>', $startDateStr)
                ->orWhere(function($subq) use ($startDateStr, $startTimeStr) {
                    $subq->where('date', $startDateStr)
                        ->where('time', '>=', $startTimeStr);
                });
        });

        // If completed or on_finalization, filter <= end datetime
        if (in_array($dryer->status, [Dryer::STATUS_COMPLETE, Dryer::STATUS_ON_FINALIZATION]) && $dryer->end_date && $dryer->end_time) {
            $endDateTime = $this->parseDateTime($dryer->end_date, $dryer->end_time);
            $endDateStr = $endDateTime->format('Y-m-d');
            $endTimeStr = $endDateTime->format('H:i:s');

            $query->where(function($q) use ($endDateStr, $endTimeStr) {
                $q->where('date', '<', $endDateStr)
                    ->orWhere(function($subq) use ($endDateStr, $endTimeStr) {
                        $subq->where('date', $endDateStr)
                            ->where('time', '<=', $endTimeStr);
                    });
            });
        } else {
            // If still ongoing, filter <= now
            $now = Carbon::now();
            $nowDateStr = $now->format('Y-m-d');
            $nowTimeStr = $now->format('H:i:s');

            $query->where(function($q) use ($nowDateStr, $nowTimeStr) {
                $q->where('date', '<', $nowDateStr)
                    ->orWhere(function($subq) use ($nowDateStr, $nowTimeStr) {
                        $subq->where('date', $nowDateStr)
                            ->where('time', '<=', $nowTimeStr);
                    });
            });
        }

        return $query;
    }

    /**
     * Get statistics for dryer.
     */
    private function getStatistics(Dryer $dryer): array
    {
        $details = $dryer->dryerDetails;

        if ($details->isEmpty()) {
            return [
                'total_records' => 0,
                'moisture_min' => null,
                'moisture_max' => null,
                'moisture_avg' => null,
                'inlet_temp_min' => null,
                'inlet_temp_max' => null,
                'inlet_temp_avg' => null,
                'grain_temp_min' => null,
                'grain_temp_max' => null,
                'grain_temp_avg' => null,
                'room_temp_min' => null,
                'room_temp_max' => null,
                'room_temp_avg' => null,
                'room_humidity_min' => null,
                'room_humidity_max' => null,
                'room_humidity_avg' => null,
                'agitator_on_count' => 0,
                'agitator_on_percentage' => 0,
                'duration_minutes' => null
            ];
        }

        // Calculate duration if completed
        $durationMinutes = null;
        if ($dryer->end_date && $dryer->end_time) {
            $startDate = $dryer->start_date;
            $startTime = $dryer->start_time;
            $endDate = $dryer->end_date;
            $endTime = $dryer->end_time;

            // Parse dates with proper handling
            $start = null;
            if ($startDate instanceof Carbon) {
                $start = Carbon::parse($startDate->format('Y-m-d') . ' ' .
                    ($startTime instanceof Carbon ? $startTime->format('H:i:s') : $startTime));
            } else {
                $start = Carbon::parse($startDate . ' ' . $startTime);
            }

            $end = null;
            if ($endDate instanceof Carbon) {
                $end = Carbon::parse($endDate->format('Y-m-d') . ' ' .
                    ($endTime instanceof Carbon ? $endTime->format('H:i:s') : $endTime));
            } else {
                $end = Carbon::parse($endDate . ' ' . $endTime);
            }

            if ($start && $end) {
                $durationMinutes = $start->diffInMinutes($end);
            }
        }

        // Calculate agitator statistics
        $totalRecords = $details->count();
        $agitatorOnCount = $details->where('agitator_status_avg', true)->count();
        $agitatorPercentage = $totalRecords > 0 ? ($agitatorOnCount / $totalRecords) * 100 : 0;

        return [
            'total_records' => $totalRecords,
            'moisture_min' => round($details->min('moisture_avg'), 2),
            'moisture_max' => round($details->max('moisture_avg'), 2),
            'moisture_avg' => round($details->avg('moisture_avg'), 2),
            'inlet_temp_min' => round($details->min('inlet_temperature_avg'), 2),
            'inlet_temp_max' => round($details->max('inlet_temperature_avg'), 2),
            'inlet_temp_avg' => round($details->avg('inlet_temperature_avg'), 2),
            'inlet_humidity_min' => round($details->min('inlet_humidity_avg'), 2),
            'inlet_humidity_max' => round($details->max('inlet_humidity_avg'), 2),
            'inlet_humidity_avg' => round($details->avg('inlet_humidity_avg'), 2),
            'grain_temp_min' => round($details->min('grain_temperature_avg'), 2),
            'grain_temp_max' => round($details->max('grain_temperature_avg'), 2),
            'grain_temp_avg' => round($details->avg('grain_temperature_avg'), 2),
            'room_temp_min' => round($details->min('room_temperature_avg'), 2),
            'room_temp_max' => round($details->max('room_temperature_avg'), 2),
            'room_temp_avg' => round($details->avg('room_temperature_avg'), 2),
            'room_humidity_min' => round($details->min('room_humidity_avg'), 2),
            'room_humidity_max' => round($details->max('room_humidity_avg'), 2),
            'room_humidity_avg' => round($details->avg('room_humidity_avg'), 2),
            'agitator_on_count' => $agitatorOnCount,
            'agitator_on_percentage' => round($agitatorPercentage, 2),
            'duration_minutes' => $durationMinutes
        ];
    }

    /**
     * Calculate estimated remaining time.
     */
    private function calculateEstimatedRemaining($dryer, $latestData): ?array
    {
        if (!$latestData || !$latestData->moisture_avg) {
            return null;
        }

        $currentMoisture = $latestData->moisture_avg;
        $targetMoisture = 5; // Stop at 5%

        if ($currentMoisture <= $targetMoisture) {
            return ['minutes' => 0, 'formatted' => 'Target achieved'];
        }

        // Calculate moisture reduction rate (per hour)
        $firstRecord = $dryer->dryerDetails()->oldest()->first();

        if ($firstRecord && $firstRecord->moisture_avg) {
            $startMoisture = $firstRecord->moisture_avg;
            $moistureReduction = $startMoisture - $currentMoisture;

            $startTime = Carbon::parse($firstRecord->date->format('Y-m-d') . ' ' . $firstRecord->time->format('H:i:s'));
            $currentTime = Carbon::parse($latestData->date->format('Y-m-d') . ' ' . $latestData->time->format('H:i:s'));

            $hoursElapsed = $startTime->diffInMinutes($currentTime) / 60;

            if ($hoursElapsed > 0 && $moistureReduction > 0) {
                $reductionRatePerHour = $moistureReduction / $hoursElapsed;
                $moistureToRemove = $currentMoisture - $targetMoisture;
                $hoursRemaining = $moistureToRemove / $reductionRatePerHour;
                $minutesRemaining = round($hoursRemaining * 60);

                if ($minutesRemaining > 0) {
                    $hours = floor($minutesRemaining / 60);
                    $minutes = $minutesRemaining % 60;
                    return [
                        'minutes' => $minutesRemaining,
                        'formatted' => $hours > 0 ? "{$hours}h {$minutes}m" : "{$minutes}m",
                        'rate_per_hour' => round($reductionRatePerHour, 2)
                    ];
                }
            }
        }

        return null;
    }

    /**
     * Get sensor types based on IoT type with Material Symbols icons & Indonesian labels
     */
    private function getSensorTypesByIotType($iotTypeName): array
    {
        $nameLower = strtolower($iotTypeName);
        if (in_array($nameLower, ['spr', 'sensor all-in-one'])) {
            return [
                ['name' => 'Kelembapan Gabah', 'unit' => '%', 'icon' => 'water_drop'],
                ['name' => 'Suhu Gabah', 'unit' => '°C', 'icon' => 'thermostat'],
                ['name' => 'Suhu Ruangan', 'unit' => '°C', 'icon' => 'device_thermostat'],
                ['name' => 'Kelembapan Ruangan', 'unit' => '%', 'icon' => 'humidity_percentage']
            ];
        }

        if (in_array($nameLower, ['spha', 'aktuator agitator & blower', 'burner'])) {
            return [
                ['name' => 'Suhu Inlet', 'unit' => '°C', 'icon' => 'local_fire_department'],
                ['name' => 'Agitator', 'unit' => 'Status', 'icon' => 'tune'],
                ['name' => 'Blower', 'unit' => 'Status', 'icon' => 'air'],
                ['name' => 'Kecepatan Aliran Udara', 'unit' => 'm/s', 'icon' => 'speed'],
            ];
        }

        return [];
    }

    /**
     * Get sensor data structure for display
     */
    private function getSensorDataStructure($iotTypeName): array
    {
        if (in_array($iotTypeName, ['spr', 'Spr', 'Sensor All-in-One'])) {
            return [
                ['name' => 'Kadar Air', 'key' => 'moisture', 'unit' => '%', 'icon' => 'fa-tint', 'color' => 'blue'],
                ['name' => 'Suhu Gabah', 'key' => 'grain_temperature', 'unit' => '°C', 'icon' => 'fa-thermometer-half', 'color' => 'orange'],
                ['name' => 'Suhu Ruangan', 'key' => 'room_temperature', 'unit' => '°C', 'icon' => 'fa-temperature-low', 'color' => 'cyan'],
                ['name' => 'Kelembapan Ruangan', 'key' => 'room_humidity', 'unit' => '%', 'icon' => 'fa-tint', 'color' => 'teal']
            ];
        }

        if (in_array($iotTypeName, ['spha', 'Spha', 'burner', 'Burner'])) {
            return [
                ['name' => 'Suhu Inlet', 'key' => 'inlet_temperature', 'unit' => '°C', 'icon' => 'fa-fire', 'color' => 'red'],
                ['name' => 'Kelembapan Inlet', 'key' => 'inlet_humidity', 'unit' => '%', 'icon' => 'fa-tint', 'color' => 'indigo'],
                ['name' => 'Kecepatan Udara', 'key' => 'air_flow_value', 'unit' => 'm/s', 'icon' => 'fa-wind', 'color' => 'teal'],
                ['name' => 'Status Agitator', 'key' => 'agitator_status', 'unit' => '', 'icon' => 'fa-cogs', 'color' => 'purple'],
                ['name' => 'Status Blower', 'key' => 'blower_status', 'unit' => '', 'icon' => 'fa-power-off', 'color' => 'green'],
            ];
        }

        return [];
    }

    /**
     * Get latest sensor values for a specific device (from current dryer session only - DATA PER DETIK)
     */
    private function getLatestDeviceSensorValuesForDryer($devicePairingId, $iotTypeName, Dryer $dryer)
    {
        $values = [];

        if (in_array($iotTypeName, ['spr', 'Spr', 'Sensor All-in-One'])) {
            // Get moisture data per detik
            $moisture = MoistureDetail::where('device_pairing_id', $devicePairingId)
                ->where(function($q) use ($dryer) { $this->applyDryerDateConstraints($q, $dryer); })
                ->latest('date')->latest('time')->first();
            $values['moisture'] = $moisture ? $moisture->moisture_value : null;

            // Get grain temperature data per detik
            $grainTemp = GrainTemperatureDetail::where('device_pairing_id', $devicePairingId)
                ->where(function($q) use ($dryer) { $this->applyDryerDateConstraints($q, $dryer); })
                ->latest('date')->latest('time')->first();
            $values['grain_temperature'] = $grainTemp ? $grainTemp->grain_temperature_value : null;

            // Get room temperature data per detik
            $roomTemp = RoomTemperatureDetail::where('device_pairing_id', $devicePairingId)
                ->where(function($q) use ($dryer) { $this->applyDryerDateConstraints($q, $dryer); })
                ->latest('date')->latest('time')->first();
            $values['room_temperature'] = $roomTemp ? $roomTemp->room_temperature_value : null;

            // Get room humidity data per detik
            $roomHumidity = RoomHumidityDetail::where('device_pairing_id', $devicePairingId)
                ->where(function($q) use ($dryer) { $this->applyDryerDateConstraints($q, $dryer); })
                ->latest('date')->latest('time')->first();
            $values['room_humidity'] = $roomHumidity ? $roomHumidity->room_humidity_value : null;
        } elseif (in_array($iotTypeName, ['spha', 'Spha', 'burner', 'Burner'])) {
            // Get burner temperature data per detik
            $burner = InletTemperatureDetail::where('device_pairing_id', $devicePairingId)
                ->where(function($q) use ($dryer) { $this->applyDryerDateConstraints($q, $dryer); })
                ->latest('date')->latest('time')->first();
            $values['inlet_temperature'] = $burner ? $burner->inlet_temperature_value : null;

            // Get inlet humidity data per detik
            $inletHumidity = InletHumidityDetail::where('device_pairing_id', $devicePairingId)
                ->where(function($q) use ($dryer) { $this->applyDryerDateConstraints($q, $dryer); })
                ->latest('date')->latest('time')->first();
            $values['inlet_humidity'] = $inletHumidity ? $inletHumidity->inlet_humidity_value : null;

            // Get agitator status & value data per detik
            $agitator = AgitatorDetail::where('device_pairing_id', $devicePairingId)
                ->where(function($q) use ($dryer) { $this->applyDryerDateConstraints($q, $dryer); })
                ->latest('date')->latest('time')->first();
            $values['agitator_value'] = $agitator ? $agitator->agitator_value : null;
            $values['agitator_status'] = $agitator ? $agitator->agitator_status : null;

            // Get blower status & value data per detik
            $blower = BlowerDetail::where('device_pairing_id', $devicePairingId)
                ->where(function($q) use ($dryer) { $this->applyDryerDateConstraints($q, $dryer); })
                ->latest('date')->latest('time')->first();
            $values['blower_value'] = $blower ? $blower->blower_value : null;
            $values['blower_status'] = $blower ? $blower->blower_status : null;

            // Get air flow value data per detik
            $airFlow = AirFlowDetail::where('device_pairing_id', $devicePairingId)
                ->where(function($q) use ($dryer) { $this->applyDryerDateConstraints($q, $dryer); })
                ->latest('date')->latest('time')->first();
            $values['air_flow_value'] = $airFlow ? $airFlow->air_flow_value : null;
        }

        return $values;
    }

    /**
     * Get real-time agitator statistics (last hour - REAL TIME from current dryer session)
     */
    private function getRealtimeAgitatorStats(Dryer $dryer): array
    {
        $oneHourAgo = Carbon::now()->subHour();

        // Get start time of current dryer
        $startDate = $dryer->start_date;
        $startTime = $dryer->start_time;

        $dryerStartDateTime = null;
        if ($startDate instanceof Carbon) {
            $dryerStartDateTime = Carbon::parse(
                $startDate->format('Y-m-d') . ' ' .
                ($startTime instanceof Carbon ? $startTime->format('H:i:s') : $startTime)
            );
        } else {
            $dryerStartDateTime = Carbon::parse($startDate . ' ' . $startTime);
        }

        $timeWindowStart = $dryerStartDateTime->gt($oneHourAgo) ? $dryerStartDateTime : $oneHourAgo;
        $startDateStr = $timeWindowStart->format('Y-m-d');
        $startTimeStr = $timeWindowStart->format('H:i:s');

        // Query dryer_details directly using date & time constraints
        $dryerDetails = DryerDetail::where('dryer_id', $dryer->id)
            ->where(function($q) use ($startDateStr, $startTimeStr) {
                $q->where('date', '>', $startDateStr)
                  ->orWhere(function($subq) use ($startDateStr, $startTimeStr) {
                      $subq->where('date', $startDateStr)->where('time', '>=', $startTimeStr);
                  });
            })
            ->get();

        $totalRecords = $dryerDetails->count();

        // Agitator stats from or_agitator_status
        $agitatorOnCount = $dryerDetails->where('or_agitator_status', true)->count();
        $agitatorOffCount = $totalRecords - $agitatorOnCount;
        $agitatorPercentage = $totalRecords > 0 ? round(($agitatorOnCount / $totalRecords) * 100, 2) : 0;

        // Blower stats from or_blower_status
        $blowerOnCount = $dryerDetails->where('or_blower_status', true)->count();
        $blowerOffCount = $totalRecords - $blowerOnCount;
        $blowerPercentage = $totalRecords > 0 ? round(($blowerOnCount / $totalRecords) * 100, 2) : 0;

        return [
            // Backward-compatible top-level keys for Agitator
            'total_records' => $totalRecords,
            'on_count' => $agitatorOnCount,
            'off_count' => $agitatorOffCount,
            'on_percentage' => $agitatorPercentage,
            'time_window_start' => $timeWindowStart->format('H:i:s'),
            'time_window_end' => now()->format('H:i:s'),

            // Detailed structured stats for both agitator and blower
            'agitator' => [
                'total_records' => $totalRecords,
                'on_count' => $agitatorOnCount,
                'off_count' => $agitatorOffCount,
                'on_percentage' => $agitatorPercentage,
            ],
            'blower' => [
                'total_records' => $totalRecords,
                'on_count' => $blowerOnCount,
                'off_count' => $blowerOffCount,
                'on_percentage' => $blowerPercentage,
            ]
        ];
    }

    /**
     * Get statistics for a single device dari data array
     */
    private function getDeviceStatisticsFromArray(array $sensorData, string $iotTypeName): array
    {
        if (empty($sensorData)) {
            return [
                'total_records' => 0,
                'moisture_min' => null,
                'moisture_max' => null,
                'moisture_avg' => null,
                'grain_temp_min' => null,
                'grain_temp_max' => null,
                'grain_temp_avg' => null,
                'room_temp_min' => null,
                'room_temp_max' => null,
                'room_temp_avg' => null,
                'room_humidity_min' => null,
                'room_humidity_max' => null,
                'room_humidity_avg' => null,
                'inlet_temp_min' => null,
                'inlet_temp_max' => null,
                'inlet_temp_avg' => null,
                'agitator_on_count' => 0,
                'agitator_on_percentage' => 0
            ];
        }

        if (in_array($iotTypeName, ['spr', 'Spr', 'Sensor All-in-One'])) {
            $moistureValues = array_filter(array_column($sensorData, 'moisture'));
            $grainTempValues = array_filter(array_column($sensorData, 'grain_temperature'));
            $roomTempValues = array_filter(array_column($sensorData, 'room_temperature'));
            $roomHumidityValues = array_filter(array_column($sensorData, 'room_humidity'));

            return [
                'total_records' => count($sensorData),
                'moisture_min' => !empty($moistureValues) ? round(min($moistureValues), 2) : null,
                'moisture_max' => !empty($moistureValues) ? round(max($moistureValues), 2) : null,
                'moisture_avg' => !empty($moistureValues) ? round(array_sum($moistureValues) / count($moistureValues), 2) : null,
                'grain_temp_min' => !empty($grainTempValues) ? round(min($grainTempValues), 2) : null,
                'grain_temp_max' => !empty($grainTempValues) ? round(max($grainTempValues), 2) : null,
                'grain_temp_avg' => !empty($grainTempValues) ? round(array_sum($grainTempValues) / count($grainTempValues), 2) : null,
                'room_temp_min' => !empty($roomTempValues) ? round(min($roomTempValues), 2) : null,
                'room_temp_max' => !empty($roomTempValues) ? round(max($roomTempValues), 2) : null,
                'room_temp_avg' => !empty($roomTempValues) ? round(array_sum($roomTempValues) / count($roomTempValues), 2) : null,
                'room_humidity_min' => !empty($roomHumidityValues) ? round(min($roomHumidityValues), 2) : null,
                'room_humidity_max' => !empty($roomHumidityValues) ? round(max($roomHumidityValues), 2) : null,
                'room_humidity_avg' => !empty($roomHumidityValues) ? round(array_sum($roomHumidityValues) / count($roomHumidityValues), 2) : null,
            ];
        } elseif (in_array($iotTypeName, ['spha', 'Spha', 'burner', 'Burner'])) {
            $burnerTempValues = array_filter(array_column($sensorData, 'inlet_temperature'));
            $agitatorValues = array_column($sensorData, 'agitator_status');
            $agitatorOnCount = count(array_filter($agitatorValues));

            return [
                'total_records' => count($sensorData),
                'inlet_temp_min' => !empty($burnerTempValues) ? round(min($burnerTempValues), 2) : null,
                'inlet_temp_max' => !empty($burnerTempValues) ? round(max($burnerTempValues), 2) : null,
                'inlet_temp_avg' => !empty($burnerTempValues) ? round(array_sum($burnerTempValues) / count($burnerTempValues), 2) : null,
                'agitator_on_count' => $agitatorOnCount,
                'agitator_on_percentage' => !empty($agitatorValues) ? round(($agitatorOnCount / count($agitatorValues)) * 100, 2) : 0
            ];
        }

        return [];
    }

    /**
     * Get device sensor data with pagination
     */
    private function getDeviceSensorDataPaginated($devicePairingId, $iotTypeName, Dryer $dryer, $perPage = 100, $page = 1, $startDateStr = null, $startTimeStr = null, $endDateStr = null, $endTimeStr = null)
    {
        // Jika parameter tidak diberikan, hitung dari dryer
        if (!$startDateStr) {
            $startDateTime = $this->parseDateTime($dryer->start_date, $dryer->start_time);
            $startDateStr = $startDateTime->format('Y-m-d');
            $startTimeStr = $startDateTime->format('H:i:s');
        }

        if (!$endDateStr) {
            $endDateTime = $dryer->end_date && $dryer->end_time
                ? $this->parseDateTime($dryer->end_date, $dryer->end_time)
                : Carbon::now();
            $endDateStr = $endDateTime->format('Y-m-d');
            $endTimeStr = $endDateTime->format('H:i:s');
        }

        if (in_array($iotTypeName, ['spr', 'Spr', 'Sensor All-in-One'])) {
            // Get unique timestamps from moisture table dalam batasan session
            $moistureData = MoistureDetail::where('device_pairing_id', $devicePairingId)
                ->where(function($query) use ($startDateStr, $startTimeStr, $endDateStr, $endTimeStr) {
                    $query->where(function($q) use ($startDateStr, $startTimeStr) {
                        $q->where('date', '>', $startDateStr)
                            ->orWhere(function($subq) use ($startDateStr, $startTimeStr) {
                                $subq->where('date', $startDateStr)
                                    ->where('time', '>=', $startTimeStr);
                            });
                    });
                    $query->where(function($q) use ($endDateStr, $endTimeStr) {
                        $q->where('date', '<', $endDateStr)
                            ->orWhere(function($subq) use ($endDateStr, $endTimeStr) {
                                $subq->where('date', $endDateStr)
                                    ->where('time', '<=', $endTimeStr);
                            });
                    });
                })
                ->orderBy('date', 'desc')
                ->orderBy('time', 'desc')
                ->paginate($perPage, ['*'], 'page', $page);

            $sensorData = [];
            foreach ($moistureData as $item) {
                $itemDate = $this->formatDate($item->date);
                $itemTime = $this->formatTime($item->time);

                // Get other data for the EXACT same timestamp dalam batasan session
                $grainTemp = GrainTemperatureDetail::where('device_pairing_id', $devicePairingId)
                    ->where('date', $itemDate)
                    ->where('time', $itemTime)
                    ->first();

                $roomTemp = RoomTemperatureDetail::where('device_pairing_id', $devicePairingId)
                    ->where('date', $itemDate)
                    ->where('time', $itemTime)
                    ->first();

                $roomHumidity = RoomHumidityDetail::where('device_pairing_id', $devicePairingId)
                    ->where('date', $itemDate)
                    ->where('time', $itemTime)
                    ->first();

                $sensorData[] = [
                    'date' => $itemDate,
                    'time' => $itemTime,
                    'moisture' => $item->moisture_value,
                    'grain_temperature' => $grainTemp?->grain_temperature_value,
                    'room_temperature' => $roomTemp?->room_temperature_value,
                    'room_humidity' => $roomHumidity?->room_humidity_value,
                    'inlet_temperature' => null,
                    'agitator_status' => null,
                    'has_data' => true
                ];
            }

            return [
                'data' => $sensorData,
                'current_page' => $moistureData->currentPage(),
                'last_page' => $moistureData->lastPage(),
                'total' => $moistureData->total(),
                'per_page' => $moistureData->perPage()
            ];
        }
        elseif (in_array($iotTypeName, ['spha', 'Spha', 'burner', 'Burner'])) {
            // Get unique timestamps from burner table dalam batasan session
            $burnerData = InletTemperatureDetail::where('device_pairing_id', $devicePairingId)
                ->where(function($query) use ($startDateStr, $startTimeStr, $endDateStr, $endTimeStr) {
                    $query->where(function($q) use ($startDateStr, $startTimeStr) {
                        $q->where('date', '>', $startDateStr)
                            ->orWhere(function($subq) use ($startDateStr, $startTimeStr) {
                                $subq->where('date', $startDateStr)
                                    ->where('time', '>=', $startTimeStr);
                            });
                    });
                    $query->where(function($q) use ($endDateStr, $endTimeStr) {
                        $q->where('date', '<', $endDateStr)
                            ->orWhere(function($subq) use ($endDateStr, $endTimeStr) {
                                $subq->where('date', $endDateStr)
                                    ->where('time', '<=', $endTimeStr);
                            });
                    });
                })
                ->orderBy('date', 'desc')
                ->orderBy('time', 'desc')
                ->paginate($perPage, ['*'], 'page', $page);

            $sensorData = [];
            foreach ($burnerData as $item) {
                $itemDate = $this->formatDate($item->date);
                $itemTime = $this->formatTime($item->time);

                // Get other sensor details for the EXACT same timestamp
                $agitator = AgitatorDetail::where('device_pairing_id', $devicePairingId)
                    ->where('date', $itemDate)
                    ->where('time', $itemTime)
                    ->first();

                $inletHumidity = InletHumidityDetail::where('device_pairing_id', $devicePairingId)
                    ->where('date', $itemDate)
                    ->where('time', $itemTime)
                    ->first();

                $blower = BlowerDetail::where('device_pairing_id', $devicePairingId)
                    ->where('date', $itemDate)
                    ->where('time', $itemTime)
                    ->first();

                $airFlow = AirFlowDetail::where('device_pairing_id', $devicePairingId)
                    ->where('date', $itemDate)
                    ->where('time', $itemTime)
                    ->first();

                $sensorData[] = [
                    'date' => $itemDate,
                    'time' => $itemTime,
                    'moisture' => null,
                    'grain_temperature' => null,
                    'room_temperature' => null,
                    'room_humidity' => null,
                    'inlet_temperature' => $item->inlet_temperature_value,
                    'inlet_humidity' => $inletHumidity?->inlet_humidity_value,
                    'agitator_value' => $agitator?->agitator_value,
                    'agitator_status' => $agitator?->agitator_status,
                    'blower_value' => $blower?->blower_value,
                    'blower_status' => $blower?->blower_status,
                    'air_flow_value' => $airFlow?->air_flow_value,
                    'has_data' => true
                ];
            }

            return [
                'data' => $sensorData,
                'current_page' => $burnerData->currentPage(),
                'last_page' => $burnerData->lastPage(),
                'total' => $burnerData->total(),
                'per_page' => $burnerData->perPage()
            ];
        }

        return ['data' => [], 'current_page' => 1, 'last_page' => 1, 'total' => 0, 'per_page' => $perPage];
    }

    /**
     * Get device statistics from collection
     */
    private function getDeviceStatisticsFromCollection($devicePairingId, $iotTypeName, Dryer $dryer, $startDateStr = null, $startTimeStr = null, $endDateStr = null, $endTimeStr = null)
    {
        // Jika parameter tidak diberikan, hitung dari dryer
        if (!$startDateStr) {
            $startDateTime = Carbon::parse($dryer->start_date->format('Y-m-d') . ' ' . $dryer->start_time->format('H:i:s'));
            $startDateStr = $startDateTime->format('Y-m-d');
            $startTimeStr = $startDateTime->format('H:i:s');
        }
        
        if (!$endDateStr) {
            $endDateTime = $dryer->end_date && $dryer->end_time
                ? Carbon::parse($dryer->end_date->format('Y-m-d') . ' ' . $dryer->end_time->format('H:i:s'))
                : Carbon::now();
            $endDateStr = $endDateTime->format('Y-m-d');
            $endTimeStr = $endDateTime->format('H:i:s');
        }

        if (in_array($iotTypeName, ['spr', 'Spr', 'Sensor All-in-One'])) {
            // Get LATEST data dari session ini SAJA
            $latestMoisture = MoistureDetail::where('device_pairing_id', $devicePairingId)
                ->where(function($query) use ($startDateStr, $startTimeStr, $endDateStr, $endTimeStr) {
                    $query->where(function($q) use ($startDateStr, $startTimeStr) {
                        $q->where('date', '>', $startDateStr)
                            ->orWhere(function($subq) use ($startDateStr, $startTimeStr) {
                                $subq->where('date', $startDateStr)->where('time', '>=', $startTimeStr);
                            });
                    });
                    $query->where(function($q) use ($endDateStr, $endTimeStr) {
                        $q->where('date', '<', $endDateStr)
                            ->orWhere(function($subq) use ($endDateStr, $endTimeStr) {
                                $subq->where('date', $endDateStr)->where('time', '<=', $endTimeStr);
                            });
                    });
                })
                ->orderBy('date', 'desc')
                ->orderBy('time', 'desc')
                ->first();

            $latestGrain = GrainTemperatureDetail::where('device_pairing_id', $devicePairingId)
                ->where(function($query) use ($startDateStr, $startTimeStr, $endDateStr, $endTimeStr) {
                    $query->where(function($q) use ($startDateStr, $startTimeStr) {
                        $q->where('date', '>', $startDateStr)
                            ->orWhere(function($subq) use ($startDateStr, $startTimeStr) {
                                $subq->where('date', $startDateStr)->where('time', '>=', $startTimeStr);
                            });
                    });
                    $query->where(function($q) use ($endDateStr, $endTimeStr) {
                        $q->where('date', '<', $endDateStr)
                            ->orWhere(function($subq) use ($endDateStr, $endTimeStr) {
                                $subq->where('date', $endDateStr)->where('time', '<=', $endTimeStr);
                            });
                    });
                })
                ->orderBy('date', 'desc')
                ->orderBy('time', 'desc')
                ->first();

            $latestRoom = RoomTemperatureDetail::where('device_pairing_id', $devicePairingId)
                ->where(function($query) use ($startDateStr, $startTimeStr, $endDateStr, $endTimeStr) {
                    $query->where(function($q) use ($startDateStr, $startTimeStr) {
                        $q->where('date', '>', $startDateStr)
                            ->orWhere(function($subq) use ($startDateStr, $startTimeStr) {
                                $subq->where('date', $startDateStr)->where('time', '>=', $startTimeStr);
                            });
                    });
                    $query->where(function($q) use ($endDateStr, $endTimeStr) {
                        $q->where('date', '<', $endDateStr)
                            ->orWhere(function($subq) use ($endDateStr, $endTimeStr) {
                                $subq->where('date', $endDateStr)->where('time', '<=', $endTimeStr);
                            });
                    });
                })
                ->orderBy('date', 'desc')
                ->orderBy('time', 'desc')
                ->first();

            $latestRoomHumidity = RoomHumidityDetail::where('device_pairing_id', $devicePairingId)
                ->where(function($query) use ($startDateStr, $startTimeStr, $endDateStr, $endTimeStr) {
                    $query->where(function($q) use ($startDateStr, $startTimeStr) {
                        $q->where('date', '>', $startDateStr)
                            ->orWhere(function($subq) use ($startDateStr, $startTimeStr) {
                                $subq->where('date', $startDateStr)->where('time', '>=', $startTimeStr);
                            });
                    });
                    $query->where(function($q) use ($endDateStr, $endTimeStr) {
                        $q->where('date', '<', $endDateStr)
                            ->orWhere(function($subq) use ($endDateStr, $endTimeStr) {
                                $subq->where('date', $endDateStr)->where('time', '<=', $endTimeStr);
                            });
                    });
                })
                ->orderBy('date', 'desc')
                ->orderBy('time', 'desc')
                ->first();

            // Get total records count dari session ini SAJA
            $totalRecords = MoistureDetail::where('device_pairing_id', $devicePairingId)
                ->where(function($query) use ($startDateStr, $startTimeStr, $endDateStr, $endTimeStr) {
                    $query->where(function($q) use ($startDateStr, $startTimeStr) {
                        $q->where('date', '>', $startDateStr)
                            ->orWhere(function($subq) use ($startDateStr, $startTimeStr) {
                                $subq->where('date', $startDateStr)->where('time', '>=', $startTimeStr);
                            });
                    });
                    $query->where(function($q) use ($endDateStr, $endTimeStr) {
                        $q->where('date', '<', $endDateStr)
                            ->orWhere(function($subq) use ($endDateStr, $endTimeStr) {
                                $subq->where('date', $endDateStr)->where('time', '<=', $endTimeStr);
                            });
                    });
                })
                ->count();

            // Get last timestamp
            $lastTimestamp = MoistureDetail::where('device_pairing_id', $devicePairingId)
                ->where(function($query) use ($startDateStr, $startTimeStr, $endDateStr, $endTimeStr) {
                    $query->where(function($q) use ($startDateStr, $startTimeStr) {
                        $q->where('date', '>', $startDateStr)
                            ->orWhere(function($subq) use ($startDateStr, $startTimeStr) {
                                $subq->where('date', $startDateStr)->where('time', '>=', $startTimeStr);
                            });
                    });
                    $query->where(function($q) use ($endDateStr, $endTimeStr) {
                        $q->where('date', '<', $endDateStr)
                            ->orWhere(function($subq) use ($endDateStr, $endTimeStr) {
                                $subq->where('date', $endDateStr)->where('time', '<=', $endTimeStr);
                            });
                    });
                })
                ->orderBy('date', 'desc')
                ->orderBy('time', 'desc')
                ->first();

            return [
                'total_records' => $totalRecords,
                'moisture' => $latestMoisture?->moisture_value,
                'grain_temperature' => $latestGrain?->grain_temperature_value,
                'room_temperature' => $latestRoom?->room_temperature_value,
                'room_humidity' => $latestRoomHumidity?->room_humidity_value,
                'last_date' => $lastTimestamp ? $this->formatDate($lastTimestamp->date) : $startDateStr,
                'last_time' => $lastTimestamp ? $this->formatTime($lastTimestamp->time) : $startTimeStr
            ];
        } 
        elseif (in_array($iotTypeName, ['spha', 'Spha', 'burner', 'Burner'])) {
            // Get LATEST data untuk burner dari session ini SAJA
            $latestBurner = InletTemperatureDetail::where('device_pairing_id', $devicePairingId)
                ->where(function($query) use ($startDateStr, $startTimeStr, $endDateStr, $endTimeStr) {
                    $query->where(function($q) use ($startDateStr, $startTimeStr) {
                        $q->where('date', '>', $startDateStr)
                            ->orWhere(function($subq) use ($startDateStr, $startTimeStr) {
                                $subq->where('date', $startDateStr)->where('time', '>=', $startTimeStr);
                            });
                    });
                    $query->where(function($q) use ($endDateStr, $endTimeStr) {
                        $q->where('date', '<', $endDateStr)
                            ->orWhere(function($subq) use ($endDateStr, $endTimeStr) {
                                $subq->where('date', $endDateStr)->where('time', '<=', $endTimeStr);
                            });
                    });
                })
                ->orderBy('date', 'desc')
                ->orderBy('time', 'desc')
                ->first();

            $latestInletHumidity = InletHumidityDetail::where('device_pairing_id', $devicePairingId)
                ->where(function($query) use ($startDateStr, $startTimeStr, $endDateStr, $endTimeStr) {
                    $query->where(function($q) use ($startDateStr, $startTimeStr) {
                        $q->where('date', '>', $startDateStr)
                            ->orWhere(function($subq) use ($startDateStr, $startTimeStr) {
                                $subq->where('date', $startDateStr)->where('time', '>=', $startTimeStr);
                            });
                    });
                    $query->where(function($q) use ($endDateStr, $endTimeStr) {
                        $q->where('date', '<', $endDateStr)
                            ->orWhere(function($subq) use ($endDateStr, $endTimeStr) {
                                $subq->where('date', $endDateStr)->where('time', '<=', $endTimeStr);
                            });
                    });
                })
                ->orderBy('date', 'desc')
                ->orderBy('time', 'desc')
                ->first();

            $latestAgitator = AgitatorDetail::where('device_pairing_id', $devicePairingId)
                ->where(function($query) use ($startDateStr, $startTimeStr, $endDateStr, $endTimeStr) {
                    $query->where(function($q) use ($startDateStr, $startTimeStr) {
                        $q->where('date', '>', $startDateStr)
                            ->orWhere(function($subq) use ($startDateStr, $startTimeStr) {
                                $subq->where('date', $startDateStr)->where('time', '>=', $startTimeStr);
                            });
                    });
                    $query->where(function($q) use ($endDateStr, $endTimeStr) {
                        $q->where('date', '<', $endDateStr)
                            ->orWhere(function($subq) use ($endDateStr, $endTimeStr) {
                                $subq->where('date', $endDateStr)->where('time', '<=', $endTimeStr);
                            });
                    });
                })
                ->orderBy('date', 'desc')
                ->orderBy('time', 'desc')
                ->first();

            $latestBlower = BlowerDetail::where('device_pairing_id', $devicePairingId)
                ->where(function($query) use ($startDateStr, $startTimeStr, $endDateStr, $endTimeStr) {
                    $query->where(function($q) use ($startDateStr, $startTimeStr) {
                        $q->where('date', '>', $startDateStr)
                            ->orWhere(function($subq) use ($startDateStr, $startTimeStr) {
                                $subq->where('date', $startDateStr)->where('time', '>=', $startTimeStr);
                            });
                    });
                    $query->where(function($q) use ($endDateStr, $endTimeStr) {
                        $q->where('date', '<', $endDateStr)
                            ->orWhere(function($subq) use ($endDateStr, $endTimeStr) {
                                $subq->where('date', $endDateStr)->where('time', '<=', $endTimeStr);
                            });
                    });
                })
                ->orderBy('date', 'desc')
                ->orderBy('time', 'desc')
                ->first();

            $latestAirFlow = AirFlowDetail::where('device_pairing_id', $devicePairingId)
                ->where(function($query) use ($startDateStr, $startTimeStr, $endDateStr, $endTimeStr) {
                    $query->where(function($q) use ($startDateStr, $startTimeStr) {
                        $q->where('date', '>', $startDateStr)
                            ->orWhere(function($subq) use ($startDateStr, $startTimeStr) {
                                $subq->where('date', $startDateStr)->where('time', '>=', $startTimeStr);
                            });
                    });
                    $query->where(function($q) use ($endDateStr, $endTimeStr) {
                        $q->where('date', '<', $endDateStr)
                            ->orWhere(function($subq) use ($endDateStr, $endTimeStr) {
                                $subq->where('date', $endDateStr)->where('time', '<=', $endTimeStr);
                            });
                    });
                })
                ->orderBy('date', 'desc')
                ->orderBy('time', 'desc')
                ->first();

            // Get total records & last timestamp dari session ini across ALL SPHA detail tables
            $sphaRecords = $this->getSphaTimestampsCombined($devicePairingId, $startDateStr, $startTimeStr, $endDateStr, $endTimeStr, 'desc');
            $totalRecords = $sphaRecords->count();
            $lastTimestamp = $sphaRecords->first();

            return [
                'total_records' => $totalRecords,
                'inlet_temperature' => $latestBurner?->inlet_temperature_value,
                'inlet_humidity' => $latestInletHumidity?->inlet_humidity_value,
                'agitator_value' => $latestAgitator?->agitator_value,
                'agitator_status' => $latestAgitator?->agitator_status,
                'blower_value' => $latestBlower?->blower_value,
                'blower_status' => $latestBlower?->blower_status,
                'air_flow_value' => $latestAirFlow?->air_flow_value,
                'last_date' => $lastTimestamp ? $this->formatDate($lastTimestamp->date) : $startDateStr,
                'last_time' => $lastTimestamp ? $this->formatTime($lastTimestamp->time) : $startTimeStr
            ];
        }

        return [];
    }


    /**
     * Get device chart data
     */
    private function getDeviceChartData($devicePairingId, $iotTypeName, Dryer $dryer, $startDateStr = null, $startTimeStr = null, $endDateStr = null, $endTimeStr = null)
    {
        // Jika parameter tidak diberikan, hitung dari dryer
        if (!$startDateStr) {
            $startDateTime = Carbon::parse($dryer->start_date->format('Y-m-d') . ' ' . $dryer->start_time->format('H:i:s'));
            $startDateStr = $startDateTime->format('Y-m-d');
            $startTimeStr = $startDateTime->format('H:i:s');
        }
        
        if (!$endDateStr) {
            $endDateTime = $dryer->end_date && $dryer->end_time
                ? Carbon::parse($dryer->end_date->format('Y-m-d') . ' ' . $dryer->end_time->format('H:i:s'))
                : Carbon::now();
            $endDateStr = $endDateTime->format('Y-m-d');
            $endTimeStr = $endDateTime->format('H:i:s');
        }

        $dateFilter = function($query) use ($startDateStr, $startTimeStr, $endDateStr, $endTimeStr) {
            $query->where(function($q) use ($startDateStr, $startTimeStr) {
                $q->where('date', '>', $startDateStr)
                    ->orWhere(function($subq) use ($startDateStr, $startTimeStr) {
                        $subq->where('date', $startDateStr)->where('time', '>=', $startTimeStr);
                    });
            });
            $query->where(function($q) use ($endDateStr, $endTimeStr) {
                $q->where('date', '<', $endDateStr)
                    ->orWhere(function($subq) use ($endDateStr, $endTimeStr) {
                        $subq->where('date', $endDateStr)->where('time', '<=', $endTimeStr);
                    });
            });
        };

        if (in_array($iotTypeName, ['spr', 'Spr', 'Sensor All-in-One'])) {
            $moistureData = MoistureDetail::where('device_pairing_id', $devicePairingId)
                ->where($dateFilter)
                ->orderBy('date', 'asc')
                ->orderBy('time', 'asc')
                ->get();

            $grainTemps = GrainTemperatureDetail::where('device_pairing_id', $devicePairingId)
                ->where($dateFilter)->get()
                ->keyBy(fn($item) => $this->formatDate($item->date) . ' ' . $this->formatTime($item->time));

            $roomTemps = RoomTemperatureDetail::where('device_pairing_id', $devicePairingId)
                ->where($dateFilter)->get()
                ->keyBy(fn($item) => $this->formatDate($item->date) . ' ' . $this->formatTime($item->time));

            $roomHumidities = RoomHumidityDetail::where('device_pairing_id', $devicePairingId)
                ->where($dateFilter)->get()
                ->keyBy(fn($item) => $this->formatDate($item->date) . ' ' . $this->formatTime($item->time));

            return $moistureData->map(function($item) use ($grainTemps, $roomTemps, $roomHumidities) {
                $dateStr = $this->formatDate($item->date);
                $timeStr = $this->formatTime($item->time);
                $key = $dateStr . ' ' . $timeStr;

                return [
                    'datetime' => $key,
                    'time' => $timeStr,
                    'moisture' => $item->moisture_value !== null ? (float)$item->moisture_value : null,
                    'value' => $item->moisture_value !== null ? (float)$item->moisture_value : null,
                    'grain_temperature' => isset($grainTemps[$key]) && $grainTemps[$key]->grain_temperature_value !== null ? (float)$grainTemps[$key]->grain_temperature_value : null,
                    'room_temperature' => isset($roomTemps[$key]) && $roomTemps[$key]->room_temperature_value !== null ? (float)$roomTemps[$key]->room_temperature_value : null,
                    'room_humidity' => isset($roomHumidities[$key]) && $roomHumidities[$key]->room_humidity_value !== null ? (float)$roomHumidities[$key]->room_humidity_value : null,
                ];
            });
        } 
        elseif (in_array($iotTypeName, ['spha', 'Spha', 'burner', 'Burner'])) {
            $burnerData = InletTemperatureDetail::where('device_pairing_id', $devicePairingId)
                ->where($dateFilter)
                ->orderBy('date', 'asc')
                ->orderBy('time', 'asc')
                ->get();

            $agitatorData = AgitatorDetail::where('device_pairing_id', $devicePairingId)
                ->where($dateFilter)->get()
                ->keyBy(fn($item) => $this->formatDate($item->date) . ' ' . $this->formatTime($item->time));

            $blowerData = BlowerDetail::where('device_pairing_id', $devicePairingId)
                ->where($dateFilter)->get()
                ->keyBy(fn($item) => $this->formatDate($item->date) . ' ' . $this->formatTime($item->time));

            $airFlowData = AirFlowDetail::where('device_pairing_id', $devicePairingId)
                ->where($dateFilter)->get()
                ->keyBy(fn($item) => $this->formatDate($item->date) . ' ' . $this->formatTime($item->time));

            return $burnerData->map(function($item) use ($agitatorData, $blowerData, $airFlowData) {
                $dateStr = $this->formatDate($item->date);
                $timeStr = $this->formatTime($item->time);
                $key = $dateStr . ' ' . $timeStr;

                return [
                    'datetime' => $key,
                    'time' => $timeStr,
                    'inlet_temperature' => $item->inlet_temperature_value !== null ? (float)$item->inlet_temperature_value : null,
                    'value' => $item->inlet_temperature_value !== null ? (float)$item->inlet_temperature_value : null,
                    'agitator_value' => isset($agitatorData[$key]) && $agitatorData[$key]->agitator_value !== null ? (float)$agitatorData[$key]->agitator_value : null,
                    'blower_value' => isset($blowerData[$key]) && $blowerData[$key]->blower_value !== null ? (float)$blowerData[$key]->blower_value : null,
                    'air_flow_value' => isset($airFlowData[$key]) && $airFlowData[$key]->air_flow_value !== null ? (float)$airFlowData[$key]->air_flow_value : null,
                ];
            });
        }

        return [];
    }

    /**
     * Format chart data
     */
    protected function formatChartData($chartData)
    {
        return $chartData->map(function($item) {
            $isObject = is_object($item);
            $date = $isObject ? $item->date : ($item['date'] ?? null);
            $time = $isObject ? $item->time : ($item['time'] ?? null);
            $moistureAvg = $isObject ? $item->moisture_avg : ($item['moisture_avg'] ?? null);
            $inletTempAvg = $isObject ? ($item->inlet_temperature_avg ?? $item->inlet_temperature_avg ?? null) : ($item['inlet_temperature_avg'] ?? $item['inlet_temperature_avg'] ?? null);
            $inletHumidityAvg = $isObject ? ($item->inlet_humidity_avg ?? null) : ($item['inlet_humidity_avg'] ?? null);
            $grainTempAvg = $isObject ? $item->grain_temperature_avg : ($item['grain_temperature_avg'] ?? null);
            $roomTempAvg = $isObject ? $item->room_temperature_avg : ($item['room_temperature_avg'] ?? null);
            $roomHumidityAvg = $isObject ? $item->room_humidity_avg : ($item['room_humidity_avg'] ?? null);
            $airFlowAvg = $isObject ? $item->air_flow_avg : ($item['air_flow_avg'] ?? null);

            return [
                'time' => $this->formatTime($time),
                'datetime' => $this->formatDate($date) . ' ' . $this->formatTime($time),
                'moisture_avg' => $moistureAvg !== null ? (float) $moistureAvg : null,
                'inlet_temperature_avg' => $inletTempAvg !== null ? (float) $inletTempAvg : null,
                'inlet_humidity_avg' => $inletHumidityAvg !== null ? (float) $inletHumidityAvg : null,
                'grain_temperature_avg' => $grainTempAvg !== null ? (float) $grainTempAvg : null,
                'room_temperature_avg' => $roomTempAvg !== null ? (float) $roomTempAvg : null,
                'room_humidity_avg' => $roomHumidityAvg !== null ? (float) $roomHumidityAvg : null,
                'air_flow_avg' => $airFlowAvg !== null ? (float) $airFlowAvg : null,
            ];
        });
    }

    /**
     * Format history data
     */
    protected function formatHistoryData($items)
    {
        return collect($items)->map(function($item) {
            $duration = $item->duration;
            $durationFormatted = '-';

            if ($duration) {
                $hours = floor($duration / 3600);
                $minutes = floor(($duration % 3600) / 60);
                $seconds = $duration % 60;
                $durationFormatted = sprintf("%02d:%02d:%02d", $hours, $minutes, $seconds);
            }

            return [
                'date' => $this->formatDate($item->date),
                'time' => $this->formatTime($item->time),
                'moisture_avg' => $item->moisture_avg,
                'inlet_temperature_avg' => $item->inlet_temperature_avg,
                'inlet_temperature' => $item->inlet_temperature_value,
                'inlet_humidity_avg' => $item->inlet_humidity_avg,
                'inlet_humidity' => $item->inlet_humidity_avg,
                'grain_temperature_avg' => $item->grain_temperature_avg,
                'room_temperature_avg' => $item->room_temperature_avg,
                'room_humidity_avg' => $item->room_humidity_avg,
                'or_agitator_status' => $item->or_agitator_status,
                'or_blower_status' => $item->or_blower_status,
                'air_flow_avg' => $item->air_flow_avg,
                'duration' => $duration,
                'duration_formatted' => $durationFormatted
            ];
        });
    }

    /**
     * Format date
     */
    protected function formatDate($date)
    {
        if ($date instanceof Carbon) {
            return $date->format('Y-m-d');
        }
        if (is_string($date)) {
            try {
                return Carbon::parse($date)->format('Y-m-d');
            } catch (\Exception $e) {
                return $date;
            }
        }
        return $date;
    }

    /**
     * Format time
     */
    protected function formatTime($time)
    {
        if ($time instanceof Carbon) {
            return $time->format('H:i:s');
        }
        if (is_string($time)) {
            if (strpos($time, 'T') !== false) {
                try {
                    return Carbon::parse($time)->format('H:i:s');
                } catch (\Exception $e) {}
            }
            if (strpos($time, ' ') !== false) {
                $parts = explode(' ', $time);
                $time = end($parts);
            }
            $cleaned = preg_replace('/\.[0-9]+.*/', '', $time);
            try {
                return Carbon::parse($cleaned)->format('H:i:s');
            } catch (\Exception $e) {
                return strlen($time) >= 8 ? substr($time, 0, 8) : $time;
            }
        }
        return $time;
    }

    /**
     * Resend target parameters to devices for a dryer
     */
    public function resendTargetToDevices(Request $request, Dryer $dryer)
    {
        $client = Auth::user()->client;
        if (!$this->verifyOwnership($dryer, $client)) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }

        // Resend target command to needed devices via DryerTargetMqttService
        $sendResults = $this->targetMqttService->sendTargetToNeededDevices($dryer);

        return response()->json([
            'success' => true,
            'dryer_id' => $dryer->id,
            'send_results' => $sendResults,
            'message' => 'Target moisture berhasil dikirim ulang ke perangkat.'
        ]);
    }
}