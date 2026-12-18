#pragma once

#include <Arduino.h>

// ==================== CALIBRATION STATE ====================
extern float  moistureCalibrationOffset;
extern double calHeightLowCm;
extern double calHeightHighCm;
extern double calALow;
extern double calBLow;
extern double calOffsetLow;
extern double calAHigh;
extern double calBHigh;
extern double calOffsetHigh;
extern float  currentGrainHeightCm;
extern String lastReceivedCalibrationRequestId;

// ==================== CALIBRATION FUNCTIONS ====================
float hitungKadarAirEksponensial(double medianAdc, float* outPureCurve = nullptr);
int bacaRataRataSoil(int samples);
void calibrateSensor();
void saveCalibrationState();
void loadCalibrationState();
void handleCalibrationCommand(String message);
void sendCalibrationResponse(String requestId, bool success, String errorMessage, float newOffset);
