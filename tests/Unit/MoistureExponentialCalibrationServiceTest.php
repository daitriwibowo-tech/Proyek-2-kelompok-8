<?php

namespace Tests\Unit;

use App\Services\MoistureExponentialCalibrationService;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class MoistureExponentialCalibrationServiceTest extends TestCase
{
    private MoistureExponentialCalibrationService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new MoistureExponentialCalibrationService();
    }

    public function test_scenario_1_median_height_and_47cm_exponential_conversion(): void
    {
        $samples = [1882, 1879, 1881, 1935, 1880, 1878, 1880, 1883, 1879, 1881];
        $medianAdc = $this->service->calculateMedian($samples);
        $this->assertSame(1880.5, $medianAdc);

        $heightCm = $this->service->estimateHeightCm(24.14);
        $this->assertEqualsWithDelta(47.01, $heightCm, 0.05);

        $weight = $this->service->calculateHeightWeight($heightCm);
        $this->assertSame(1.0, $weight);

        $defaults = $this->service->getDefaultParameters('SPR1');
        $moisture = $this->service->convertAdcToMoisture(
            medianAdc: $medianAdc,
            heightCm: $heightCm,
            aLow: $defaults['0.30']['param_a'],
            bLow: $defaults['0.30']['param_b'],
            offsetLow: $defaults['0.30']['c_offset'],
            aHigh: $defaults['0.47']['param_a'],
            bHigh: $defaults['0.47']['param_b'],
            offsetHigh: $defaults['0.47']['c_offset']
        );

        $this->assertEqualsWithDelta(18.19, $moisture, 0.05);
    }

    public function test_scenario_2_mid_height_interpolation_at_38_5_cm(): void
    {
        $heightCm = $this->service->estimateHeightCm(19.77);
        $this->assertEqualsWithDelta(38.50, $heightCm, 0.05);

        $weight = $this->service->calculateHeightWeight($heightCm);
        $this->assertEqualsWithDelta(0.50, $weight, 0.01);

        $defaults = $this->service->getDefaultParameters('SPR1');
        $moisture = $this->service->convertAdcToMoisture(
            medianAdc: 1960.0,
            heightCm: $heightCm,
            aLow: $defaults['0.30']['param_a'],
            bLow: $defaults['0.30']['param_b'],
            offsetLow: $defaults['0.30']['c_offset'],
            aHigh: $defaults['0.47']['param_a'],
            bHigh: $defaults['0.47']['param_b'],
            offsetHigh: $defaults['0.47']['c_offset']
        );

        $this->assertEqualsWithDelta(16.65, $moisture, 0.05);
    }

    public function test_dynamic_custom_height_bounds_interpolation(): void
    {
        $weight = $this->service->calculateHeightWeight(
            heightCm: 40.0,
            lowHeightCm: 20.0,
            highHeightCm: 60.0
        );
        $this->assertEqualsWithDelta(0.50, $weight, 0.001);

        $defaults = $this->service->getDefaultParameters('SPR1');
        $moisture = $this->service->convertAdcToMoisture(
            medianAdc: 1960.0,
            heightCm: 40.0,
            aLow: $defaults['0.30']['param_a'],
            bLow: $defaults['0.30']['param_b'],
            offsetLow: $defaults['0.30']['c_offset'],
            aHigh: $defaults['0.47']['param_a'],
            bHigh: $defaults['0.47']['param_b'],
            offsetHigh: $defaults['0.47']['c_offset'],
            lowHeightCm: 20.0,
            highHeightCm: 60.0
        );

        $this->assertEqualsWithDelta(16.65, $moisture, 0.05);
    }

    public function test_scenario_3_mode_b_live_trim_for_spr2_47cm(): void
    {
        $reference = $this->service->calculateReferenceMoisture(
            bottomReadings: [14.4, 14.6, 14.5],
            topReadings: [14.6, 14.8, 14.7],
            arDevice: 'AR2',
            depthMeter: 0.47
        );

        $this->assertSame(14.5, $reference['avg_ar_bawah']);
        $this->assertSame(14.7, $reference['avg_ar_atas']);
        $this->assertSame(14.58, $reference['avg_ar_kolom']);
        $this->assertSame(-0.55, $reference['delta_ar']);
        $this->assertSame(14.03, $reference['y_ref']);

        $defaults = $this->service->getDefaultParameters('SPR2');
        $modeB = $this->service->calculateModeBOffset(
            medianAdc: 2212.4,
            yRef: $reference['y_ref'],
            paramA: $defaults['0.47']['param_a'],
            paramB: $defaults['0.47']['param_b']
        );

        $this->assertEqualsWithDelta(16.90, $modeB['y_kurva_murni'], 0.05);
        $this->assertEqualsWithDelta(-2.87, $modeB['c_offset_new'], 0.05);
    }

    public function test_scenario_4_mode_a_log_linear_least_squares_refit(): void
    {
        $fit = $this->service->fitModeACurve([
            ['x' => 1750.0, 'y_ref' => 28.0],
            ['x' => 1880.0, 'y_ref' => 19.0],
            ['x' => 2040.0, 'y_ref' => 12.0],
        ]);

        $this->assertEqualsWithDelta(-0.002920, $fit['param_b'], 0.00001);
        $this->assertEqualsWithDelta(4625.3, $fit['param_a'], 5.0);
        $this->assertSame(0.0, $fit['c_offset']);
        $this->assertSame(3, $fit['points_count']);
    }

    public function test_mode_a_requires_at_least_three_points(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->service->fitModeACurve([
            ['x' => 1750.0, 'y_ref' => 28.0],
            ['x' => 2040.0, 'y_ref' => 12.0],
        ]);
    }

    public function test_median_ignores_null_and_negative_samples(): void
    {
        $median = $this->service->calculateMedian([1880, 1879, null, 1882, 1881, null, 1878, 1880, 1881, 1879]);
        $this->assertSame(1880.0, $median);
    }

    public function test_estimate_height_using_square_meter_base_area_and_kg_m3_density(): void
    {
        // Bed dryer besar: 6.50 m x 2.20 m = 14.30 m2, berat 3000 kg, IR64 bulk_density 525 kg/m3
        $heightCm = $this->service->estimateHeightCm(
            weightKg: 3000.0,
            bulkDensityKgM3: 525.0,
            baseAreaM2: 6.50 * 2.20
        );

        $this->assertEqualsWithDelta(39.96, $heightCm, 0.05);
    }
}
