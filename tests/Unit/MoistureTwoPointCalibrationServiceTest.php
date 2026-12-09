<?php

namespace Tests\Unit;

use App\Services\MoistureCalibrationMqttService;
use App\Services\MoistureTwoPointCalibrationService;
use Mockery;
use Tests\TestCase;

class MoistureTwoPointCalibrationServiceTest extends TestCase
{
    private MoistureTwoPointCalibrationService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $mqttService = Mockery::mock(MoistureCalibrationMqttService::class);
        $this->service = new MoistureTwoPointCalibrationService($mqttService);
    }

    public function test_percent_to_adc_reconstructs_spr1_firmware_values(): void
    {
        $adcStart = $this->service->percentToAdc(24.0, 2760.0, -1190.0);
        $adcEnd = $this->service->percentToAdc(19.0, 2760.0, -1190.0);

        $this->assertEqualsWithDelta(1812.0, $adcStart, 0.01);
        $this->assertEqualsWithDelta(2009.5, $adcEnd, 0.01);
    }

    public function test_parse_remote_calibration_inputs_computes_per_partner_and_overall_average(): void
    {
        $parsed = $this->service->parseRemoteCalibrationInputs([
            'iot_partner_id' => ['10', '11'],
            'lower' => ['22.0', '20.0'],
            'upper' => ['24.0', '22.0'],
        ]);

        $this->assertSame(22.0, $parsed['overall_average']);
        $this->assertSame(23.0, $parsed['per_partner'][10]['average']);
        $this->assertSame(21.0, $parsed['per_partner'][11]['average']);
    }

    public function test_parse_remote_calibration_inputs_uses_fallback_when_array_empty(): void
    {
        $parsed = $this->service->parseRemoteCalibrationInputs(null, 18.45);

        $this->assertSame(18.45, $parsed['overall_average']);
        $this->assertSame([], $parsed['per_partner']);
    }

    public function test_calculate_linear_parameters_computes_two_point_equation(): void
    {
        $result = $this->service->calculateLinearParameters(
            wetAdc: 1812.0,
            wetMoisture: 16.38,
            dryAdc: 2009.5,
            dryMoisture: 11.88,
            fallbackSlope: -0.018928
        );

        $this->assertFalse($result['used_fallback_slope']);
        $this->assertEqualsWithDelta(-0.02278481, $result['slope_m'], 0.0001);
        $this->assertEqualsWithDelta(57.6661, $result['intercept_c'], 0.01);

        $predictedAtWet = ($result['slope_m'] * 1812.0) + $result['intercept_c'];
        $predictedAtDry = ($result['slope_m'] * 2009.5) + $result['intercept_c'];
        $this->assertEqualsWithDelta(16.38, $predictedAtWet, 0.01);
        $this->assertEqualsWithDelta(11.88, $predictedAtDry, 0.01);
    }

    public function test_calculate_linear_parameters_falls_back_when_adc_delta_too_small(): void
    {
        $result = $this->service->calculateLinearParameters(
            wetAdc: 2000.0,
            wetMoisture: 13.0,
            dryAdc: 2009.5,
            dryMoisture: 11.67,
            fallbackSlope: -0.018928
        );

        $this->assertTrue($result['used_fallback_slope']);
        $this->assertEqualsWithDelta(-0.018928, $result['slope_m'], 0.000001);
        $this->assertEqualsWithDelta(13.0, ($result['slope_m'] * 2000.0) + $result['intercept_c'], 0.01);
    }

    public function test_to_dry_wet_values_matches_regression_baseline(): void
    {
        $values = $this->service->toDryWetValues(-0.018928, 49.7083);

        $this->assertEqualsWithDelta(2626.18, $values['dry_value'], 0.5);
        $this->assertEqualsWithDelta(-2656.98, $values['wet_value'], 0.5);
    }
}
