<?php

namespace App\Services;

use App\Models\Dryer;
use App\Models\IotPartner;
use App\Models\MoistureCalibrationDefault;
use App\Models\MoistureCalibrationRequest;
use App\Models\MoistureDetail;
use App\Models\MoistureSensorCalibration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class MoistureTwoPointCalibrationService
{
    public const CACHE_KEY_PREFIX = 'spr:latest_telemetry:';

    public const MIN_ADC_DELTA = 30.0;

    public const MIN_VALID_SLOPE = -0.25;

    public const EMA_ALPHA = 0.30;

    public function __construct(
        protected MoistureCalibrationMqttService $mqttCalibrationService
    ) {}

    /**
     * Cache the latest SPR moisture telemetry so pre-drying calibration can read ADC_awal
     * even before an active dryer session starts recording to moisture_details.
     *
     * @param  array<string, mixed>  $data
     */
    public static function cacheLatestTelemetry(string|int $iotPartnerId, string $iotTypeName, array $data): void
    {
        $normalizedType = strtolower(trim($iotTypeName));
        if (! in_array($normalizedType, ['spr', 'sensor all-in-one', 'sensor kadar air', 'allinone', 'all-in-one'], true)) {
            return;
        }

        if (! isset($data['adc_raw']) && ! isset($data['moisture_raw']) && ! isset($data['moisture'])) {
            return;
        }

        Cache::put(
            self::CACHE_KEY_PREFIX . $iotPartnerId,
            [
                'adc_raw' => isset($data['adc_raw']) && is_numeric($data['adc_raw']) ? (float) $data['adc_raw'] : null,
                'moisture_raw' => isset($data['moisture_raw']) && is_numeric($data['moisture_raw']) ? (float) $data['moisture_raw'] : null,
                'moisture' => isset($data['moisture']) && is_numeric($data['moisture']) ? (float) $data['moisture'] : null,
                'recorded_at' => now()->toIso8601String(),
            ],
            now()->addMinutes(10)
        );
    }

    /**
     * Get the calibration default record for a device, or initialize it with baseline values.
     */
    public function getOrCreateDefault(IotPartner $partner): MoistureCalibrationDefault
    {
        return MoistureCalibrationDefault::firstOrCreate(
            ['iot_partner_id' => $partner->id],
            [
                'hardware_dry_adc' => 2760.00,
                'hardware_wet_adc' => -1190.00,
                'default_wet_adc' => 1812.00,
                'default_wet_moisture' => 15.41,
                'default_dry_adc' => 2009.50,
                'default_dry_moisture' => 11.67,
                'default_slope' => -0.01892800,
                'default_intercept' => 49.7083,
                'calibration_batch_count' => 0,
            ]
        );
    }

    /**
     * Inverse mapping from raw percentage back to raw ADC using the firmware's DRY/WET constants.
     */
    public function percentToAdc(float $moistureRaw, float $hardwareDryAdc, float $hardwareWetAdc): float
    {
        return $hardwareDryAdc + ($moistureRaw / 100.0) * ($hardwareWetAdc - $hardwareDryAdc);
    }

    /**
     * Resolve the current ADC reading for an SPR device from cache, falling back to inverse mapping.
     */
    public function resolveCurrentAdc(IotPartner $partner, MoistureCalibrationDefault $default): ?float
    {
        $cached = Cache::get(self::CACHE_KEY_PREFIX . $partner->id);
        if (! is_array($cached)) {
            return null;
        }

        if (isset($cached['adc_raw']) && is_numeric($cached['adc_raw'])) {
            return (float) $cached['adc_raw'];
        }

        if (isset($cached['moisture_raw']) && is_numeric($cached['moisture_raw'])) {
            return $this->percentToAdc(
                (float) $cached['moisture_raw'],
                (float) $default->hardware_dry_adc,
                (float) $default->hardware_wet_adc
            );
        }

        return null;
    }

    /**
     * Calculate two-point linear calibration parameters (m, c) with safety guards.
     *
     * @return array{slope_m: float, intercept_c: float, used_fallback_slope: bool}
     */
    public function calculateLinearParameters(
        float $wetAdc,
        float $wetMoisture,
        float $dryAdc,
        float $dryMoisture,
        float $fallbackSlope
    ): array {
        $deltaAdc = $dryAdc - $wetAdc;
        $usedFallback = false;

        if (abs($deltaAdc) >= self::MIN_ADC_DELTA) {
            $slope = ($dryMoisture - $wetMoisture) / $deltaAdc;
        } else {
            $slope = $fallbackSlope;
            $usedFallback = true;
        }

        if ($slope >= 0.0 || $slope < self::MIN_VALID_SLOPE) {
            $slope = $fallbackSlope;
            $usedFallback = true;
        }

        $intercept = $wetMoisture - ($slope * $wetAdc);

        return [
            'slope_m' => round($slope, 8),
            'intercept_c' => round($intercept, 4),
            'used_fallback_slope' => $usedFallback,
        ];
    }

    /**
     * Convert linear calibration parameters (m, c) back to equivalent DRY_VALUE (0%) and WET_VALUE (100%).
     *
     * @return array{dry_value: float, wet_value: float}
     */
    public function toDryWetValues(float $slopeM, float $interceptC): array
    {
        if (abs($slopeM) < 1e-9) {
            return ['dry_value' => 2760.0, 'wet_value' => -1190.0];
        }

        return [
            'dry_value' => round(-$interceptC / $slopeM, 2),
            'wet_value' => round((100.0 - $interceptC) / $slopeM, 2),
        ];
    }

    /**
     * Parse the existing UI's `kalibrasi_jarak_jauh` payload (iot_partner_id[], lower[], upper[])
     * into per-partner average AR119 moisture and an overall batch average.
     *
     * @param  array<string, mixed>|null  $kalibrasiJarakJauh
     * @return array{per_partner: array<int, array{lower: float, upper: float, average: float}>, overall_average: ?float}
     */
    public function parseRemoteCalibrationInputs(?array $kalibrasiJarakJauh, ?float $fallbackMoistureAr = null): array
    {
        $perPartner = [];
        $allAverages = [];

        if (is_array($kalibrasiJarakJauh)) {
            $partnerIds = $kalibrasiJarakJauh['iot_partner_id'] ?? [];
            $lowers = $kalibrasiJarakJauh['lower'] ?? [];
            $uppers = $kalibrasiJarakJauh['upper'] ?? [];

            $count = max(count($lowers), count($uppers));
            for ($i = 0; $i < $count; $i++) {
                $lowerRaw = $lowers[$i] ?? null;
                $upperRaw = $uppers[$i] ?? null;

                $hasLower = $lowerRaw !== null && $lowerRaw !== '' && is_numeric($lowerRaw);
                $hasUpper = $upperRaw !== null && $upperRaw !== '' && is_numeric($upperRaw);

                if (! $hasLower && ! $hasUpper) {
                    continue;
                }

                $lower = $hasLower ? (float) $lowerRaw : (float) $upperRaw;
                $upper = $hasUpper ? (float) $upperRaw : (float) $lowerRaw;
                $avg = round(($lower + $upper) / 2.0, 2);

                $allAverages[] = $avg;

                $partnerIdRaw = $partnerIds[$i] ?? null;
                if ($partnerIdRaw !== null && $partnerIdRaw !== '' && is_numeric($partnerIdRaw)) {
                    $perPartner[(int) $partnerIdRaw] = [
                        'lower' => round($lower, 2),
                        'upper' => round($upper, 2),
                        'average' => $avg,
                    ];
                }
            }
        }

        $overallAverage = ! empty($allAverages)
            ? round(array_sum($allAverages) / count($allAverages), 2)
            : ($fallbackMoistureAr !== null ? round($fallbackMoistureAr, 2) : null);

        return [
            'per_partner' => $perPartner,
            'overall_average' => $overallAverage,
        ];
    }

    /**
     * Stage 1: Pre-drying calibration using operator AR119 initial moisture + default dry point.
     *
     * @param  array<int, array{lower: float, upper: float, average: float}>  $perPartnerMoisture
     * @return array<int, array{iot_partner_id: int, slope_m: float, intercept_c: float, request: ?MoistureCalibrationRequest}>
     */
    public function calibratePreDrying(
        Dryer $dryer,
        ?float $fallbackInitialMoistureAr,
        int $userId,
        array $perPartnerMoisture = []
    ): array {
        $results = [];
        $sprPairings = $dryer->bedDryer->activeDevicePairings()
            ->with('iotPartner.iotDevice.iotType')
            ->get()
            ->filter(fn ($pairing) => $this->isSprPartner($pairing->iotPartner));

        foreach ($sprPairings as $pairing) {
            $partner = $pairing->iotPartner;
            if (! $partner) {
                continue;
            }

            $partnerMoisture = $perPartnerMoisture[$partner->id]['average'] ?? $fallbackInitialMoistureAr;
            if ($partnerMoisture === null) {
                continue;
            }

            $default = $this->getOrCreateDefault($partner);
            $wetAdc = $this->resolveCurrentAdc($partner, $default) ?? (float) $default->default_wet_adc;
            $dryAdc = (float) $default->default_dry_adc;
            $dryMoisture = (float) $default->default_dry_moisture;

            $calc = $this->calculateLinearParameters(
                wetAdc: $wetAdc,
                wetMoisture: (float) $partnerMoisture,
                dryAdc: $dryAdc,
                dryMoisture: $dryMoisture,
                fallbackSlope: (float) $default->default_slope
            );

            if ($calc['used_fallback_slope']) {
                Log::warning('[TwoPointCalibration] Pre-drying slope fallback to default_slope', [
                    'dryer_id' => $dryer->id,
                    'iot_partner_id' => $partner->id,
                    'wet_adc' => $wetAdc,
                    'dry_adc' => $dryAdc,
                    'slope_m' => $calc['slope_m'],
                ]);
            }

            $request = $this->mqttCalibrationService->requestTwoPointCalibration(
                iotPartner: $partner,
                dryerId: $dryer->id,
                phase: MoistureSensorCalibration::PHASE_PRE_DRYING,
                wetAdc: round($wetAdc, 2),
                wetMoistureAr: round((float) $partnerMoisture, 2),
                dryAdc: round($dryAdc, 2),
                dryMoistureAr: round($dryMoisture, 2),
                slopeM: $calc['slope_m'],
                interceptC: $calc['intercept_c'],
                usedDefaultDryPoint: true,
                userId: $userId,
                allowWhileDrying: true
            );

            $results[] = [
                'iot_partner_id' => $partner->id,
                'slope_m' => $calc['slope_m'],
                'intercept_c' => $calc['intercept_c'],
                'request' => $request,
            ];
        }

        return $results;
    }

    /**
     * Stage 3: Post-drying calibration using actual wet & dry points, updating per-device defaults via EMA.
     *
     * @param  array<int, array{lower: float, upper: float, average: float}>  $perPartnerMoisture
     * @return array<int, array{iot_partner_id: int, slope_m: float, intercept_c: float, default_updated: bool, request: ?MoistureCalibrationRequest}>
     */
    public function calibratePostDrying(
        Dryer $dryer,
        ?float $fallbackFinalMoistureAr,
        int $userId,
        array $perPartnerMoisture = []
    ): array {
        $results = [];
        $sprPairings = $dryer->getDevicePairings()
            ->filter(fn ($pairing) => $this->isSprPartner($pairing->iotPartner));

        foreach ($sprPairings as $pairing) {
            $partner = $pairing->iotPartner;
            if (! $partner) {
                continue;
            }

            $partnerFinalMoisture = $perPartnerMoisture[$partner->id]['average'] ?? $fallbackFinalMoistureAr;
            if ($partnerFinalMoisture === null) {
                continue;
            }

            $default = $this->getOrCreateDefault($partner);

            $preCalib = MoistureSensorCalibration::where('dryer_id', $dryer->id)
                ->where('iot_partner_id', $partner->id)
                ->where('calibration_phase', MoistureSensorCalibration::PHASE_PRE_DRYING)
                ->latest('id')
                ->first();

            $wetAdc = $preCalib?->wet_adc !== null
                ? (float) $preCalib->wet_adc
                : (float) $default->default_wet_adc;

            $wetMoisture = $preCalib?->wet_moisture_ar !== null
                ? (float) $preCalib->wet_moisture_ar
                : (float) ($dryer->initial_moisture_ar ?? $default->default_wet_moisture);

            $dryAdc = $this->resolveFinalDryerAdc($dryer, $pairing->id, $partner, $default);

            $deltaAdc = $dryAdc - $wetAdc;
            $rawSlope = abs($deltaAdc) >= self::MIN_ADC_DELTA
                ? ((float) $partnerFinalMoisture - $wetMoisture) / $deltaAdc
                : null;

            if ($rawSlope === null || $rawSlope >= 0.0 || $rawSlope < self::MIN_VALID_SLOPE) {
                Log::warning('[TwoPointCalibration] Post-drying skipped default update due to invalid ADC delta or slope', [
                    'dryer_id' => $dryer->id,
                    'iot_partner_id' => $partner->id,
                    'wet_adc' => $wetAdc,
                    'dry_adc' => $dryAdc,
                    'raw_slope' => $rawSlope,
                ]);

                $results[] = [
                    'iot_partner_id' => $partner->id,
                    'slope_m' => (float) $default->default_slope,
                    'intercept_c' => (float) $default->default_intercept,
                    'default_updated' => false,
                    'request' => null,
                ];
                continue;
            }

            if ($default->calibration_batch_count === 0) {
                $updatedWetAdc = $wetAdc;
                $updatedWetMoist = $wetMoisture;
                $updatedDryAdc = $dryAdc;
                $updatedDryMoist = (float) $partnerFinalMoisture;
            } else {
                $alpha = self::EMA_ALPHA;
                $updatedWetAdc = ((1.0 - $alpha) * (float) $default->default_wet_adc) + ($alpha * $wetAdc);
                $updatedWetMoist = ((1.0 - $alpha) * (float) $default->default_wet_moisture) + ($alpha * $wetMoisture);
                $updatedDryAdc = ((1.0 - $alpha) * (float) $default->default_dry_adc) + ($alpha * $dryAdc);
                $updatedDryMoist = ((1.0 - $alpha) * (float) $default->default_dry_moisture) + ($alpha * (float) $partnerFinalMoisture);
            }

            $calc = $this->calculateLinearParameters(
                wetAdc: $updatedWetAdc,
                wetMoisture: $updatedWetMoist,
                dryAdc: $updatedDryAdc,
                dryMoisture: $updatedDryMoist,
                fallbackSlope: (float) $default->default_slope
            );

            $default->update([
                'default_wet_adc' => round($updatedWetAdc, 2),
                'default_wet_moisture' => round($updatedWetMoist, 2),
                'default_dry_adc' => round($updatedDryAdc, 2),
                'default_dry_moisture' => round($updatedDryMoist, 2),
                'default_slope' => $calc['slope_m'],
                'default_intercept' => $calc['intercept_c'],
                'calibration_batch_count' => $default->calibration_batch_count + 1,
                'last_dryer_id' => $dryer->id,
            ]);

            $request = $this->mqttCalibrationService->requestTwoPointCalibration(
                iotPartner: $partner,
                dryerId: $dryer->id,
                phase: MoistureSensorCalibration::PHASE_POST_DRYING,
                wetAdc: round($wetAdc, 2),
                wetMoistureAr: round($wetMoisture, 2),
                dryAdc: round($dryAdc, 2),
                dryMoistureAr: round((float) $partnerFinalMoisture, 2),
                slopeM: $calc['slope_m'],
                interceptC: $calc['intercept_c'],
                usedDefaultDryPoint: false,
                userId: $userId,
                allowWhileDrying: true
            );

            $results[] = [
                'iot_partner_id' => $partner->id,
                'slope_m' => $calc['slope_m'],
                'intercept_c' => $calc['intercept_c'],
                'default_updated' => true,
                'request' => $request,
            ];
        }

        return $results;
    }

    /**
     * Resolve final ADC at the end of a drying session from recorded moisture_details or latest cache.
     */
    protected function resolveFinalDryerAdc(
        Dryer $dryer,
        int $devicePairingId,
        IotPartner $partner,
        MoistureCalibrationDefault $default
    ): float {
        $query = MoistureDetail::where('device_pairing_id', $devicePairingId)
            ->orderByDesc('date')
            ->orderByDesc('time');

        $dryer->applyDateConstraintsToQuery($query);

        $latestWithAdc = (clone $query)->whereNotNull('adc_raw')->first();
        if ($latestWithAdc && $latestWithAdc->adc_raw !== null) {
            return (float) $latestWithAdc->adc_raw;
        }

        $latestWithRaw = (clone $query)->whereNotNull('moisture_raw')->first();
        if ($latestWithRaw && $latestWithRaw->moisture_raw !== null) {
            return $this->percentToAdc(
                (float) $latestWithRaw->moisture_raw,
                (float) $default->hardware_dry_adc,
                (float) $default->hardware_wet_adc
            );
        }

        $fromCache = $this->resolveCurrentAdc($partner, $default);
        if ($fromCache !== null) {
            return $fromCache;
        }

        return (float) $default->default_dry_adc;
    }

    protected function isSprPartner(?IotPartner $partner): bool
    {
        if (! $partner) {
            return false;
        }

        $typeId = $partner->iotDevice?->iot_type_id;
        $typeName = strtolower($partner->iotDevice?->iotType?->name ?? '');

        return in_array((int) $typeId, [1, 4], true)
            || in_array($typeName, ['spr', 'sensor all-in-one', 'spr & spha', 'tombak'], true);
    }
}
