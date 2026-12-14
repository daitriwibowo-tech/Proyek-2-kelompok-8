<?php

namespace App\Services;

use App\Models\DevicePairing;
use App\Models\Dryer;
use App\Models\DryerDetail;
use App\Models\MoistureDetail;
use App\Models\MoistureDetailPackage;
use App\Models\MoistureRawSample;
use App\Models\GrainTemperatureDetail;
use App\Models\RoomTemperatureDetail;
use App\Models\InletTemperatureDetail;
use App\Models\InletHumidityDetail;
use App\Models\AgitatorDetail;
use App\Models\AgitatorStatusDetail;
use App\Models\BlowerDetail;
use App\Models\AirFlowDetail;
use App\Models\AgitatorThreshold;
use App\Models\BlowerThreshold;
use App\Models\AgitatorThresholdCalibration;
use App\Models\BlowerThresholdCalibration;
use App\Models\IotPartner;
use App\Models\RoomHumidityDetail;
use App\Models\DryerDetailEstimation;
use App\Events\DryerDataEvent;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class SensorDataService
{
    protected $deviceStatusService;
    private $lastBroadcastTime = [];
    private $broadcastThrottle = 1; // Throttle dalam detik

    public function __construct(DeviceStatusService $deviceStatusService)
    {
        $this->deviceStatusService = $deviceStatusService;
    }

    protected function shouldBroadcast($dryerId, $type)
    {
        $key = $dryerId . '_' . $type;
        $now = microtime(true);
        
        if (!isset($this->lastBroadcastTime[$key])) {
            $this->lastBroadcastTime[$key] = $now;
            return true;
        }
        
        if (($now - $this->lastBroadcastTime[$key]) >= $this->broadcastThrottle) {
            $this->lastBroadcastTime[$key] = $now;
            return true;
        }
        
        return false;
    }

    protected function broadcastToDryer($dryerId, $clientId, $type, $data)
    {
        if (!$this->shouldBroadcast($dryerId, $type)) {
            return;
        }

        try {
            broadcast(new DryerDataEvent($type, $data, $dryerId, $clientId));
            Log::debug('Broadcast sent to dryer', ['dryer_id' => $dryerId, 'type' => $type]);
        } catch (\Exception $e) {
            Log::error('Broadcast failed: ' . $e->getMessage());
        }
    }

    protected function evaluateThreshold(?float $value, $thresholdModel): bool
    {
        $opType = $thresholdModel?->operatorType ?? $thresholdModel?->operationType ?? null;

        if ($value === null || !$thresholdModel || !$opType) {
            return $value !== null && $value > 0;
        }

        $thresholdVal = (float) ($thresholdModel->current_offset ?? $thresholdModel->threshold_value ?? 0);
        $symbol = html_entity_decode(trim($opType->symbol));

        return match ($symbol) {
            '>', '&gt;' => $value > $thresholdVal,
            '<', '&lt;' => $value < $thresholdVal,
            '>=', '&gt;=' => $value >= $thresholdVal,
            '<=', '&lt;=' => $value <= $thresholdVal,
            '=', '==' => $value == $thresholdVal,
            '!=' => $value != $thresholdVal,
            default => $value > 0,
        };
    }

    public function processSensorData(
        string $iotTypeName,
        string $iotDeviceId,
        string $iotPartnerId,
        string $devicePairingId,
        array $data
    ) {
        try {
            $date = $data['date'] ?? Carbon::now()->format('Y-m-d');
            $rawTime = $data['time'] ?? Carbon::now()->format('H:i:s');
            $time = $this->roundTimeTo5Seconds($rawTime);
            
            $this->deviceStatusService->processSensorDataForStatus($iotPartnerId, $data);

            $devicePairing = DevicePairing::with(['bedDryer.activeDryer', 'bedDryer.warehouse.address'])
                ->where('id', $devicePairingId)
                ->first();

            if (!$devicePairing) {
                Log::warning('Device pairing not found', ['device_pairing_id' => $devicePairingId]);
                return;
            }

            $bedDryer = $devicePairing->bedDryer;
            $activeDryer = $bedDryer?->activeDryer;

            // Simpan paket raw ADC (jika dikirim ESP32) meskipun sesi dryer belum aktif,
            // agar kalibrasi PRE Dry sebelum pengeringan selalu memiliki Median ADC terbaru.
            $moisturePackage = null;
            if (in_array($iotTypeName, ['spr', 'Spr', 'Sensor All-in-One'], true)) {
                $moisturePackage = $this->saveMoistureAdcPackage(
                    (int) $devicePairing->id,
                    $activeDryer?->id,
                    $data,
                    $date,
                    $time
                );
            }

            if (!$activeDryer) {
                return;
            }

            // High priority: Jika status pengeringan masih pending, ubah menjadi on going saat sensor data pertama kali masuk
            if ($activeDryer->status === Dryer::STATUS_PENDING) {
                $activeDryer->update(['status' => Dryer::STATUS_ONGOING]);
            }

            // Simpan data raw sensor dengan LOCK untuk mencegah duplicate
            $this->saveRawSensorData(
                $devicePairing->id,
                $iotPartnerId,
                $iotTypeName,
                $data,
                $date,
                $time,
                $moisturePackage
            );

            // Update dryer_detail dengan LOCK
            $this->updateDryerDetail($activeDryer, $bedDryer, $date, $time);

        } catch (\Exception $e) {
            Log::error('Error processing sensor data', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
        }
    }

    protected function saveMoistureAdcPackage(
        int $devicePairingId,
        ?int $dryerId,
        array $data,
        string $date,
        string $time
    ): ?MoistureDetailPackage {
        $medianAdcRaw = $data['median_adc'] ?? $data['package_median_adc'] ?? null;
        $hasSortedMedians = isset($data['sorted_medians']) && is_array($data['sorted_medians']);
        $hasRawSamples = isset($data['raw_samples']) && is_array($data['raw_samples']);

        if (($medianAdcRaw === null || !is_numeric($medianAdcRaw)) && !$hasSortedMedians && !$hasRawSamples) {
            return null;
        }

        $calcService = app(MoistureExponentialCalibrationService::class);
        $serverTime = Carbon::now()->format('H:i:s');

        $sortedAdcList = [];
        $espPackageTime = $data['time'] ?? $time;

        if ($hasSortedMedians) {
            if (isset($data['sorted_medians']['sorted_adc']) && is_array($data['sorted_medians']['sorted_adc'])) {
                $sortedAdcList = $data['sorted_medians']['sorted_adc'];
                $espPackageTime = $data['sorted_medians']['time'] ?? $espPackageTime;
            } elseif (array_is_list($data['sorted_medians'])) {
                $sortedAdcList = $data['sorted_medians'];
            }
        }

        $packageMedianAdc = is_numeric($medianAdcRaw)
            ? round((float) $medianAdcRaw, 2)
            : $calcService->calculateMedian($sortedAdcList);

        if ($packageMedianAdc === null) {
            return null;
        }

        return DB::transaction(function () use (
            $devicePairingId,
            $dryerId,
            $date,
            $serverTime,
            $sortedAdcList,
            $espPackageTime,
            $packageMedianAdc,
            $hasRawSamples,
            $data,
            $calcService
        ): MoistureDetailPackage {
            $package = MoistureDetailPackage::create([
                'device_pairing_id' => $devicePairingId,
                'dryer_id' => $dryerId,
                'date' => $date,
                'time' => $serverTime,
                'sorted_medians' => [
                    'sorted_adc' => array_values($sortedAdcList),
                    'time' => (string) $espPackageTime,
                ],
                'package_median_adc' => $packageMedianAdc,
            ]);

            if ($hasRawSamples) {
                foreach ($data['raw_samples'] as $sampleBlock) {
                    if (!is_array($sampleBlock)) {
                        continue;
                    }

                    $adcValues = isset($sampleBlock['adc']) && is_array($sampleBlock['adc'])
                        ? $sampleBlock['adc']
                        : (array_is_list($sampleBlock) ? $sampleBlock : []);

                    if (empty($adcValues)) {
                        continue;
                    }

                    $espSampleTime = isset($sampleBlock['time']) ? (string) $sampleBlock['time'] : (string) $espPackageTime;
                    $validCount = 0;

                    foreach ($adcValues as $val) {
                        if ($val !== null && is_numeric($val) && (float) $val >= 0) {
                            $validCount++;
                        }
                    }

                    $sampleMedian = isset($sampleBlock['median']) && is_numeric($sampleBlock['median'])
                        ? round((float) $sampleBlock['median'], 2)
                        : $calcService->calculateMedian($adcValues);

                    MoistureRawSample::create([
                        'moisture_detail_package_id' => $package->id,
                        'device_pairing_id' => $devicePairingId,
                        'date' => $date,
                        'time' => $serverTime,
                        'raw_adc_samples' => [
                            'adc' => array_values($adcValues),
                            'time' => $espSampleTime,
                        ],
                        'adc_median' => $sampleMedian,
                        'valid_sample_count' => $validCount,
                    ]);
                }
            }

            return $package;
        });
    }

    protected function saveRawSensorData(
        $devicePairingId,
        $iotPartnerId,
        $iotTypeName,
        $data,
        $date,
        $time,
        ?MoistureDetailPackage $moisturePackage = null
    ) {
        // Gunakan DB transaction untuk konsistensi
        DB::transaction(function () use ($devicePairingId, $iotPartnerId, $iotTypeName, $data, $date, $time, $moisturePackage) {
            // For Spr / Sensor All-in-One - GUNAKAN UPSERT dengan lock
            if (in_array($iotTypeName, ['spr', 'Spr', 'Sensor All-in-One'])) {
                $moistureVal = (isset($data['moisture']) && is_numeric($data['moisture']) && (float)$data['moisture'] > 0)
                    ? (float) $data['moisture']
                    : null;

                $moisturePayload = ['moisture_value' => $moistureVal];
                if ($moisturePackage !== null) {
                    $moisturePayload['moisture_detail_package_id'] = $moisturePackage->id;
                    $moisturePayload['median_adc'] = $moisturePackage->package_median_adc;
                } elseif (isset($data['median_adc']) && is_numeric($data['median_adc'])) {
                    $moisturePayload['median_adc'] = round((float) $data['median_adc'], 2);
                }

                MoistureDetail::updateOrCreate(
                    [
                        'device_pairing_id' => $devicePairingId,
                        'date' => $date,
                        'time' => $time
                    ],
                    $moisturePayload
                );

                $grainTempVal = (isset($data['grain_temperature']) && is_numeric($data['grain_temperature']) && (float)$data['grain_temperature'] > 0)
                    ? (float) $data['grain_temperature']
                    : null;

                GrainTemperatureDetail::updateOrCreate(
                    [
                        'device_pairing_id' => $devicePairingId,
                        'date' => $date,
                        'time' => $time
                    ],
                    ['grain_temperature_value' => $grainTempVal]
                );

                $roomTempVal = (isset($data['room_temperature']) && is_numeric($data['room_temperature']) && (float)$data['room_temperature'] > 0)
                    ? (float) $data['room_temperature']
                    : null;

                RoomTemperatureDetail::updateOrCreate(
                    [
                        'device_pairing_id' => $devicePairingId,
                        'date' => $date,
                        'time' => $time
                    ],
                    ['room_temperature_value' => $roomTempVal]
                );

                $roomHumidityValRaw = $data['room_humidity'] ?? $data['humidity'] ?? null;
                $roomHumidityVal = ($roomHumidityValRaw !== null && is_numeric($roomHumidityValRaw) && (float)$roomHumidityValRaw > 0)
                    ? (float) $roomHumidityValRaw
                    : null;

                RoomHumidityDetail::updateOrCreate(
                    [
                        'device_pairing_id' => $devicePairingId,
                        'date' => $date,
                        'time' => $time
                    ],
                    ['room_humidity_value' => $roomHumidityVal]
                );
            }

            // For Spha / Burner
            if (in_array($iotTypeName, ['spha', 'Spha', 'burner', 'Burner'])) {
                $inletTempRaw = $data['inlet_temperature'] ?? null;
                $inletTemp = ($inletTempRaw !== null && is_numeric($inletTempRaw) && (float)$inletTempRaw > 0)
                    ? (float) $inletTempRaw
                    : null;

                InletTemperatureDetail::updateOrCreate(
                    [
                        'device_pairing_id' => $devicePairingId,
                        'date' => $date,
                        'time' => $time
                    ],
                    ['inlet_temperature_value' => $inletTemp]
                );

                $inletHumidityRaw = $data['inlet_humidity'] ?? $data['inlet_humidity_value'] ?? null;
                $inletHumidity = ($inletHumidityRaw !== null && is_numeric($inletHumidityRaw) && (float)$inletHumidityRaw > 0)
                    ? (float) $inletHumidityRaw
                    : null;

                InletHumidityDetail::updateOrCreate(
                    [
                        'device_pairing_id' => $devicePairingId,
                        'date' => $date,
                        'time' => $time
                    ],
                    ['inlet_humidity_value' => $inletHumidity]
                );

                // Process Agitator: agitator_value & agitator_status
                $agitatorVal = null;
                if (isset($data['agitator_value']) && is_numeric($data['agitator_value'])) {
                    $agitatorVal = (float) $data['agitator_value'];
                } elseif (isset($data['agitator']) && is_numeric($data['agitator'])) {
                    $agitatorVal = (float) $data['agitator'];
                }

                $agitatorStatus = null;
                if ($agitatorVal !== null) {
                    $agitatorCalibration = AgitatorThresholdCalibration::where('iot_partner_id', $iotPartnerId)
                        ->with('operatorType')
                        ->latest()
                        ->first();
                    if ($agitatorCalibration && $agitatorCalibration->operatorType) {
                        $agitatorStatus = $this->evaluateThreshold($agitatorVal, $agitatorCalibration);
                    } else {
                        $agitatorThreshold = AgitatorThreshold::with('operationType')->first();
                        $agitatorStatus = $this->evaluateThreshold($agitatorVal, $agitatorThreshold);
                    }
                } elseif (isset($data['agitator_status'])) {
                    $agitatorStatus = $this->parseAgitatorStatus($data['agitator_status']);
                }

                AgitatorDetail::updateOrCreate(
                    [
                        'device_pairing_id' => $devicePairingId,
                        'date' => $date,
                        'time' => $time
                    ],
                    [
                        'agitator_value' => $agitatorVal,
                        'agitator_status' => $agitatorStatus ?? false
                    ]
                );

                // Process Blower: blower_value & blower_status
                $blowerVal = null;
                if (isset($data['blower_value']) && is_numeric($data['blower_value'])) {
                    $blowerVal = (float) $data['blower_value'];
                } elseif (isset($data['blower']) && is_numeric($data['blower'])) {
                    $blowerVal = (float) $data['blower'];
                }

                $blowerStatus = null;
                if ($blowerVal !== null) {
                    $blowerCalibration = BlowerThresholdCalibration::where('iot_partner_id', $iotPartnerId)
                        ->with('operatorType')
                        ->latest()
                        ->first();
                    if ($blowerCalibration && $blowerCalibration->operatorType) {
                        $blowerStatus = $this->evaluateThreshold($blowerVal, $blowerCalibration);
                    } else {
                        $blowerThreshold = BlowerThreshold::with('operationType')->first();
                        $blowerStatus = $this->evaluateThreshold($blowerVal, $blowerThreshold);
                    }
                } elseif (isset($data['blower_status'])) {
                    $blowerStatus = $this->parseAgitatorStatus($data['blower_status']);
                }

                BlowerDetail::updateOrCreate(
                    [
                        'device_pairing_id' => $devicePairingId,
                        'date' => $date,
                        'time' => $time
                    ],
                    [
                        'blower_value' => $blowerVal,
                        'blower_status' => $blowerStatus ?? false
                    ]
                );

                // Process Air Flow: air_flow_value
                $airFlowVal = null;
                if (isset($data['air_flow_value']) && is_numeric($data['air_flow_value'])) {
                    $airFlowVal = (float) $data['air_flow_value'];
                } elseif (isset($data['air_flow']) && is_numeric($data['air_flow'])) {
                    $airFlowVal = (float) $data['air_flow'];
                } elseif (isset($data['air_flow_speed']) && is_numeric($data['air_flow_speed'])) {
                    $airFlowVal = (float) $data['air_flow_speed'];
                }

                AirFlowDetail::updateOrCreate(
                    [
                        'device_pairing_id' => $devicePairingId,
                        'date' => $date,
                        'time' => $time
                    ],
                    [
                        'air_flow_value' => ($airFlowVal !== null && $airFlowVal > 0) ? $airFlowVal : null
                    ]
                );
            }
        });
    }

    protected function updateDryerDetail(Dryer $dryer, $bedDryer, string $date, string $time)
    {
        try {
            // Gunakan lock untuk mencegah race condition
            DB::transaction(function () use ($dryer, $bedDryer, $date, $time) {
                $devicePairings = $bedDryer->activeDevicePairings()
                    ->with(['iotPartner.iotDevice.iotType', 'iotPartner.devicePairing'])
                    ->get();

                if ($devicePairings->isEmpty()) return;

                $sprPairings = $devicePairings->filter(function($pairing) {
                    $iotTypeName = $pairing->iotPartner?->iotDevice?->iotType?->name ?? '';
                    return in_array($iotTypeName, ['spr', 'Spr', 'Sensor All-in-One']);
                });

                $burnerPairings = $devicePairings->filter(function($pairing) {
                    $iotTypeName = $pairing->iotPartner?->iotDevice?->iotType?->name ?? '';
                    return in_array($iotTypeName, ['spha', 'Spha', 'burner', 'Burner']);
                });

                $averages = $this->calculateAveragesForTimestamp($sprPairings, $date, $time);
                $burnerData = $this->getBurnerDataForTimestamp($burnerPairings, $date, $time);

                // GUNAKAN updateOrCreate UNTUK MENCEGAH DUPLICATE
                $dryerDetail = DryerDetail::updateOrCreate(
                    [
                        'dryer_id' => $dryer->id,
                        'date' => $date,
                        'time' => $time
                    ],
                    [
                        'inlet_temperature_avg' => $burnerData['inlet_temperature'] ?? null,
                        'inlet_humidity_avg' => $burnerData['inlet_humidity'] ?? null,
                        'or_agitator_status' => $burnerData['or_agitator_status'] ?? false,
                        'or_blower_status' => $burnerData['or_blower_status'] ?? false,
                        'air_flow_avg' => $burnerData['air_flow_avg'] ?? null,
                        'moisture_avg' => $averages['moisture'],
                        'grain_temperature_avg' => $averages['grain_temperature'],
                        'room_temperature_avg' => $averages['room_temperature'],
                        'room_humidity_avg' => $averages['room_humidity'],
                    ]
                );

                // Update duration secara async (tidak blocking)
                $this->updateDryerDuration($dryer);

                // Record dryer detail estimation per 1 minute
                $this->recordDryerDetailEstimation($dryer, $dryerDetail, $date, $time);

                $clientId = $bedDryer->warehouse->address->client_id ?? null;

                if ($clientId && $dryerDetail) {
                    // Broadcast hanya jika ada perubahan signifikan
                    $this->broadcastToDryer($dryer->id, $clientId, 'new_data_point', [
                        'date' => $this->formatDate($date),
                        'time' => $this->formatTime($time),
                        'moisture_avg' => $dryerDetail->moisture_avg,
                        'inlet_temperature_avg' => $dryerDetail->inlet_temperature_avg,
                        'inlet_humidity_avg' => $dryerDetail->inlet_humidity_avg,
                        'grain_temperature_avg' => $dryerDetail->grain_temperature_avg,
                        'room_temperature_avg' => $dryerDetail->room_temperature_avg,
                        'room_humidity_avg' => $dryerDetail->room_humidity_avg,
                        'or_agitator_status' => $dryerDetail->or_agitator_status,
                        'or_blower_status' => $dryerDetail->or_blower_status,
                        'air_flow_avg' => $dryerDetail->air_flow_avg,
                        'agitator_status_avg' => $dryerDetail->or_agitator_status, // for backward compatibility
                        'duration' => $dryerDetail->duration,
                    ]);

                    // Broadcast device sensors dengan throttle
                    $this->broadcastDeviceSensors($dryer, $devicePairings, $date, $time, $clientId);
                    $this->broadcastAgitatorStats($dryer, $clientId);
                }

                // Cek moisture threshold
                if ($averages['moisture'] !== null && $averages['moisture'] <= 5) {
                    $this->completeDryer($dryer);
                    if ($clientId) {
                        $this->broadcastToDryer($dryer->id, $clientId, 'dryer_completed', [
                            'message' => 'Target moisture (5%) reached! Drying process completed.',
                            'moisture' => $averages['moisture']
                        ]);
                    }
                }
            });
        } catch (\Exception $e) {
            Log::error('Error updating dryer detail', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
        }
    }

    protected function parseAgitatorStatus($value): bool
    {
        if (is_bool($value)) return $value;
        if (is_string($value)) {
            $lowerValue = strtolower($value);
            return in_array($lowerValue, ['true', '1', 'on', 'jalan', 'active', 'yes']);
        }
        if (is_numeric($value)) return (bool) $value;
        return false;
    }


    /**
     * Helper to retrieve sensor detail record by device_pairing_id with fallback to latest timestamp
     */
    protected function getLatestSensorRecord(string $modelClass, int $devicePairingId, string $date, string $time)
    {
        $exact = $modelClass::where('device_pairing_id', $devicePairingId)
            ->where('date', $date)
            ->where('time', $time)
            ->first();

        if ($exact) {
            return $exact;
        }

        return $modelClass::where('device_pairing_id', $devicePairingId)
            ->where('date', $date)
            ->where('time', '<=', $time)
            ->latest('time')
            ->first();
    }

    protected function broadcastDeviceSensors(Dryer $dryer, $devicePairings, string $date, string $time, int $clientId)
    {
        $deviceSensorData = [];
        
        foreach ($devicePairings as $pairing) {
            $iotTypeName = $pairing->iotPartner->iotDevice->iotType->name ?? '';
            $deviceId = $pairing->id;
            $devicePairingId = $pairing->iotPartner?->devicePairing?->id ?? $pairing->id;
            
            if (in_array($iotTypeName, ['spr', 'Spr', 'Sensor All-in-One'])) {
                $moisture = $this->getLatestSensorRecord(MoistureDetail::class, $devicePairingId, $date, $time);
                $grainTemp = $this->getLatestSensorRecord(GrainTemperatureDetail::class, $devicePairingId, $date, $time);
                $roomTemp = $this->getLatestSensorRecord(RoomTemperatureDetail::class, $devicePairingId, $date, $time);
                $roomHumidity = $this->getLatestSensorRecord(RoomHumidityDetail::class, $devicePairingId, $date, $time);
                
                $dataArr = [
                    'moisture' => $moisture?->moisture_value,
                    'grain_temperature' => $grainTemp?->grain_temperature_value,
                    'room_temperature' => $roomTemp?->room_temperature_value,
                    'room_humidity' => $roomHumidity?->room_humidity_value,
                ];
                $deviceSensorData[$deviceId] = $dataArr;
                if ($pairing->iot_partner_id) {
                    $deviceSensorData[$pairing->iot_partner_id] = $dataArr;
                }
                if ($pairing->iotPartner?->iot_device_id) {
                    $deviceSensorData[$pairing->iotPartner->iot_device_id] = $dataArr;
                }
            } elseif (in_array($iotTypeName, ['spha', 'Spha', 'burner', 'Burner'])) {
                $burnerTemp = $this->getLatestSensorRecord(InletTemperatureDetail::class, $devicePairingId, $date, $time);
                $inletHumidity = $this->getLatestSensorRecord(InletHumidityDetail::class, $devicePairingId, $date, $time);
                $agitator = $this->getLatestSensorRecord(AgitatorDetail::class, $devicePairingId, $date, $time);
                $blower = $this->getLatestSensorRecord(BlowerDetail::class, $devicePairingId, $date, $time);
                $airFlow = $this->getLatestSensorRecord(AirFlowDetail::class, $devicePairingId, $date, $time);
                
                $dataArr = [
                    'inlet_temperature' => $burnerTemp?->inlet_temperature_value,
                    'inlet_humidity' => $inletHumidity?->inlet_humidity_value,
                    'agitator_value' => $agitator?->agitator_value,
                    'agitator_status' => $agitator?->agitator_status,
                    'blower_value' => $blower?->blower_value,
                    'blower_status' => $blower?->blower_status,
                    'air_flow_value' => $airFlow?->air_flow_value,
                ];
                $deviceSensorData[$deviceId] = $dataArr;
                if ($pairing->iot_partner_id) {
                    $deviceSensorData[$pairing->iot_partner_id] = $dataArr;
                }
                if ($pairing->iotPartner?->iot_device_id) {
                    $deviceSensorData[$pairing->iotPartner->iot_device_id] = $dataArr;
                }
            }
        }
        
        if (!empty($deviceSensorData)) {
            $this->broadcastToDryer($dryer->id, $clientId, 'device_sensors', $deviceSensorData);
        }
    }

    public function broadcastAgitatorStats(Dryer $dryer, int $clientId)
    {
        $stats = $this->getRealtimeAgitatorStats($dryer);
        $this->broadcastToDryer($dryer->id, $clientId, 'agitator_stats', $stats);
    }

    protected function getRealtimeAgitatorStats(Dryer $dryer): array
    {
        $oneHourAgo = Carbon::now()->subHour();
        
        $startDate = $dryer->start_date;
        $startTime = $dryer->start_time;
        
        $dryerStartDateTime = null;
        if ($startDate instanceof \Carbon\Carbon) {
            $dryerStartDateTime = \Carbon\Carbon::parse(
                $startDate->format('Y-m-d') . ' ' .
                ($startTime instanceof \Carbon\Carbon ? $startTime->format('H:i:s') : $startTime)
            );
        } else {
            $dryerStartDateTime = \Carbon\Carbon::parse($startDate . ' ' . $startTime);
        }
        
        $timeWindowStart = $dryerStartDateTime->gt($oneHourAgo) ? $dryerStartDateTime : $oneHourAgo;
        $startDateStr = $timeWindowStart->format('Y-m-d');
        $startTimeStr = $timeWindowStart->format('H:i:s');
        
        $details = DryerDetail::where('dryer_id', $dryer->id)
            ->where(function($q) use ($startDateStr, $startTimeStr) {
                $q->where('date', '>', $startDateStr)
                  ->orWhere(function($subq) use ($startDateStr, $startTimeStr) {
                      $subq->where('date', $startDateStr)->where('time', '>=', $startTimeStr);
                  });
            })
            ->get();
            
        $totalRecords = $details->count();
        
        $agitatorOnCount = $details->where('or_agitator_status', true)->count();
        $agitatorOffCount = $totalRecords - $agitatorOnCount;
        $agitatorPercentage = $totalRecords > 0 ? round(($agitatorOnCount / $totalRecords) * 100, 2) : 0;
        
        $blowerOnCount = $details->where('or_blower_status', true)->count();
        $blowerOffCount = $totalRecords - $blowerOnCount;
        $blowerPercentage = $totalRecords > 0 ? round(($blowerOnCount / $totalRecords) * 100, 2) : 0;
        
        return [
            'total_records' => $totalRecords,
            'on_count' => $agitatorOnCount,
            'off_count' => $agitatorOffCount,
            'on_percentage' => $agitatorPercentage,
            'time_window_start' => $timeWindowStart->format('H:i:s'),
            'time_window_end' => now()->format('H:i:s'),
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

    protected function formatDate($date)
    {
        if ($date instanceof \Carbon\Carbon) return $date->format('Y-m-d');
        if (is_string($date)) {
            try {
                return \Carbon\Carbon::parse($date)->format('Y-m-d');
            } catch (\Exception $e) {
                return $date;
            }
        }
        return $date;
    }

    public function roundTimeTo5Seconds(string $time): string
    {
        $cleaned = preg_replace('/\.[0-9]+.*/', '', trim($time));
        try {
            $c = Carbon::parse($cleaned);
            $sec = (int) $c->second;
            $roundedSec = (int) (floor($sec / 5) * 5);
            return $c->second($roundedSec)->format('H:i:s');
        } catch (\Throwable $e) {
            $sec = (int) date('s');
            $roundedSec = (int) (floor($sec / 5) * 5);
            return Carbon::now()->second($roundedSec)->format('H:i:s');
        }
    }

    protected function formatTime($time)
    {
        if ($time instanceof \Carbon\Carbon) {
            $sec = (int) $time->second;
            return $time->second((int)(floor($sec / 5) * 5))->format('H:i:s');
        }
        if (is_string($time)) {
            if (strpos($time, ' ') !== false) {
                $parts = explode(' ', $time);
                $time = end($parts);
            }
            return $this->roundTimeTo5Seconds($time);
        }
        return $time;
    }

    protected function updateDryerDuration(Dryer $dryer)
    {
        try {
            $startTime = Carbon::parse($dryer->start_date->format('Y-m-d') . ' ' . $dryer->start_time->format('H:i:s'));
            
            $details = $dryer->dryerDetails()->orderBy('date', 'asc')->orderBy('time', 'asc')->get();
            
            foreach ($details as $detail) {
                $recordTime = Carbon::parse($detail->date->format('Y-m-d') . ' ' . $detail->time->format('H:i:s'));
                $duration = $startTime->diffInSeconds($recordTime);
                $detail->update(['duration' => $duration]);
            }
        } catch (\Exception $e) {
            Log::error("Error updating duration: " . $e->getMessage());
        }
    }

    protected function calculateAveragesForTimestamp($sprPairings, string $date, string $time)
    {
        $moistureValues = [];
        $grainTemperatureValues = [];
        $roomTemperatureValues = [];
        $roomHumidityValues = [];
        
        foreach ($sprPairings as $pairing) {
            $devicePairingId = $pairing->iotPartner?->devicePairing?->id ?? $pairing->id;
            
            $moisture = $this->getLatestSensorRecord(MoistureDetail::class, $devicePairingId, $date, $time);
            if ($moisture && $moisture->moisture_value > 0) {
                $moistureValues[] = (float) $moisture->moisture_value;
            }
            
            $grainTemp = $this->getLatestSensorRecord(GrainTemperatureDetail::class, $devicePairingId, $date, $time);
            if ($grainTemp && $grainTemp->grain_temperature_value > 0) {
                $grainTemperatureValues[] = (float) $grainTemp->grain_temperature_value;
            }
            
            $roomTemp = $this->getLatestSensorRecord(RoomTemperatureDetail::class, $devicePairingId, $date, $time);
            if ($roomTemp && $roomTemp->room_temperature_value > 0) {
                $roomTemperatureValues[] = (float) $roomTemp->room_temperature_value;
            }
            
            $roomHumidity = $this->getLatestSensorRecord(RoomHumidityDetail::class, $devicePairingId, $date, $time);
            if ($roomHumidity && $roomHumidity->room_humidity_value > 0) {
                $roomHumidityValues[] = (float) $roomHumidity->room_humidity_value;
            }
        }
        
        return [
            'moisture' => !empty($moistureValues) ? round(array_sum($moistureValues) / count($moistureValues), 2) : null,
            'grain_temperature' => !empty($grainTemperatureValues) ? round(array_sum($grainTemperatureValues) / count($grainTemperatureValues), 2) : null,
            'room_temperature' => !empty($roomTemperatureValues) ? round(array_sum($roomTemperatureValues) / count($roomTemperatureValues), 2) : null,
            'room_humidity' => !empty($roomHumidityValues) ? round(array_sum($roomHumidityValues) / count($roomHumidityValues), 2) : null,
        ];
    }

    protected function getBurnerDataForTimestamp($burnerPairings, string $date, string $time)
    {
        $burnerTemperatures = [];
        $inletHumidities = [];
        $agitatorStatuses = [];
        $blowerStatuses = [];
        $airFlowValues = [];
        
        foreach ($burnerPairings as $pairing) {
            $devicePairingId = $pairing->iotPartner?->devicePairing?->id ?? $pairing->id;

            $burnerTemp = $this->getLatestSensorRecord(InletTemperatureDetail::class, $devicePairingId, $date, $time);
            if ($burnerTemp && $burnerTemp->inlet_temperature_value !== null && $burnerTemp->inlet_temperature_value > 0) {
                $burnerTemperatures[] = (float) $burnerTemp->inlet_temperature_value;
            }

            $inletHum = $this->getLatestSensorRecord(InletHumidityDetail::class, $devicePairingId, $date, $time);
            if ($inletHum && $inletHum->inlet_humidity_value !== null && $inletHum->inlet_humidity_value > 0) {
                $inletHumidities[] = (float) $inletHum->inlet_humidity_value;
            }
            
            $agitator = $this->getLatestSensorRecord(AgitatorDetail::class, $devicePairingId, $date, $time);
            if ($agitator && $agitator->agitator_status !== null) {
                $agitatorStatuses[] = (bool) $agitator->agitator_status;
            }

            $blower = $this->getLatestSensorRecord(BlowerDetail::class, $devicePairingId, $date, $time);
            if ($blower && $blower->blower_status !== null) {
                $blowerStatuses[] = (bool) $blower->blower_status;
            }

            $airFlow = $this->getLatestSensorRecord(AirFlowDetail::class, $devicePairingId, $date, $time);
            if ($airFlow && $airFlow->air_flow_value !== null && $airFlow->air_flow_value > 0) {
                $airFlowValues[] = (float) $airFlow->air_flow_value;
            }
        }
        
        $avgBurnerTemp = !empty($burnerTemperatures) ? round(array_sum($burnerTemperatures) / count($burnerTemperatures), 2) : null;
        $avgInletHumidity = !empty($inletHumidities) ? round(array_sum($inletHumidities) / count($inletHumidities), 2) : null;
        $orAgitatorStatus = !empty($agitatorStatuses) ? in_array(true, $agitatorStatuses, true) : false;
        $orBlowerStatus = !empty($blowerStatuses) ? in_array(true, $blowerStatuses, true) : false;
        $avgAirFlow = !empty($airFlowValues) ? round(array_sum($airFlowValues) / count($airFlowValues), 2) : null;
        
        return [
            'inlet_temperature' => $avgBurnerTemp,
            'inlet_humidity' => $avgInletHumidity,
            'or_agitator_status' => $orAgitatorStatus,
            'or_blower_status' => $orBlowerStatus,
            'air_flow_avg' => $avgAirFlow,
            'agitator_status' => $orAgitatorStatus
        ];
    }

    protected function completeDryer(Dryer $dryer)
    {
        $now = Carbon::now();
        
        $duration = null;
        if ($dryer->start_date && $dryer->start_time) {
            $start = Carbon::parse($dryer->start_date->format('Y-m-d') . ' ' . $dryer->start_time->format('H:i:s'));
            $duration = (int) round($start->diffInMinutes($now));
        }
        
        $status = $dryer->final_weight !== null ? Dryer::STATUS_COMPLETE : Dryer::STATUS_ON_FINALIZATION;

        $dryer->update([
            'status' => $status,
            'end_date' => $now->format('Y-m-d'),
            'end_time' => $now->format('H:i:s'),
            'actual_duration' => $duration
        ]);
        
        Log::info("Dryer finished automatically (target moisture reached)", [
            'dryer_id' => $dryer->id,
            'status' => $status,
            'duration' => $duration
        ]);
    }

    protected function recordDryerDetailEstimation(Dryer $dryer, DryerDetail $dryerDetail, string $date, string $time)
    {
        try {
            $lastEstimation = DryerDetailEstimation::where('dryer_id', $dryer->id)
                ->latest('id')
                ->first();

            if (!$lastEstimation) {
                // Initial data point at start of drying process
                DryerDetailEstimation::create([
                    'dryer_id' => $dryer->id,
                    'dryer_detail_id' => $dryerDetail->id,
                    'estimated_duration' => null,
                ]);
                return;
            }

            // Don't duplicate if already recorded for this exact detail record
            if ($lastEstimation->dryer_detail_id == $dryerDetail->id) {
                return;
            }

            // Check time difference with the last estimation's dryerDetail
            $lastDetail = $lastEstimation->dryerDetail;
            if (!$lastDetail) {
                return;
            }

            $currentTimestamp = Carbon::parse($date . ' ' . $time);
            $lastTimeString = $lastDetail->time instanceof \DateTimeInterface
                ? $lastDetail->time->format('H:i:s')
                : (string) $lastDetail->time;
            $lastDateString = $lastDetail->date instanceof \DateTimeInterface
                ? $lastDetail->date->format('Y-m-d')
                : (string) $lastDetail->date;

            $lastTimestamp = Carbon::parse($lastDateString . ' ' . $lastTimeString);

            $diffInSeconds = $lastTimestamp->diffInSeconds($currentTimestamp);

            // Record estimation every 60 seconds (1 minute interval)
            if ($diffInSeconds >= 60) {
                DryerDetailEstimation::create([
                    'dryer_id' => $dryer->id,
                    'dryer_detail_id' => $dryerDetail->id,
                    'estimated_duration' => null,
                ]);
            }
        } catch (\Exception $e) {
            Log::error("Error recording dryer detail estimation: " . $e->getMessage());
        }
    }
}