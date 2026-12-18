#pragma once

#include <Arduino.h>
#include "../../config.h"

// ==================== LATEST SENSOR READINGS ====================
extern float latestMedianAdc;
extern float latestRawMoisture;
extern float latestMoisture;
extern bool  isMoistureValid;

extern float latestGrainTemp;
extern bool  isGrainTempValid;

extern float latestRoomTemp;
extern bool  isRoomTempValid;

extern float latestRoomHum;
extern bool  isRoomHumValid;

// ==================== RAW AUDIT PACKAGE (5 DETIK) ====================
extern int    rawSamples5Sec_Soil[SECONDS_PER_INTERVAL][SAMPLES_PER_SECOND];
extern String rawSampleTimes5Sec[SECONDS_PER_INTERVAL];
extern float  sortedMedians5Sec_Soil[SECONDS_PER_INTERVAL];
extern String lastPackageTime;
extern bool   hasRawPackageReady;

// ==================== SENSOR FUNCTIONS ====================
void initSensors();
float getNTCTemperatureSample();
float getMedianFloat(float arr[], int count);
float getMedianInt(int arr[], int count);
float getAverageFloat(float arr[], int count);
void sampleHardwareSensors100ms();
