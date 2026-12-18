<?php

namespace App\Services;

use App\Models\IotPartner;
use App\Models\KategoriKedalamanGabah;
use App\Models\KategoriRentangKadarAir;
use App\Models\MoistureCalibration;
use App\Models\MoistureCalibrationProfile;
use App\Models\MoistureCompensation;
use App\Models\MoistureDetailPackage;
use App\Models\Pemeriksaan;
use App\Models\PemeriksaanDetail;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Implements the 5-stage Exponential + Height-Interpolated Moisture Calibration model.
 */
class MoistureExponentialCalibrationService
{
    public const DEFAULT_BULK_DENSITY_KG_M3 = 524.0;

    public const DEFAULT_BASE_AREA_M2 = 0.098;

    public const MIN_HEIGHT_CM = 25.0;

    public const MAX_HEIGHT_CM = 48.0;

    public const PROFILE_LOW_HEIGHT_CM = 30.0;

    public const PROFILE_HIGH_HEIGHT_CM = 47.0;

    public const MIN_MOISTURE_PERCENT = 8.0;

    public const MAX_MOISTURE_PERCENT = 40.0;

    public const COLUMN_BOTTOM_WEIGHT_CM = 25.0;

    public const COLUMN_TOP_WEIGHT_CM = 17.0;

    public const COLUMN_TOTAL_CM = 42.0;

    public const MIN_MODE_A_POINTS = 3;

    /**
     * Baseline 5-point exponential defaults derived from experimental calibration data.
     *
     * @return array<string, array{param_a: float, param_b: float, c_offset: float, zero_check_adc: float}>
     */
    public function getDefaultParameters(string $sensorVariant = 'SPR1'): array
    {
        if (strtoupper($sensorVariant) === 'SPR2') {
            return [
                '0.30' => [
                    'param_a' => 327.0,
                    'param_b' => -0.001241,
                    'c_offset' => -0.55,
                    'zero_check_adc' => 2953.0,
                ],
                '0.47' => [
                    'param_a' => 311.4,
                    'param_b' => -0.001317,
                    'c_offset' => -0.55,
                    'zero_check_adc' => 2953.0,
                ],
            ];
        }

        return [
            '0.30' => [
                'param_a' => 4841.5,
                'param_b' => -0.002831,
                'c_offset' => 0.55,
                'zero_check_adc' => 2760.0,
            ],
            '0.47' => [
                'param_a' => 12664.0,
                'param_b' => -0.003497,
                'c_offset' => 0.55,
                'zero_check_adc' => 2760.0,
            ],
        ];
    }

    /**
     * Stage 1: Compute ascending-sorted median from raw numeric samples, ignoring nulls and negatives.
     *
     * @param  array<int, int|float|null>  $samples
     */
    public function calculateMedian(array $samples): ?float
    {
        $valid = [];

        foreach ($samples as $sample) {
            if ($sample !== null && is_numeric($sample) && (float) $sample >= 0) {
                $valid[] = (float) $sample;
            }
        }

        $count = count($valid);
        if ($count === 0) {
            return null;
        }

        sort($valid, SORT_NUMERIC);
        $mid = intdiv($count, 2);

        if ($count % 2 === 1) {
            return round($valid[$mid], 2);
        }

        return round(($valid[$mid - 1] + $valid[$mid]) / 2.0, 2);
    }

    /**
     * Stage 2A: Estimate grain pile height in cm from initial weight (kg), bulk density (kg/m3), and base area (m2).
     *
     * Formula: h_cm = (weight_kg / (bulk_density_kg_m3 * base_area_m2)) * 100
     */
    public function estimateHeightCm(
        float $weightKg,
        float $bulkDensityKgM3 = self::DEFAULT_BULK_DENSITY_KG_M3,
        float $baseAreaM2 = self::DEFAULT_BASE_AREA_M2,
        float $minHeightCm = self::MIN_HEIGHT_CM,
        float $maxHeightCm = self::MAX_HEIGHT_CM
    ): float {
        if ($bulkDensityKgM3 <= 0 || $baseAreaM2 <= 0) {
            return self::PROFILE_HIGH_HEIGHT_CM;
        }

        $rawHeightCm = ($weightKg / ($bulkDensityKgM3 * $baseAreaM2)) * 100.0;

        return round($this->constrain($rawHeightCm, $minHeightCm, $maxHeightCm), 2);
    }

    /**
     * Stage 2B: Compute height interpolation weight w in [0, 1] between dynamic low & high height profiles.
     */
    public function calculateHeightWeight(
        float $heightCm,
        float $lowHeightCm = self::PROFILE_LOW_HEIGHT_CM,
        float $highHeightCm = self::PROFILE_HIGH_HEIGHT_CM
    ): float {
        $span = $highHeightCm - $lowHeightCm;
        if ($span <= 0.01) {
            return 1.0;
        }

        $minClamp = min(self::MIN_HEIGHT_CM, $lowHeightCm);
        $maxClamp = max(self::MAX_HEIGHT_CM, $highHeightCm);
        $clampedHeight = $this->constrain($heightCm, $minClamp, $maxClamp);
        $rawWeight = ($clampedHeight - $lowHeightCm) / $span;

        return round($this->constrain($rawWeight, 0.0, 1.0), 4);
    }

    /**
     * Stage 3A: Evaluate pure exponential curve A * exp(B * X) without offset.
     */
    public function evaluatePureCurve(float $medianAdc, float $paramA, float $paramB): float
    {
        return $paramA * exp($paramB * $medianAdc);
    }

    /**
     * Stage 3A: Evaluate exponential curve with C_offset applied.
     */
    public function evaluateCurveWithOffset(float $medianAdc, float $paramA, float $paramB, float $cOffset = 0.0): float
    {
        return $this->evaluatePureCurve($medianAdc, $paramA, $paramB) + $cOffset;
    }

    /**
     * Stage 3B: Interpolate dynamic low & high height profiles (yLow, yHigh) for actual pile height h (cm)
     * and constrain to [8, 40]%.
     */
    public function convertAdcToMoisture(
        float $medianAdc,
        float $heightCm,
        float $aLow,
        float $bLow,
        float $offsetLow,
        float $aHigh,
        float $bHigh,
        float $offsetHigh,
        float $lowHeightCm = self::PROFILE_LOW_HEIGHT_CM,
        float $highHeightCm = self::PROFILE_HIGH_HEIGHT_CM
    ): float {
        $weight = $this->calculateHeightWeight($heightCm, $lowHeightCm, $highHeightCm);
        $yLow = $this->evaluateCurveWithOffset($medianAdc, $aLow, $bLow, $offsetLow);
        $yHigh = $this->evaluateCurveWithOffset($medianAdc, $aHigh, $bHigh, $offsetHigh);

        $interpolated = $yLow + ($weight * ($yHigh - $yLow));

        return round($this->constrain($interpolated, self::MIN_MOISTURE_PERCENT, self::MAX_MOISTURE_PERCENT), 2);
    }

    /**
     * Resolve delta_ar correction for AR1 (+0.55%) or AR2 (-0.55%) reference meters.
     */
    public function resolveDeltaAr(string $arDevice): float
    {
        return match (strtoupper(trim($arDevice))) {
            'AR1' => 0.55,
            'AR2' => -0.55,
            default => 0.0,
        };
    }

    /**
     * Stage 4: Compute weighted column moisture and standardized Y_ref from AR991 bottom & top readings.
     *
     * @param  array<int, float|int>  $bottomReadings
     * @param  array<int, float|int>  $topReadings
     * @return array{
     *     avg_ar_bawah: float,
     *     avg_ar_atas: ?float,
     *     avg_ar_kolom: float,
     *     delta_ar: float,
     *     y_ref: float,
     *     ln_y_ref: float
     * }
     */
    public function calculateReferenceMoisture(
        array $bottomReadings,
        array $topReadings = [],
        string $arDevice = 'AR1',
        float $depthMeter = KategoriKedalamanGabah::DEPTH_47_CM
    ): array {
        $bottomValues = $this->extractPositiveFloats($bottomReadings);
        $topValues = $this->extractPositiveFloats($topReadings);

        if (empty($bottomValues) && empty($topValues)) {
            throw new InvalidArgumentException('Minimal satu nilai kadar air AR991 harus diisi.');
        }

        $avgBottom = !empty($bottomValues) ? array_sum($bottomValues) / count($bottomValues) : array_sum($topValues) / count($topValues);
        $avgTop = !empty($topValues) ? array_sum($topValues) / count($topValues) : null;

        if ($depthMeter > 0.35 && $avgTop !== null) {
            $avgColumn = ((self::COLUMN_BOTTOM_WEIGHT_CM * $avgBottom) + (self::COLUMN_TOP_WEIGHT_CM * $avgTop)) / self::COLUMN_TOTAL_CM;
        } else {
            $avgColumn = $avgBottom;
        }

        $deltaAr = $this->resolveDeltaAr($arDevice);
        $yRef = $avgColumn + $deltaAr;

        if ($yRef <= 0) {
            throw new InvalidArgumentException('Nilai referensi kadar air (Y_ref) harus lebih besar dari 0.');
        }

        return [
            'avg_ar_bawah' => round($avgBottom, 2),
            'avg_ar_atas' => $avgTop !== null ? round($avgTop, 2) : null,
            'avg_ar_kolom' => round($avgColumn, 2),
            'delta_ar' => round($deltaAr, 2),
            'y_ref' => round($yRef, 2),
            'ln_y_ref' => round(log($yRef), 6),
        ];
    }

    /**
     * Stage 5 (Mode B): Compute new C_offset for 1-point live trim without altering A and B.
     *
     * @return array{y_kurva_murni: float, c_offset_new: float}
     */
    public function calculateModeBOffset(float $medianAdc, float $yRef, float $paramA, float $paramB): array
    {
        $pureCurve = $this->evaluatePureCurve($medianAdc, $paramA, $paramB);
        $newOffset = $yRef - $pureCurve;

        return [
            'y_kurva_murni' => round($pureCurve, 4),
            'c_offset_new' => round($newOffset, 4),
        ];
    }

    /**
     * Stage 5 (Mode A): Fit full exponential curve (A, B) via log-linear least squares from M >= 3 points.
     *
     * @param  array<int, array{x: float, y_ref: float}>  $points
     * @return array{param_a: float, param_b: float, c_offset: float, points_count: int, x_mean: float, z_mean: float}
     */
    public function fitModeACurve(array $points): array
    {
        $validPoints = [];

        foreach ($points as $point) {
            $x = isset($point['x']) ? (float) $point['x'] : null;
            $yRef = isset($point['y_ref']) ? (float) $point['y_ref'] : null;

            if ($x !== null && $yRef !== null && $yRef > 0) {
                $validPoints[] = [
                    'x' => $x,
                    'z' => log($yRef),
                ];
            }
        }

        $count = count($validPoints);
        if ($count < self::MIN_MODE_A_POINTS) {
            throw new InvalidArgumentException(
                'Kalibrasi kurva penuh (Mode A) membutuhkan minimal ' . self::MIN_MODE_A_POINTS . ' titik data aktif.'
            );
        }

        $sumX = 0.0;
        $sumZ = 0.0;

        foreach ($validPoints as $point) {
            $sumX += $point['x'];
            $sumZ += $point['z'];
        }

        $xMean = $sumX / $count;
        $zMean = $sumZ / $count;

        $numerator = 0.0;
        $denominator = 0.0;

        foreach ($validPoints as $point) {
            $dx = $point['x'] - $xMean;
            $dz = $point['z'] - $zMean;
            $numerator += $dx * $dz;
            $denominator += $dx * $dx;
        }

        if (abs($denominator) < 1e-9) {
            throw new InvalidArgumentException('Nilai Median ADC pada titik kalibrasi terlalu seragam untuk membentuk kurva.');
        }

        $paramB = $numerator / $denominator;
        $paramA = exp($zMean - ($paramB * $xMean));

        return [
            'param_a' => round($paramA, 4),
            'param_b' => round($paramB, 6),
            'c_offset' => 0.0,
            'points_count' => $count,
            'x_mean' => round($xMean, 2),
            'z_mean' => round($zMean, 6),
        ];
    }

    /**
     * Ensure calibration profiles exist for all configured depth categories (defaulting to lowest & highest),
     * seeding baseline defaults if missing.
     *
     * @return array{
     *     low: MoistureCalibrationProfile,
     *     high: MoistureCalibrationProfile,
     *     low_cm: float,
     *     high_cm: float,
     *     profiles: \Illuminate\Support\Collection<int, MoistureCalibrationProfile>
     * }
     */
    public function ensureProfilesForPartner(IotPartner $iotPartner): array
    {
        $depths = KategoriKedalamanGabah::orderBy('meter')->get();

        if ($depths->isEmpty()) {
            $depths = collect([
                KategoriKedalamanGabah::firstOrCreate(['meter' => KategoriKedalamanGabah::DEPTH_30_CM]),
                KategoriKedalamanGabah::firstOrCreate(['meter' => KategoriKedalamanGabah::DEPTH_47_CM]),
            ]);
        }

        $lowDepth = $depths->first();
        $highDepth = $depths->last();

        $variant = $this->detectSensorVariant($iotPartner);
        $defaults = $this->getDefaultParameters($variant);

        $profiles = $depths->map(function (KategoriKedalamanGabah $depth) use ($iotPartner, $lowDepth, $defaults): MoistureCalibrationProfile {
            $isLow = $depth->id === $lowDepth->id;
            $base = $isLow ? $defaults['0.30'] : $defaults['0.47'];

            $profile = MoistureCalibrationProfile::firstOrCreate(
                [
                    'iot_partner_id' => $iotPartner->id,
                    'id_kategori_kedalaman_gabah' => $depth->id,
                ],
                [
                    'param_a' => $base['param_a'],
                    'param_b' => $base['param_b'],
                    'c_offset' => $base['c_offset'],
                    'zero_check_adc' => $base['zero_check_adc'],
                    'points_count' => 5,
                ]
            );

            $profile->setRelation('kategoriKedalamanGabah', $depth);

            return $profile;
        });

        $profileLow = $profiles->firstWhere('id_kategori_kedalaman_gabah', $lowDepth->id);
        $profileHigh = $profiles->firstWhere('id_kategori_kedalaman_gabah', $highDepth->id);

        return [
            'low' => $profileLow,
            'high' => $profileHigh,
            'low_cm' => round((float) $lowDepth->meter * 100.0, 2),
            'high_cm' => round((float) $highDepth->meter * 100.0, 2),
            'profiles' => $profiles,
        ];
    }

    /**
     * Resolve or create a depth category and its calibration profile for an arbitrary depth in meters.
     */
    public function resolveProfileForDepth(IotPartner $iotPartner, float $depthMeter): MoistureCalibrationProfile
    {
        $normalizedMeter = round($depthMeter, 2);
        $depth = KategoriKedalamanGabah::firstOrCreate(['meter' => $normalizedMeter]);

        $profiles = $this->ensureProfilesForPartner($iotPartner);
        $matched = $profiles['profiles']->firstWhere('id_kategori_kedalaman_gabah', $depth->id);

        if ($matched !== null) {
            return $matched;
        }

        $variant = $this->detectSensorVariant($iotPartner);
        $defaults = $this->getDefaultParameters($variant);
        $base = $normalizedMeter <= 0.35 ? $defaults['0.30'] : $defaults['0.47'];

        $profile = MoistureCalibrationProfile::firstOrCreate(
            [
                'iot_partner_id' => $iotPartner->id,
                'id_kategori_kedalaman_gabah' => $depth->id,
            ],
            [
                'param_a' => $base['param_a'],
                'param_b' => $base['param_b'],
                'c_offset' => $base['c_offset'],
                'zero_check_adc' => $base['zero_check_adc'],
                'points_count' => 5,
            ]
        );

        $profile->setRelation('kategoriKedalamanGabah', $depth);

        return $profile;
    }

    /**
     * Find the closest configured depth category in meters for a measured height in cm.
     */
    public function resolveClosestDepthMeter(float $heightCm): float
    {
        $depths = KategoriKedalamanGabah::orderBy('meter')->get();
        if ($depths->isEmpty()) {
            return $heightCm <= 35.0
                ? KategoriKedalamanGabah::DEPTH_30_CM
                : KategoriKedalamanGabah::DEPTH_47_CM;
        }

        $targetMeter = $heightCm / 100.0;
        $closest = $depths->sortBy(static fn (KategoriKedalamanGabah $d): float => abs((float) $d->meter - $targetMeter))->first();

        return (float) $closest->meter;
    }

    /**
     * Resolve the latest available median ADC for an IoT partner from recent packages or moisture details.
     */
    public function resolveLatestMedianAdc(IotPartner $iotPartner): ?float
    {
        $pairingIds = $iotPartner->allDevicePairings()->pluck('id');
        if ($pairingIds->isEmpty()) {
            return null;
        }

        $latestPackage = MoistureDetailPackage::whereIn('device_pairing_id', $pairingIds)
            ->latest('id')
            ->first();

        if ($latestPackage !== null) {
            return (float) $latestPackage->package_median_adc;
        }

        return null;
    }

    /**
     * Record a Mode B live-trim calibration (PRE Dry, POST Dry, or standalone) into database tables.
     *
     * @param  array<int, float|int>  $bottomReadings
     * @param  array<int, float|int>  $topReadings
     * @return array{
     *     profile: MoistureCalibrationProfile,
     *     pemeriksaan: Pemeriksaan,
     *     compensation: MoistureCompensation,
     *     calibration: MoistureCalibration,
     *     reference: array{avg_ar_bawah: float, avg_ar_atas: ?float, avg_ar_kolom: float, delta_ar: float, y_ref: float, ln_y_ref: float}
     * }
     */
    public function applyModeB(
        IotPartner $iotPartner,
        float $medianAdc,
        array $bottomReadings,
        array $topReadings = [],
        string $arDevice = 'AR1',
        float $depthMeter = KategoriKedalamanGabah::DEPTH_47_CM,
        ?int $dryerId = null,
        ?int $devicePairingId = null,
        ?int $userId = null,
        string $phase = 'pre dry'
    ): array {
        $profile = $this->resolveProfileForDepth($iotPartner, $depthMeter);
        $reference = $this->calculateReferenceMoisture($bottomReadings, $topReadings, $arDevice, $depthMeter);
        $modeB = $this->calculateModeBOffset($medianAdc, $reference['y_ref'], $profile->param_a, $profile->param_b);
        $previousOffset = (float) $profile->c_offset;
        $now = Carbon::now();

        return DB::transaction(function () use (
            $iotPartner,
            $profile,
            $medianAdc,
            $bottomReadings,
            $topReadings,
            $arDevice,
            $reference,
            $modeB,
            $previousOffset,
            $dryerId,
            $devicePairingId,
            $userId,
            $phase,
            $now
        ): array {
            $rangeCategory = KategoriRentangKadarAir::resolveForMoisture($reference['y_ref'], $phase);

            $pemeriksaan = Pemeriksaan::create([
                'iot_partner_id' => $iotPartner->id,
                'dryer_id' => $dryerId,
                'id_kategori_kedalaman_gabah' => $profile->id_kategori_kedalaman_gabah,
                'id_kategori_rentang_kadar_air' => $rangeCategory?->id,
                'tanggal' => $now->format('Y-m-d'),
                'waktu' => $now->format('H:i:s'),
                'ar_device' => strtoupper(trim($arDevice)),
                'delta_ar' => $reference['delta_ar'],
                'avg_adc' => round($medianAdc, 2),
                'avg_ar_bawah' => $reference['avg_ar_bawah'],
                'avg_ar_atas' => $reference['avg_ar_atas'],
                'avg_ar_kolom' => $reference['avg_ar_kolom'],
                'y_ref' => $reference['y_ref'],
                'ln_y_ref' => $reference['ln_y_ref'],
                'is_active_for_curve' => true,
            ]);

            $detailCount = max(count($bottomReadings), count($topReadings), 1);
            for ($index = 0; $index < $detailCount; $index++) {
                PemeriksaanDetail::create([
                    'id_pemeriksaan' => $pemeriksaan->id,
                    'tanggal' => $now->format('Y-m-d'),
                    'waktu' => $now->format('H:i:s'),
                    'median_adc' => round($medianAdc, 2),
                    'ar_bawah' => isset($bottomReadings[$index]) && is_numeric($bottomReadings[$index])
                        ? round((float) $bottomReadings[$index], 2)
                        : null,
                    'ar_atas' => isset($topReadings[$index]) && is_numeric($topReadings[$index])
                        ? round((float) $topReadings[$index], 2)
                        : null,
                ]);
            }

            $profile->update([
                'c_offset' => $modeB['c_offset_new'],
                'last_calibrated_at' => $now,
            ]);

            $compensation = MoistureCompensation::create([
                'user_id' => $userId,
                'iot_partner_id' => $iotPartner->id,
                'dryer_id' => $dryerId,
                'id_kategori_kedalaman_gabah' => $profile->id_kategori_kedalaman_gabah,
                'median_adc' => round($medianAdc, 2),
                'y_ref' => $reference['y_ref'],
                'calibration_offset' => $modeB['c_offset_new'],
                'previous_offset' => $previousOffset,
            ]);

            $isPostPhase = strtolower($phase) === 'post dry';
            $calibration = null;

            if ($isPostPhase && $dryerId !== null) {
                $calibration = MoistureCalibration::where('dryer_id', $dryerId)
                    ->where('iot_partner_id', $iotPartner->id)
                    ->latest('id')
                    ->first();
            }

            if ($calibration !== null) {
                $calibration->update([
                    'post_median_adc' => round($medianAdc, 2),
                    'post_moisture_percent_bottom_ref' => $reference['avg_ar_bawah'],
                    'post_moisture_percent_top_ref' => $reference['avg_ar_atas'],
                    'post_y_ref' => $reference['y_ref'],
                    'moisture_compensation_id' => $compensation->id,
                    'pemeriksaan_id' => $pemeriksaan->id,
                    'status_calibration' => MoistureCalibration::STATUS_PENDING,
                ]);
            } else {
                $calibration = MoistureCalibration::create([
                    'device_pairing_id' => $devicePairingId,
                    'iot_partner_id' => $iotPartner->id,
                    'dryer_id' => $dryerId,
                    'user_id' => $userId,
                    'id_kategori_kedalaman_gabah' => $profile->id_kategori_kedalaman_gabah,
                    'ar_device' => strtoupper(trim($arDevice)),
                    'delta_ar' => $reference['delta_ar'],
                    'pre_median_adc' => $isPostPhase ? null : round($medianAdc, 2),
                    'pre_moisture_percent_bottom_ref' => $isPostPhase ? null : $reference['avg_ar_bawah'],
                    'pre_moisture_percent_top_ref' => $isPostPhase ? null : $reference['avg_ar_atas'],
                    'pre_y_ref' => $isPostPhase ? null : $reference['y_ref'],
                    'post_median_adc' => $isPostPhase ? round($medianAdc, 2) : null,
                    'post_moisture_percent_bottom_ref' => $isPostPhase ? $reference['avg_ar_bawah'] : null,
                    'post_moisture_percent_top_ref' => $isPostPhase ? $reference['avg_ar_atas'] : null,
                    'post_y_ref' => $isPostPhase ? $reference['y_ref'] : null,
                    'moisture_compensation_id' => $compensation->id,
                    'pemeriksaan_id' => $pemeriksaan->id,
                    'status_calibration' => MoistureCalibration::STATUS_PENDING,
                ]);
            }

            return [
                'profile' => $profile->fresh(),
                'pemeriksaan' => $pemeriksaan,
                'compensation' => $compensation,
                'calibration' => $calibration,
                'reference' => $reference,
            ];
        });
    }

    /**
     * Recalculate full exponential curve (Mode A) from active pemeriksaan points for a partner & depth profile.
     *
     * @return array{
     *     profile: MoistureCalibrationProfile,
     *     fit: array{param_a: float, param_b: float, c_offset: float, points_count: int, x_mean: float, z_mean: float}
     * }
     */
    public function applyModeA(IotPartner $iotPartner, float $depthMeter = KategoriKedalamanGabah::DEPTH_47_CM): array
    {
        $profile = $this->resolveProfileForDepth($iotPartner, $depthMeter);

        $activeRecords = Pemeriksaan::where('iot_partner_id', $iotPartner->id)
            ->where('id_kategori_kedalaman_gabah', $profile->id_kategori_kedalaman_gabah)
            ->where('is_active_for_curve', true)
            ->orderBy('id')
            ->get();

        $points = $activeRecords->map(static fn (Pemeriksaan $record): array => [
            'x' => (float) $record->avg_adc,
            'y_ref' => (float) $record->y_ref,
        ])->all();

        $fit = $this->fitModeACurve($points);

        $profile->update([
            'param_a' => $fit['param_a'],
            'param_b' => $fit['param_b'],
            'c_offset' => 0.0,
            'points_count' => $fit['points_count'],
            'last_calibrated_at' => Carbon::now(),
        ]);

        return [
            'profile' => $profile->fresh(),
            'fit' => $fit,
        ];
    }

    protected function detectSensorVariant(IotPartner $iotPartner): string
    {
        $deviceName = strtolower($iotPartner->iotDevice?->device_name ?? '');

        if (str_contains($deviceName, '002') || str_contains($deviceName, 'spr2')) {
            return 'SPR2';
        }

        return 'SPR1';
    }

    protected function constrain(float $value, float $min, float $max): float
    {
        return max($min, min($max, $value));
    }

    /**
     * @param  array<int, float|int|string|null>  $values
     * @return array<int, float>
     */
    protected function extractPositiveFloats(array $values): array
    {
        $result = [];

        foreach ($values as $value) {
            if ($value !== null && $value !== '' && is_numeric($value) && (float) $value > 0) {
                $result[] = (float) $value;
            }
        }

        return $result;
    }
}
