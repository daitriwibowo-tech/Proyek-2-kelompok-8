#include "sensors.h"
#include <Wire.h>
#include <Adafruit_SHT31.h>
#include <math.h>

#include "../system/state.h"
#include "../network/wifi_manager.h"
#include "../calibration/moisture_calibration.h"
#include "../output/display_actuator.h"

// ==================== SHT31 OBJECTS ====================
static Adafruit_SHT31 sht1 = Adafruit_SHT31();
static Adafruit_SHT31 sht2 = Adafruit_SHT31();
static bool statusSensor1 = false;
static bool statusSensor2 = false;

// ==================== SAMPLING & MEDIAN ACCUMULATORS ====================
static int sampleIndex1Sec = 0;
static int secIndex5Sec = 0;

static float samples1Sec_NTCTemp[SAMPLES_PER_SECOND];
static int   samples1Sec_SoilRaw[SAMPLES_PER_SECOND];

static float samples5Sec_SHT1Temp[SECONDS_PER_INTERVAL];
static float samples5Sec_SHT1Hum[SECONDS_PER_INTERVAL];
static float samples5Sec_SHT2Temp[SECONDS_PER_INTERVAL];
static float samples5Sec_SHT2Hum[SECONDS_PER_INTERVAL];
static float medians5Sec_NTCTemp[SECONDS_PER_INTERVAL];
static float medians5Sec_SoilRaw[SECONDS_PER_INTERVAL];

int    rawSamples5Sec_Soil[SECONDS_PER_INTERVAL][SAMPLES_PER_SECOND];
String rawSampleTimes5Sec[SECONDS_PER_INTERVAL];
float  sortedMedians5Sec_Soil[SECONDS_PER_INTERVAL];
String lastPackageTime = "";
bool   hasRawPackageReady = false;

// ==================== LATEST SENSOR READINGS ====================
float latestMedianAdc   = DRY_VALUE;
float latestRawMoisture = 0.0;
float latestMoisture    = 0.0;
bool  isMoistureValid   = false;

float latestGrainTemp  = NAN;
bool  isGrainTempValid = false;

float latestRoomTemp  = NAN;
bool  isRoomTempValid = false;

float latestRoomHum  = NAN;
bool  isRoomHumValid = false;

// ==================== SENSOR INITIALIZATION ====================

void initSensors() {
  Wire.begin();
  analogReadResolution(12);
  analogSetAttenuation(ADC_11db);  // Penting untuk pembacaan analog yang akurat
  pinMode(ANALOG_PIN_NTC, INPUT);
  pinMode(ANALOG_PIN_MOIS, INPUT);

  if (sht1.begin(SHT_ADDR1)) {
    Serial.println("✅ SHT3x #1 terdeteksi (0x44)");
    statusSensor1 = true;
  } else {
    Serial.println("❌ SHT3x #1 GAGAL terdeteksi!");
  }
  if (sht2.begin(SHT_ADDR2)) {
    Serial.println("✅ SHT3x #2 terdeteksi (0x45)");
    statusSensor2 = true;
  } else {
    Serial.println("❌ SHT3x #2 GAGAL terdeteksi!");
  }
}

// ==================== HARDWARE SENSOR FUNCTIONS ====================

float getNTCTemperatureSample() {
  int nilaiADC = analogRead(ANALOG_PIN_NTC);
  if (nilaiADC == 0) return NAN;
  float Vout = nilaiADC * Vs / ADC_MAX;
  if (Vout >= Vs) return NAN;
  float Rntc = R1 * Vout / (Vs - Vout);
  float T_Kelvin = 1.0 / (1.0 / To + (1.0 / Beta) * log(Rntc / Ro));
  float T_Celcius = (T_Kelvin - 273.15) + OFFSET_SUHU_NTC;
  if (T_Celcius < -40.0 || T_Celcius > 125.0 || isnan(T_Celcius)) return NAN;
  return T_Celcius;
}

// ==================== HELPER MEDIAN & AVERAGE ====================

float getMedianFloat(float arr[], int count) {
  float validArr[10];
  int validCount = 0;
  for (int i = 0; i < count; i++) {
    if (!isnan(arr[i])) {
      validArr[validCount++] = arr[i];
    }
  }
  if (validCount == 0) return NAN;

  for (int i = 1; i < validCount; i++) {
    float key = validArr[i];
    int j = i - 1;
    while (j >= 0 && validArr[j] > key) {
      validArr[j + 1] = validArr[j];
      j--;
    }
    validArr[j + 1] = key;
  }

  if (validCount % 2 == 1) {
    return validArr[validCount / 2];
  } else {
    return (validArr[(validCount / 2) - 1] + validArr[validCount / 2]) / 2.0;
  }
}

float getMedianInt(int arr[], int count) {
  int validArr[10];
  int validCount = 0;
  for (int i = 0; i < count; i++) {
    if (arr[i] >= 0) {
      validArr[validCount++] = arr[i];
    }
  }
  if (validCount == 0) return NAN;

  for (int i = 1; i < validCount; i++) {
    int key = validArr[i];
    int j = i - 1;
    while (j >= 0 && validArr[j] > key) {
      validArr[j + 1] = validArr[j];
      j--;
    }
    validArr[j + 1] = key;
  }

  if (validCount % 2 == 1) {
    return (float)validArr[validCount / 2];
  } else {
    return ((float)validArr[(validCount / 2) - 1] + (float)validArr[validCount / 2]) / 2.0;
  }
}

float getAverageFloat(float arr[], int count) {
  float sum = 0.0;
  int validCount = 0;
  for (int i = 0; i < count; i++) {
    if (!isnan(arr[i])) {
      sum += arr[i];
      validCount++;
    }
  }
  if (validCount == 0) return NAN;
  return sum / validCount;
}

// ==================== SAMPLING 100ms & AGGREGATION 5s ====================

void sampleHardwareSensors100ms() {
  // 1. Sample NTC (Setiap 100 ms)
  samples1Sec_NTCTemp[sampleIndex1Sec] = getNTCTemperatureSample();

  // 2. Sample Soil Moisture (Setiap 100 ms)
  samples1Sec_SoilRaw[sampleIndex1Sec] = analogRead(ANALOG_PIN_MOIS);

  sampleIndex1Sec++;

  // --- SETIAP 1 DETIK (10 SAMPEL NTC/SOIL & 1 BACAAN SHT31) ---
  if (sampleIndex1Sec >= SAMPLES_PER_SECOND) {
    sampleIndex1Sec = 0;

    if (statusSensor1) {
      samples5Sec_SHT1Temp[secIndex5Sec] = sht1.readTemperature();
      samples5Sec_SHT1Hum[secIndex5Sec]  = sht1.readHumidity();
    } else {
      samples5Sec_SHT1Temp[secIndex5Sec] = NAN;
      samples5Sec_SHT1Hum[secIndex5Sec]  = NAN;
    }

    if (statusSensor2) {
      samples5Sec_SHT2Temp[secIndex5Sec] = sht2.readTemperature();
      samples5Sec_SHT2Hum[secIndex5Sec]  = sht2.readHumidity();
    } else {
      samples5Sec_SHT2Temp[secIndex5Sec] = NAN;
      samples5Sec_SHT2Hum[secIndex5Sec]  = NAN;
    }

    // Simpan 10 raw sample Soil Moisture + waktu ESP32 untuk audit paket 5 detik
    for (int i = 0; i < SAMPLES_PER_SECOND; i++) {
      rawSamples5Sec_Soil[secIndex5Sec][i] = samples1Sec_SoilRaw[i];
    }
    rawSampleTimes5Sec[secIndex5Sec] = getCurrentTime();

    // Hitung Median NTC & Soil (10 sampel 100ms -> 1 median)
    medians5Sec_NTCTemp[secIndex5Sec] = getMedianFloat(samples1Sec_NTCTemp, SAMPLES_PER_SECOND);
    medians5Sec_SoilRaw[secIndex5Sec] = getMedianInt(samples1Sec_SoilRaw, SAMPLES_PER_SECOND);

    secIndex5Sec++;

    // --- SETIAP 5 DETIK (5 DATA DETIKAN): Rata-ratakan Hasil & Update Display/Relay ---
    if (secIndex5Sec >= SECONDS_PER_INTERVAL) {
      secIndex5Sec = 0;

      // Hitung Rata-Rata SHT31 #1 & #2 dari 5 sampel detik-an
      float avgSHT1Temp = getAverageFloat(samples5Sec_SHT1Temp, SECONDS_PER_INTERVAL);
      float avgSHT1Hum  = getAverageFloat(samples5Sec_SHT1Hum, SECONDS_PER_INTERVAL);
      float avgSHT2Temp = getAverageFloat(samples5Sec_SHT2Temp, SECONDS_PER_INTERVAL);
      float avgSHT2Hum  = getAverageFloat(samples5Sec_SHT2Hum, SECONDS_PER_INTERVAL);

      bool err1 = isnan(avgSHT1Temp) || isnan(avgSHT1Hum);
      bool err2 = isnan(avgSHT2Temp) || isnan(avgSHT2Hum);

      float avgSHTTemp = NAN, avgSHTHum = NAN;
      if (!err1 && !err2) {
        avgSHTTemp = (avgSHT1Temp + avgSHT2Temp) / 2.0;
        avgSHTHum  = (avgSHT1Hum  + avgSHT2Hum)  / 2.0;
      } else if (!err1 && err2) {
        avgSHTTemp = avgSHT1Temp;
        avgSHTHum  = avgSHT1Hum;
      } else if (err1 && !err2) {
        avgSHTTemp = avgSHT2Temp;
        avgSHTHum  = avgSHT2Hum;
      }

      if (!isnan(avgSHTTemp)) {
        latestRoomTemp = constrain(avgSHTTemp, 0.0, 99.9);
        isRoomTempValid = true;
      } else {
        latestRoomTemp = NAN;
        isRoomTempValid = false;
      }

      if (!isnan(avgSHTHum)) {
        latestRoomHum = constrain(avgSHTHum, 0.0, 99.9);
        isRoomHumValid = true;
      } else {
        latestRoomHum = NAN;
        isRoomHumValid = false;
      }

      // Rata-rata Median NTC (Suhu Gabah) 5 Detik
      float avgNTCTemp = getAverageFloat(medians5Sec_NTCTemp, SECONDS_PER_INTERVAL);
      if (!isnan(avgNTCTemp)) {
        latestGrainTemp = constrain(avgNTCTemp, 0.0, 99.9);
        isGrainTempValid = true;
      } else {
        latestGrainTemp = NAN;
        isGrainTempValid = false;
      }

      // Urutkan 5 median 1-detik secara ascending & hitung Median Paket 5 Detik
      for (int i = 0; i < SECONDS_PER_INTERVAL; i++) {
        sortedMedians5Sec_Soil[i] = medians5Sec_SoilRaw[i];
      }
      for (int i = 1; i < SECONDS_PER_INTERVAL; i++) {
        float key = sortedMedians5Sec_Soil[i];
        int j = i - 1;
        while (j >= 0 && sortedMedians5Sec_Soil[j] > key) {
          sortedMedians5Sec_Soil[j + 1] = sortedMedians5Sec_Soil[j];
          j--;
        }
        sortedMedians5Sec_Soil[j + 1] = key;
      }

      float packageMedianAdc = getMedianFloat(medians5Sec_SoilRaw, SECONDS_PER_INTERVAL);
      if (isnan(packageMedianAdc)) packageMedianAdc = DRY_VALUE;
      latestMedianAdc = packageMedianAdc;
      lastPackageTime = getCurrentTime();
      hasRawPackageReady = true;

      // Hitung persentase kadar air menggunakan Model Eksponensial + Interpolasi Tinggi
      float pureMoisture = 0.0;
      float calibratedMoist = hitungKadarAirEksponensial((double)packageMedianAdc, &pureMoisture);
      latestRawMoisture = pureMoisture;
      latestMoisture = calibratedMoist;
      isMoistureValid = true;

      static int debugCounter = 0;
      debugCounter++;
      if (debugCounter >= 5) {
        debugCounter = 0;
        Serial.printf("📊 SOIL DEBUG (EXP MODEL h=%.1fcm): MedianADC=%.1f, Pure=%.2f%%, Moisture=%.2f%%\n",
                      currentGrainHeightCm, latestMedianAdc, latestRawMoisture, latestMoisture);
      }

      // Update Relay Indicator
      setRelayIndicator(latestMoisture, targetMoisture);

      // Update 5x Seven Segment Display
      tampilkanSevenSegment(
        latestMoisture,
        (isGrainTempValid ? latestGrainTemp : 0.0),
        (isRoomTempValid ? latestRoomTemp : 0.0),
        (isRoomHumValid ? latestRoomHum : 0.0),
        targetMoisture
      );
    }
  }
}
