#include <WiFi.h>
#include <PubSubClient.h>
#include <ArduinoJson.h>
#include <time.h>
#include <Preferences.h>
#include <Wire.h>
#include <DHT.h>
#include <math.h>

// ==================== TAMBAHAN BLUETOOTH ====================
#include "BluetoothSerial.h"

#if !defined(CONFIG_BT_ENABLED) || !defined(CONFIG_BLUEDROID_ENABLED)
#error Bluetooth is not enabled! Please run `make menuconfig` to and enable it
#endif

BluetoothSerial SerialBT;
// ============================================================

// ==================== KONFIGURASI DEVICE ====================
const char* mqtt_broker = "broker.hivemq.com";
const int mqtt_port = 1883;
const char* iot_type = "spr";
const char* device_id = "6";
const char* device_name = "test_spr_15_12_2026_02";

// ==================== KONFIGURASI DHT22 (SENSOR UDARA RUANG) ====================
#define DHTPIN1 4    // Pin Data Sensor DHT22 Pertama
#define DHTPIN2 5    // Pin Data Sensor DHT22 Kedua
#define DHTTYPE DHT22

DHT dht1(DHTPIN1, DHTTYPE);
DHT dht2(DHTPIN2, DHTTYPE);
bool statusSensor1 = false;
bool statusSensor2 = false;

float lastDHTTemp1 = NAN, lastDHTHum1 = NAN;
float lastDHTTemp2 = NAN, lastDHTHum2 = NAN;

// ==================== KONFIGURASI NTC (PIN 36) ====================
const int ANALOG_PIN_NTC = 36;
const float R1 = 10000.0;
const float Vs = 3.3;
const float ADC_MAX = 4095.0;
const float Ro = 10000.0;
const float To = 298.15;
const float Beta = 3950.0;
const float OFFSET_SUHU_NTC = 0.0;

// ==================== KONFIGURASI SOIL MOISTURE (PIN 39) ====================
const int ANALOG_PIN_MOIS = 39;
// Baseline 5-Titik Model Eksponensial (PDF SPR2 — ukuran ketinggian bersifat dinamis via variabel)
#define DRY_VALUE 2953     // Nilai ADC udara bebas (zero check SPR2)
const double DEFAULT_HEIGHT_LOW_CM = 30.0;
const double DEFAULT_HEIGHT_HIGH_CM = 47.0;
const double DEFAULT_A_LOW = 327.0;
const double DEFAULT_B_LOW = -0.001241;
const double DEFAULT_OFFSET_LOW = -0.55;
const double DEFAULT_A_HIGH = 311.4;
const double DEFAULT_B_HIGH = -0.001317;
const double DEFAULT_OFFSET_HIGH = -0.55;
const float  DEFAULT_GRAIN_HEIGHT_CM = 47.0;

// ==================== KONFIGURASI RELAY ====================
#define RELAY1 26   // KUNING
#define RELAY2 27   // HIJAU
#define RELAY3 14   // MERAH

// ==================== KONFIGURASI LED WIFI ====================
#define LED_WIFI 12   // LED indikator WiFi

// ==================== KONFIGURASI SEVEN SEGMENT ====================
#define SDI_PIN   33
#define SCLK_PIN  32
#define LOAD_PIN  25

#define NUM_MODULES 5
#define DIGITS_PER_MOD 3
#define TOTAL_DIGITS (NUM_MODULES * DIGITS_PER_MOD)

const byte digitPatterns[11] = {
  B1000000,  // 0
  B1111001,  // 1
  B0100100,  // 2
  B0110000,  // 3
  B0011001,  // 4
  B0010010,  // 5
  B0000010,  // 6
  B1111000,  // 7
  B0000000,  // 8
  B0010000,  // 9
  B1111111   // 10 = semua mati
};

// ==================== PREFERENCES ====================
Preferences preferences;

// ==================== WIFI CONFIGURATION ====================
String wifi_ssid = "";
String wifi_password = "";
bool wifi_configured = false;
bool wifi_connecting = false;
unsigned long lastWifiAttempt = 0;
const unsigned long WIFI_RECONNECT_INTERVAL = 10000;

// ==================== STATE ====================
String partner_id = "";
String client_id = "";
String rmu_name = "";
bool isClaimed = false;
bool isPaired = false;
String pairedBedDryerId = "";
String pairedWarehouseId = "";
String pairedPairingId = "";

float moistureCalibrationOffset = -0.55;
double calHeightLowCm = DEFAULT_HEIGHT_LOW_CM;
double calHeightHighCm = DEFAULT_HEIGHT_HIGH_CM;
double calALow = DEFAULT_A_LOW;
double calBLow = DEFAULT_B_LOW;
double calOffsetLow = DEFAULT_OFFSET_LOW;
double calAHigh = DEFAULT_A_HIGH;
double calBHigh = DEFAULT_B_HIGH;
double calOffsetHigh = DEFAULT_OFFSET_HIGH;
float currentGrainHeightCm = DEFAULT_GRAIN_HEIGHT_CM;
String lastReceivedCalibrationRequestId = "";

float targetMoisture = 12.0;  // DEFAULT TARGET 12%
String currentDryerId = "";
bool hasReceivedTarget = false;
String lastReceivedTargetRequestId = "";

String lastReceivedClaimRequestId = "";
String lastReceivedPairRequestId = "";

int verificationFailCount = 0;
const int MAX_VERIFICATION_FAIL = 3;

// ==================== TIMING & SAMPLING ====================
const unsigned long HARDWARE_SAMPLE_INTERVAL_MS = 100;
const int SAMPLES_PER_INTERVAL = 50;

unsigned long lastHardwareSampleTime = 0;
unsigned long lastAction = 0;
unsigned long lastDebugPrint = 0;
unsigned long lastReconnectAttempt = 0;

const unsigned long CLAIM_PING_INTERVAL_MS = 1000;
const unsigned long DEVICE_STATUS_INTERVAL_MS = 1000;
const unsigned long SENSOR_INTERVAL_MS = 5000;
const unsigned long DEBUG_INTERVAL_MS = 60000;
const unsigned long RECONNECT_INTERVAL_MS = 5000;

// ==================== SAMPLING & MEDIAN ACCUMULATORS ====================
const int SAMPLES_PER_SECOND = 10;     // 100 ms per sampel -> 10 sampel per 1 detik
const int SECONDS_PER_INTERVAL = 5;    // Penumpukan selama 5 detik

int sampleIndex1Sec = 0;
int secIndex5Sec = 0;

// Penampung Sampel 1 Detik untuk Sensor 100ms (NTC & Soil: 10 Sampel/detik)
float samples1Sec_NTCTemp[SAMPLES_PER_SECOND];
int   samples1Sec_SoilRaw[SAMPLES_PER_SECOND];

// Penampung Data 5 Detik (5 Sampel/Median per 5 Detik)
float samples5Sec_DHT1Temp[SECONDS_PER_INTERVAL];    // Dibaca 1x per detik
float samples5Sec_DHT1Hum[SECONDS_PER_INTERVAL];     // Dibaca 1x per detik
float samples5Sec_DHT2Temp[SECONDS_PER_INTERVAL];    // Dibaca 1x per detik
float samples5Sec_DHT2Hum[SECONDS_PER_INTERVAL];     // Dibaca 1x per detik
float medians5Sec_NTCTemp[SECONDS_PER_INTERVAL];     // Median 1s dari 10 sampel NTC
float medians5Sec_SoilRaw[SECONDS_PER_INTERVAL];     // Median 1s dari 10 sampel Soil
int   rawSamples5Sec_Soil[SECONDS_PER_INTERVAL][SAMPLES_PER_SECOND];
String rawSampleTimes5Sec[SECONDS_PER_INTERVAL];
float sortedMedians5Sec_Soil[SECONDS_PER_INTERVAL];
String lastPackageTime = "";
bool hasRawPackageReady = false;

// Hasil Rata-Rata & Median
float latestMedianAdc = DRY_VALUE;
float latestRawMoisture = 0.0;
float latestMoisture = 0.0;
bool isMoistureValid = false;

float latestGrainTemp = NAN;
bool isGrainTempValid = false;

float latestRoomTemp = NAN;
bool isRoomTempValid = false;

float latestRoomHum = NAN;
bool isRoomHumValid = false;

// ==================== MQTT TOPICS ====================
String claimPingTopic;
String claimCommandTopic;
String claimResponseTopic;

String deviceStatusTopic;
String deviceCommandTopic;
String deviceResponseTopic;
String devicePairingStatusTopic;
String sensorTopicPrefix;

String calibrationCommandTopic;
String calibrationResponseTopic;

String targetCommandTopic;
String targetResponseTopic;

// ==================== GLOBAL ====================
WiFiClient espClient;
PubSubClient mqttClient(espClient);
unsigned long messageCount = 0;

// Forward declarations
void setupTopics();
void setupMQTT();
bool connectMQTT();
void mqttCallback(char* topic, byte* payload, unsigned int length);
void handleClaimCommand(String message);
void handleDeviceCommand(String message);
void handlePair(String requestId, DynamicJsonDocument& doc);
void handleUnpair(String requestId, DynamicJsonDocument& doc);
void sendClaimResponse(String requestId, bool success, String errorMessage);
void sendDeviceResponse(String requestId, bool success, String errorMessage);
void sendPairingStatus();
void sendClaimPingPeriodic();
void sendDeviceStatusPeriodic();
void sendSensorDataPeriodic();
String getValueAsString(JsonVariant value);
String getCurrentTimestamp();
String getCurrentDate();
String getCurrentTime();
void printCurrentMode();
void saveClaimState();
void loadClaimState();
void savePairingState();
void loadPairingState();
void updateTopicsAfterClaim();
void maintainMQTTConnection();
void updateLEDStatus();
void maintainWiFiConnection();
void resetDevice();
void clearPreferencesOnly();
void showStatus();
void processSerialCommands();
void processBluetoothCommands();
void saveWifiConfig();
void loadWifiConfig();
void setupWiFiFromPreferences();
void handleWifiConfiguration(String input);
void updateSubscriptions();
void handleCalibrationCommand(String message);
void sendCalibrationResponse(String requestId, bool success, String errorMessage, float newOffset);
void saveCalibrationState();
void loadCalibrationState();
void handleTargetCommand(String message);
void sendTargetResponse(String requestId, bool success, String errorMessage);
void saveTargetState();
void loadTargetState();
void resetTargetState();
int bacaRataRataSoil(int samples);
void calibrateSensor();

// Hardware Sensor Functions
float getNTCTemperatureSample();
float hitungKadarAirEksponensial(double medianAdc, float* outPureCurve = nullptr);
String getMoistureStatus(float percentage);
void displayIndicator(float percentage);
void setRelayIndicator(float moisture, float target);
void ekstrakDigit(float nilai, byte *digits);
void tampilkanSevenSegment(float soil, float suhuGabah, float suhuRuang, float humRuang, float target);
void sampleHardwareSensors100ms();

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

String getMoistureStatus(float percentage) {
  if (percentage >= 70) return "SANGAT BASAH";
  else if (percentage >= 50) return "BASAH";
  else if (percentage >= 30) return "LEMBAB";
  else if (percentage >= 15) return "KERING";
  else return "SANGAT KERING";
}

void displayIndicator(float percentage) {
  Serial.print("  Indikator: [");
  int bars = map((int)percentage, 0, 100, 0, 20);
  for (int i = 0; i < 20; i++) {
    Serial.print(i < bars ? "=" : " ");
  }
  Serial.print("] ");
  if (percentage >= 70) Serial.println("💧💧💧");
  else if (percentage >= 50) Serial.println("💧💧");
  else if (percentage >= 30) Serial.println("💧");
  else if (percentage >= 15) Serial.println("⚠️");
  else Serial.println("❗❗❗");
}

int bacaRataRataSoil(int samples) {
  long total = 0;
  for (int i = 0; i < samples; i++) {
    total += analogRead(ANALOG_PIN_MOIS);
    delay(2);
  }
  return total / samples;
}

void calibrateSensor() {
  Serial.println("\n=== KALIBRASI ULANG SOIL MOISTURE (SPR2) ===");
  Serial.println("Pastikan sensor dalam kondisi KERING, lalu kirim karakter apa saja...");
  while (!Serial.available() && !SerialBT.available()) delay(100);
  if (Serial.available()) Serial.read();
  if (SerialBT.available()) SerialBT.read();
  int dry = bacaRataRataSoil(20);
  Serial.print("Nilai KERING rata-rata: ");
  Serial.println(dry);

  Serial.println("Masukkan sensor dalam kondisi BASAH (sesuai target), kirim karakter...");
  while (!Serial.available() && !SerialBT.available()) delay(100);
  if (Serial.available()) Serial.read();
  if (SerialBT.available()) SerialBT.read();
  int wet = bacaRataRataSoil(20);
  Serial.print("Nilai BASAH rata-rata: ");
  Serial.println(wet);

  Serial.println("\nGunakan nilai berikut di #define:");
  Serial.print("#define DRY_VALUE ");
  Serial.println(dry);
  Serial.print("#define WET_VALUE ");
  Serial.println(wet);
  Serial.println("===========================================\n");
}

void setRelayIndicator(float moisture, float target) {
  float lower = target - 0.5;
  float upper = target + 0.5;

  // Matikan semua relay (LOW = OFF untuk aktif HIGH)
  digitalWrite(RELAY1, LOW);  // KUNING
  digitalWrite(RELAY2, LOW);  // HIJAU
  digitalWrite(RELAY3, LOW);  // MERAH

  if (moisture < lower) {
    digitalWrite(RELAY3, HIGH);  // MERAH NYALA
  } else if (moisture >= lower && moisture <= upper) {
    digitalWrite(RELAY2, HIGH);  // HIJAU NYALA
  } else {
    digitalWrite(RELAY1, HIGH);  // KUNING NYALA
  }
}

void ekstrakDigit(float nilai, byte *digits) {
  if (nilai < 0) nilai = 0;
  if (nilai > 99.9) nilai = 99.9;
  int intPart = (int)nilai;
  int decPart = (int)((nilai - intPart) * 10 + 0.5);
  if (decPart > 9) decPart = 9;
  digits[0] = (intPart / 10) % 10;
  digits[1] = intPart % 10;
  digits[2] = decPart;
}

void tampilkanSevenSegment(float soil, float suhuGabah, float suhuRuang, float humRuang, float target) {
  byte displayData[TOTAL_DIGITS];

  // Modul 1: Kelembaban Tanah
  byte digitsSoil[3];
  ekstrakDigit(soil, digitsSoil);
  displayData[0] = digitPatterns[digitsSoil[0]];
  displayData[1] = digitPatterns[digitsSoil[1]];
  displayData[2] = digitPatterns[digitsSoil[2]];

  // Modul 2: Suhu Gabah (NTC)
  byte digitsNTC[3];
  ekstrakDigit(suhuGabah, digitsNTC);
  displayData[3] = digitPatterns[digitsNTC[0]];
  displayData[4] = digitPatterns[digitsNTC[1]];
  displayData[5] = digitPatterns[digitsNTC[2]];

  // Modul 3: KELEMBABAN RUANGAN (DHT22) - DITUKAR
  byte digitsHumRuang[3];
  ekstrakDigit(humRuang, digitsHumRuang);
  displayData[6] = digitPatterns[digitsHumRuang[0]];
  displayData[7] = digitPatterns[digitsHumRuang[1]];
  displayData[8] = digitPatterns[digitsHumRuang[2]];

  // Modul 4: SUHU RUANGAN (DHT22) - DITUKAR
  byte digitsSuhuRuang[3];
  ekstrakDigit(suhuRuang, digitsSuhuRuang);
  displayData[9]  = digitPatterns[digitsSuhuRuang[0]];
  displayData[10] = digitPatterns[digitsSuhuRuang[1]];
  displayData[11] = digitPatterns[digitsSuhuRuang[2]];

  // Modul 5: Target Kelembaban
  byte digitsTarget[3];
  ekstrakDigit(target, digitsTarget);
  displayData[12] = digitPatterns[digitsTarget[0]];
  displayData[13] = digitPatterns[digitsTarget[1]];
  displayData[14] = digitPatterns[digitsTarget[2]];

  for (int i = 0; i < TOTAL_DIGITS; i++) {
    if (i % 3 == 1) {
      displayData[i] &= B01111111;
    } else {
      displayData[i] |= B10000000;
    }
  }

  digitalWrite(LOAD_PIN, LOW);
  for (int i = TOTAL_DIGITS - 1; i >= 0; i--) {
    shiftOut(SDI_PIN, SCLK_PIN, MSBFIRST, displayData[i]);
  }
  digitalWrite(LOAD_PIN, HIGH);
  delayMicroseconds(10);
  digitalWrite(LOAD_PIN, LOW);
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

  // Ascending sort (Insertion Sort)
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

  // Ascending sort (Insertion Sort)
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

float hitungKadarAirEksponensial(double medianAdc, float* outPureCurve) {
  double lowH = (calHeightLowCm <= calHeightHighCm) ? calHeightLowCm : calHeightHighCm;
  double highH = (calHeightLowCm <= calHeightHighCm) ? calHeightHighCm : calHeightLowCm;
  double span = highH - lowH;
  double minClamp = (lowH < 25.0) ? lowH : 25.0;
  double maxClamp = (highH > 48.0) ? highH : 48.0;

  double h = constrain((double)currentGrainHeightCm, minClamp, maxClamp);
  double w = (span > 0.01) ? constrain((h - lowH) / span, 0.0, 1.0) : 1.0;

  double pureLow = calALow * exp(calBLow * medianAdc);
  double pureHigh = calAHigh * exp(calBHigh * medianAdc);
  double yLow = pureLow + calOffsetLow;
  double yHigh = pureHigh + calOffsetHigh;

  double pureInterpolated = pureLow + (w * (pureHigh - pureLow));
  if (outPureCurve != nullptr) {
    *outPureCurve = (float)constrain(pureInterpolated, 8.0, 40.0);
  }

  double yFinal = yLow + (w * (yHigh - yLow));
  return (float)constrain(yFinal, 8.0, 40.0);
}

void sampleHardwareSensors100ms() {
  // 1. Sample NTC (Setiap 100 ms)
  samples1Sec_NTCTemp[sampleIndex1Sec] = getNTCTemperatureSample();

  // 2. Sample Soil Moisture (Setiap 100 ms)
  samples1Sec_SoilRaw[sampleIndex1Sec] = analogRead(ANALOG_PIN_MOIS);

  sampleIndex1Sec++;

  // --- SETIAP 1 DETIK (10 SAMPEL NTC/SOIL & 1 BACAAN DHT22) ---
  if (sampleIndex1Sec >= SAMPLES_PER_SECOND) {
    sampleIndex1Sec = 0;

    // Baca DHT22 1x per detik (bukan per 100ms)
    float t1 = dht1.readTemperature();
    float h1 = dht1.readHumidity();
    float t2 = dht2.readTemperature();
    float h2 = dht2.readHumidity();

    if (!isnan(t1)) lastDHTTemp1 = t1;
    if (!isnan(h1)) lastDHTHum1  = h1;
    if (!isnan(t2)) lastDHTTemp2 = t2;
    if (!isnan(h2)) lastDHTHum2  = h2;

    samples5Sec_DHT1Temp[secIndex5Sec] = lastDHTTemp1;
    samples5Sec_DHT1Hum[secIndex5Sec]  = lastDHTHum1;
    samples5Sec_DHT2Temp[secIndex5Sec] = lastDHTTemp2;
    samples5Sec_DHT2Hum[secIndex5Sec]  = lastDHTHum2;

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

      // Hitung Rata-Rata DHT22 #1 & #2 dari 5 sampel detik-an
      float avgDHT1Temp = getAverageFloat(samples5Sec_DHT1Temp, SECONDS_PER_INTERVAL);
      float avgDHT1Hum  = getAverageFloat(samples5Sec_DHT1Hum, SECONDS_PER_INTERVAL);
      float avgDHT2Temp = getAverageFloat(samples5Sec_DHT2Temp, SECONDS_PER_INTERVAL);
      float avgDHT2Hum  = getAverageFloat(samples5Sec_DHT2Hum, SECONDS_PER_INTERVAL);

      bool err1 = isnan(avgDHT1Temp) || isnan(avgDHT1Hum);
      bool err2 = isnan(avgDHT2Temp) || isnan(avgDHT2Hum);

      float avgDHTTemp = NAN, avgDHTHum = NAN;
      if (!err1 && !err2) {
        avgDHTTemp = (avgDHT1Temp + avgDHT2Temp) / 2.0;
        avgDHTHum  = (avgDHT1Hum  + avgDHT2Hum)  / 2.0;
      } else if (!err1 && err2) {
        avgDHTTemp = avgDHT1Temp;
        avgDHTHum  = avgDHT1Hum;
      } else if (err1 && !err2) {
        avgDHTTemp = avgDHT2Temp;
        avgDHTHum  = avgDHT2Hum;
      }

      if (!isnan(avgDHTTemp)) {
        latestRoomTemp = constrain(avgDHTTemp, 0.0, 99.9);
        isRoomTempValid = true;
      } else {
        latestRoomTemp = NAN;
        isRoomTempValid = false;
      }

      if (!isnan(avgDHTHum)) {
        latestRoomHum = constrain(avgDHTHum, 0.0, 99.9);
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

      // Hitung persentase kadar air menggunakan Model Eksponensial + Interpolasi Tinggi (30 cm & 47 cm)
      float pureMoisture = 0.0;
      float calibratedMoist = hitungKadarAirEksponensial((double)packageMedianAdc, &pureMoisture);
      latestRawMoisture = pureMoisture;
      latestMoisture = calibratedMoist;
      isMoistureValid = true;

      // Debug soil moisture setiap 5 detik
      static int debugCounter = 0;
      debugCounter++;
      if (debugCounter >= 5) {
        debugCounter = 0;
        Serial.printf("📊 SOIL DEBUG SPR2 (EXP MODEL h=%.1fcm): MedianADC=%.1f, Pure=%.2f%%, Moisture=%.2f%%\n", 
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

// ==================== SETUP ====================
void setup() {
  Serial.begin(115200);
  
  String btName = String(device_name);
  SerialBT.begin(btName);

  delay(1000);

  Serial.println("\n==========================================");
  Serial.println("ESP32 SPR2 - DHT22 SENSOR + BLUETOOTH + MQTT");
  Serial.printf("📡 Bluetooth Name: %s\n", btName.c_str());
  Serial.println("==========================================\n");

  Serial.printf("📱 Device Name: %s\n", device_name);
  Serial.printf("🔧 Device ID: %s\n", device_id);
  Serial.printf("🏷️  IoT Type: %s\n", iot_type);

  // Konfigurasi LED WiFi
  pinMode(LED_WIFI, OUTPUT);
  digitalWrite(LED_WIFI, LOW);

  // Inisialisasi I2C & ADC
  Wire.begin();
  analogReadResolution(12);
  analogSetAttenuation(ADC_11db);  // PERBAIKAN: Penting untuk pembacaan analog yang akurat
  pinMode(ANALOG_PIN_NTC, INPUT);
  pinMode(ANALOG_PIN_MOIS, INPUT);

  // Inisialisasi Relay
  pinMode(RELAY1, OUTPUT);  // KUNING
  pinMode(RELAY2, OUTPUT);  // HIJAU
  pinMode(RELAY3, OUTPUT);  // MERAH
  digitalWrite(RELAY1, LOW);
  digitalWrite(RELAY2, LOW);
  digitalWrite(RELAY3, LOW);

  // Inisialisasi Seven Segment
  pinMode(SDI_PIN, OUTPUT);
  pinMode(SCLK_PIN, OUTPUT);
  pinMode(LOAD_PIN, OUTPUT);
  digitalWrite(LOAD_PIN, LOW);

  // Inisialisasi DHT22
  dht1.begin();
  dht2.begin();
  statusSensor1 = true;
  statusSensor2 = true;
  Serial.println("✅ Sensor DHT22 #1 (Pin 4) & #2 (Pin 5) Terinisialisasi");

  // Initialize Preferences
  preferences.begin("iot_device", false);
  
  loadClaimState();
  loadPairingState();
  loadCalibrationState();
  loadTargetState();
  loadWifiConfig();
  
  setupTopics();
  
  if (wifi_configured && wifi_ssid.length() > 0) {
    setupWiFiFromPreferences();
  } else {
    Serial.println("\n⚠️ WiFi not configured yet!");
    Serial.println("📝 Format: ssid\"nama wifi\", pw\"password wifi\"\n");
  }
  
  setupMQTT();
  
  configTime(7 * 3600, 0, "pool.ntp.org", "time.nist.gov");
  
  Serial.println("\n✅ Setup completed!");
  printCurrentMode();
  Serial.println("\n💡 Commands available via Serial Monitor & Bluetooth:");
  Serial.println("   • ssid\"nama wifi\", pw\"password\" - Configure WiFi");
  Serial.println("   • status - Show device status");
  Serial.println("   • reset - Reset all data and restart");
  Serial.println("   • clear - Clear preferences only");
  Serial.println("   • wifi_clear - Clear saved WiFi configuration");
  Serial.println("   • calib X - Set calibration offset (-50 to 50)");
  Serial.println("   • target X - Set target moisture (1 to 100)");
  Serial.println("   • target_reset - Reset target to default 12%");
  Serial.println("   • c - Calibrate soil moisture sensor");
  Serial.println("   • RELAY1 (Pin 26) = KUNING");
  Serial.println("   • RELAY2 (Pin 27) = HIJAU");
  Serial.println("   • RELAY3 (Pin 14) = MERAH");
  Serial.println("==========================================\n");
}

void setupTopics() {
  claimPingTopic = String("proyek-dua/iot/claim_device/") + iot_type + "/" + device_id;
  claimCommandTopic = String("proyek-dua/iot/claim_command/") + iot_type + "/" + device_id;
  claimResponseTopic = String("proyek-dua/iot/claim_response/") + iot_type + "/" + device_id;
  
  calibrationCommandTopic = String("proyek-dua/iot/calibration/") + iot_type + "/" + device_id + "/+";
  calibrationResponseTopic = String("proyek-dua/iot/calibration/response/") + iot_type + "/" + device_id;
  
  targetCommandTopic = String("proyek-dua/iot/target/") + iot_type + "/" + device_id + "/+";
  targetResponseTopic = String("proyek-dua/iot/target/response/") + iot_type + "/" + device_id;
  
  if (isClaimed && partner_id.length() > 0) {
    deviceStatusTopic = String("proyek-dua/iot/status/") + iot_type + "/" + device_id + "/" + partner_id;
    deviceCommandTopic = String("proyek-dua/iot/pairing/") + iot_type + "/" + device_id + "/" + partner_id;
    deviceResponseTopic = String("proyek-dua/iot/pairing/response/") + iot_type + "/" + device_id + "/" + partner_id;
    devicePairingStatusTopic = String("proyek-dua/iot/pairing/status/") + iot_type + "/" + device_id + "/" + partner_id;
    sensorTopicPrefix = String("proyek-dua/iot/sensor/") + iot_type + "/" + device_id + "/" + partner_id;
    
    calibrationResponseTopic = String("proyek-dua/iot/calibration/response/") + iot_type + "/" + device_id + "/" + partner_id;
    targetResponseTopic = String("proyek-dua/iot/target/response/") + iot_type + "/" + device_id + "/" + partner_id;
  } else {
    deviceStatusTopic = "";
    deviceCommandTopic = "";
    deviceResponseTopic = "";
    devicePairingStatusTopic = "";
    sensorTopicPrefix = "";
    calibrationResponseTopic = String("proyek-dua/iot/calibration/response/") + iot_type + "/" + device_id;
    targetResponseTopic = String("proyek-dua/iot/target/response/") + iot_type + "/" + device_id;
  }
}

// ==================== WIFI CONFIGURATION ====================

void saveWifiConfig() {
  preferences.putString("wifi_ssid", wifi_ssid);
  preferences.putString("wifi_password", wifi_password);
  preferences.putBool("wifi_configured", wifi_configured);
  Serial.println("💾 WiFi configuration saved to Preferences");
}

void loadWifiConfig() {
  wifi_ssid = preferences.getString("wifi_ssid", "");
  wifi_password = preferences.getString("wifi_password", "");
  wifi_configured = preferences.getBool("wifi_configured", false);
}

void setupWiFiFromPreferences() {
  if (!wifi_configured || wifi_ssid.length() == 0) return;
  
  Serial.printf("\n📡 Connecting to WiFi: '%s'\n", wifi_ssid.c_str());
  WiFi.begin(wifi_ssid.c_str(), wifi_password.c_str());
  
  int attempts = 0;
  while (WiFi.status() != WL_CONNECTED && attempts < 40) {
    delay(500);
    Serial.print(".");
    attempts++;
  }
  
  if (WiFi.status() == WL_CONNECTED) {
    Serial.println("\n✓ WiFi connected!");
    Serial.printf("  IP Address: %s\n", WiFi.localIP().toString().c_str());
    digitalWrite(LED_WIFI, HIGH);  // LED menyala saat WiFi terhubung
    wifi_connecting = false;
  } else {
    Serial.println("\n✗ WiFi connection failed!");
    digitalWrite(LED_WIFI, LOW);
    wifi_connecting = false;
  }
}

void handleWifiConfiguration(String input) {
  input.trim();
  int ssidStart = input.indexOf("ssid\"");
  int pwStart = input.indexOf("pw\"");
  
  if (ssidStart == -1 || pwStart == -1) return;
  
  int ssidQuoteStart = ssidStart + 5;
  int ssidQuoteEnd = input.indexOf("\"", ssidQuoteStart);
  if (ssidQuoteEnd > ssidQuoteStart) {
    wifi_ssid = input.substring(ssidQuoteStart, ssidQuoteEnd);
    wifi_ssid.trim();
  }
  
  int pwQuoteStart = pwStart + 3;
  int pwQuoteEnd = input.indexOf("\"", pwQuoteStart);
  if (pwQuoteEnd > pwQuoteStart) {
    wifi_password = input.substring(pwQuoteStart, pwQuoteEnd);
  }
  
  if (wifi_ssid.length() == 0) return;
  
  wifi_configured = true;
  saveWifiConfig();
  
  WiFi.disconnect(true);
  delay(1000);
  setupWiFiFromPreferences();
  
  if (WiFi.status() == WL_CONNECTED) {
    if (mqttClient.connected()) mqttClient.disconnect();
    setupMQTT();
  }
}

void updateLEDStatus() {
  static unsigned long lastBlinkTime = 0;
  static bool ledState = LOW;

  if (WiFi.status() != WL_CONNECTED) {
    // 1. Tidak terkoneksi WiFi: LED MATI
    digitalWrite(LED_WIFI, LOW);
  } else if (mqttClient.connected()) {
    // 2. Terkoneksi WiFi DAN MQTT Broker: LED NYALA TERUS
    digitalWrite(LED_WIFI, HIGH);
  } else {
    // 3. Terkoneksi WiFi TAPI TIDAK terhubung ke MQTT Broker: KEDAP-KEDIP (500ms)
    if (millis() - lastBlinkTime >= 500) {
      lastBlinkTime = millis();
      ledState = !ledState;
      digitalWrite(LED_WIFI, ledState);
    }
  }
}

void maintainWiFiConnection() {
  if (WiFi.status() != WL_CONNECTED) {
    if (!wifi_connecting && (millis() - lastWifiAttempt > WIFI_RECONNECT_INTERVAL)) {
      wifi_connecting = true;
      lastWifiAttempt = millis();
      if (wifi_configured && wifi_ssid.length() > 0) {
        WiFi.begin(wifi_ssid.c_str(), wifi_password.c_str());
      } else {
        wifi_connecting = false;
      }
    }
    
    if (WiFi.status() == WL_CONNECTED) {
      wifi_connecting = false;
      if (!mqttClient.connected()) connectMQTT();
    } else if (wifi_connecting && (millis() - lastWifiAttempt > 15000)) {
      wifi_connecting = false;
    }
  }
}

// ==================== MQTT CONNECTION ====================

void setupMQTT() {
  if (WiFi.status() != WL_CONNECTED) return;
  mqttClient.setServer(mqtt_broker, mqtt_port);
  mqttClient.setCallback(mqttCallback);
  mqttClient.setKeepAlive(60);
  mqttClient.setSocketTimeout(10);
  mqttClient.setBufferSize(2048);
  connectMQTT();
}

bool connectMQTT() {
  if (mqttClient.connected()) return true;
  if (WiFi.status() != WL_CONNECTED) return false;
  
  String clientId = String(device_name) + "_" + String(device_id);
  if (mqttClient.connect(clientId.c_str())) {
    updateSubscriptions();
    mqttClient.loop();
    return true;
  } else {
    return false;
  }
}

void maintainMQTTConnection() {
  if (WiFi.status() != WL_CONNECTED) return;
  unsigned long now = millis();
  if (!mqttClient.connected()) {
    if (now - lastReconnectAttempt > RECONNECT_INTERVAL_MS) {
      lastReconnectAttempt = now;
      connectMQTT();
    }
  }
}

void updateSubscriptions() {
  if (!mqttClient.connected()) return;
  
  String calibrationWildcard = String("proyek-dua/iot/calibration/") + iot_type + "/" + device_id + "/+";
  mqttClient.subscribe(calibrationWildcard.c_str(), 1);
  
  String targetWildcard = String("proyek-dua/iot/target/") + iot_type + "/" + device_id + "/+";
  mqttClient.subscribe(targetWildcard.c_str(), 1);
  
  mqttClient.subscribe(claimCommandTopic.c_str(), 1);
  if (isClaimed && deviceCommandTopic.length() > 0) {
    mqttClient.subscribe(deviceCommandTopic.c_str(), 1);
  }
}

// ==================== MQTT CALLBACK ====================

void mqttCallback(char* topic, byte* payload, unsigned int length) {
  messageCount++;
  String receivedTopic = String(topic);
  
  char messageBuffer[length + 1];
  for (unsigned int i = 0; i < length; i++) {
    messageBuffer[i] = (char)payload[i];
  }
  messageBuffer[length] = '\0';
  String message = String(messageBuffer);
  
  DynamicJsonDocument doc(1024);
  DeserializationError error = deserializeJson(doc, message);
  
  if (!error) {
    JsonObject deviceInfo = doc["device_info"];
    if (!deviceInfo.isNull()) {
      String expectedDeviceName = getValueAsString(deviceInfo["expected_device_name"]);
      if (receivedTopic != claimCommandTopic && expectedDeviceName.length() > 0 && expectedDeviceName != String(device_name)) {
        Serial.printf("\n📨 MQTT Message received on: %s\n", receivedTopic.c_str());
        Serial.printf("   Message: %s\n", message.c_str());
        Serial.println("⚠️ Message ignored - Device name mismatch!");
        return;
      }
    }
  }
  
  Serial.printf("\n📨 MQTT Message received on: %s\n", receivedTopic.c_str());
  Serial.printf("   Message: %s\n", message.c_str());
  
  if (receivedTopic.indexOf("/target/") > 0 && (receivedTopic.indexOf(String("/") + device_id + "/") > 0 || receivedTopic.endsWith(String("/") + device_id))) {
    handleTargetCommand(message);
    return;
  }
  
  if (receivedTopic.indexOf("/calibration/") > 0 && (receivedTopic.indexOf(String("/") + device_id + "/") > 0 || receivedTopic.endsWith(String("/") + device_id))) {
    handleCalibrationCommand(message);
    return;
  }
  
  if (receivedTopic == claimCommandTopic) {
    handleClaimCommand(message);
    return;
  }
  
  if (isClaimed && receivedTopic == deviceCommandTopic) {
    handleDeviceCommand(message);
    return;
  }
}

// ==================== CLAIM HANDLER ====================

void handleClaimCommand(String message) {
  Serial.println("\n🔗 PROCESSING CLAIM COMMAND");
  
  if (isClaimed) {
    sendClaimResponse("", false, "Device already claimed");
    return;
  }
  
  DynamicJsonDocument doc(1024);
  DeserializationError error = deserializeJson(doc, message);
  if (error) {
    sendClaimResponse("", false, "Invalid JSON format");
    return;
  }
  
  String requestId = doc["request_id"] | "";
  String action = doc["action"] | "";
  if (action != "claim") return;
  
  if (requestId.length() > 0 && lastReceivedClaimRequestId == requestId) return;
  if (requestId.length() > 0) lastReceivedClaimRequestId = requestId;
  
  JsonObject claimInfo = doc["claim_info"];
  if (claimInfo.isNull()) {
    sendClaimResponse(requestId, false, "claim_info missing");
    return;
  }
  
  JsonObject deviceInfo = doc["device_info"];
  String expectedDeviceName = getValueAsString(deviceInfo["expected_device_name"]);
  String newPartnerId = getValueAsString(claimInfo["partner_id"]);
  String newClientId = getValueAsString(claimInfo["client_id"]);
  String newRmuName = getValueAsString(claimInfo["rmu_name"]);
  
  if (expectedDeviceName.length() > 0 && expectedDeviceName != String(device_name)) {
    verificationFailCount++;
    sendClaimResponse(requestId, false, "Device name mismatch");
    if (verificationFailCount >= MAX_VERIFICATION_FAIL) resetDevice();
    return;
  }
  
  if (newPartnerId.length() == 0) {
    sendClaimResponse(requestId, false, "Invalid partner_id");
    return;
  }
  
  partner_id = newPartnerId;
  client_id = newClientId;
  rmu_name = newRmuName;
  isClaimed = true;
  verificationFailCount = 0;
  saveClaimState();
  
  updateTopicsAfterClaim();
  updateSubscriptions();
  Serial.println("✅ CLAIM SUCCESSFUL!");
  sendClaimResponse(requestId, true, "");
}

// ==================== TARGET HANDLER ====================

void handleTargetCommand(String message) {
  Serial.println("\n🎯 PROCESSING TARGET COMMAND");
  
  DynamicJsonDocument doc(1024);
  DeserializationError error = deserializeJson(doc, message);
  if (error) {
    sendTargetResponse("", false, "Invalid JSON format");
    return;
  }
  
  String requestId = doc["request_id"] | "";
  String action = doc["action"] | "";
  if (action != "set_target") return;
  
  if (requestId.length() > 0 && lastReceivedTargetRequestId == requestId) return;
  if (requestId.length() > 0) lastReceivedTargetRequestId = requestId;
  
  JsonObject deviceInfo = doc["device_info"];
  String expectedDeviceName = getValueAsString(deviceInfo["expected_device_name"]);
  
  if (expectedDeviceName.length() > 0 && expectedDeviceName != String(device_name)) {
    verificationFailCount++;
    sendTargetResponse(requestId, false, "Device name mismatch");
    if (verificationFailCount >= MAX_VERIFICATION_FAIL) resetDevice();
    return;
  }
  
  float newTargetMoisture = doc["target_moisture"] | 12.0;
  String dryerId = doc["dryer_id"] | "";
  
  if (newTargetMoisture < 1 || newTargetMoisture > 100) {
    sendTargetResponse(requestId, false, "Target moisture out of range");
    return;
  }
  if (dryerId.length() == 0) {
    sendTargetResponse(requestId, false, "dryer_id is required");
    return;
  }
  
  targetMoisture = newTargetMoisture;
  currentDryerId = dryerId;
  hasReceivedTarget = true;

  if (doc.containsKey("grain_height_cm") && doc["grain_height_cm"].as<float>() > 0) {
    double minH = (calHeightLowCm < 25.0) ? calHeightLowCm : 25.0;
    double maxH = (calHeightHighCm > 48.0) ? calHeightHighCm : 48.0;
    currentGrainHeightCm = constrain(doc["grain_height_cm"].as<float>(), (float)minH, (float)maxH);
    saveCalibrationState();
  }
  
  saveTargetState();
  Serial.printf("✅ TARGET SAVED: %.2f%%, Height: %.1f cm, Dryer: %s\n", newTargetMoisture, currentGrainHeightCm, dryerId.c_str());
  
  sendTargetResponse(requestId, true, "");
  verificationFailCount = 0;
}

// ==================== CALIBRATION HANDLER ====================

void handleCalibrationCommand(String message) {
  Serial.println("\n🔧 PROCESSING CALIBRATION COMMAND");
  
  DynamicJsonDocument doc(2048);
  DeserializationError error = deserializeJson(doc, message);
  if (error) {
    sendCalibrationResponse("", false, "Invalid JSON format", 0);
    return;
  }
  
  String requestId = doc["request_id"] | "";
  String action = doc["action"] | "";
  if (action != "calibrate_moisture" && action != "mode_b" && action != "mode_a") return;
  
  if (requestId.length() > 0 && lastReceivedCalibrationRequestId == requestId) return;
  if (requestId.length() > 0) lastReceivedCalibrationRequestId = requestId;
  
  JsonObject deviceInfo = doc["device_info"];
  String expectedDeviceName = getValueAsString(deviceInfo["expected_device_name"]);
  
  if (expectedDeviceName.length() > 0 && expectedDeviceName != String(device_name)) {
    verificationFailCount++;
    sendCalibrationResponse(requestId, false, "Device name mismatch", 0);
    if (verificationFailCount >= MAX_VERIFICATION_FAIL) resetDevice();
    return;
  }
  
  JsonObject calibrationInfo = doc["calibration_info"];
  if (calibrationInfo.isNull()) {
    sendCalibrationResponse(requestId, false, "calibration_info missing", 0);
    return;
  }
  
  String sensorType = calibrationInfo["sensor_type"] | "moisture";
  if (sensorType != "moisture") {
    sendCalibrationResponse(requestId, false, "Unsupported sensor type: " + sensorType, 0);
    return;
  }

  float appliedOffset = moistureCalibrationOffset;

  if (action == "mode_a" || action == "mode_b") {
    if (calibrationInfo.containsKey("profiles")) {
      JsonObject profLow = calibrationInfo["profiles"]["low"];
      if (profLow.isNull()) profLow = calibrationInfo["profiles"]["30"];
      if (!profLow.isNull()) {
        if (profLow.containsKey("height_cm")) calHeightLowCm = profLow["height_cm"].as<double>();
        if (profLow.containsKey("A")) calALow = profLow["A"].as<double>();
        if (profLow.containsKey("B")) calBLow = profLow["B"].as<double>();
        if (profLow.containsKey("offset")) calOffsetLow = profLow["offset"].as<double>();
      }

      JsonObject profHigh = calibrationInfo["profiles"]["high"];
      if (profHigh.isNull()) profHigh = calibrationInfo["profiles"]["47"];
      if (!profHigh.isNull()) {
        if (profHigh.containsKey("height_cm")) calHeightHighCm = profHigh["height_cm"].as<double>();
        if (profHigh.containsKey("A")) calAHigh = profHigh["A"].as<double>();
        if (profHigh.containsKey("B")) calBHigh = profHigh["B"].as<double>();
        if (profHigh.containsKey("offset")) calOffsetHigh = profHigh["offset"].as<double>();
      }
    } else if (calibrationInfo.containsKey("A") && calibrationInfo.containsKey("B")) {
      double tinggi = calibrationInfo["tinggi"] | calHeightHighCm;
      double midHeight = (calHeightLowCm + calHeightHighCm) / 2.0;
      double newA = calibrationInfo["A"].as<double>();
      double newB = calibrationInfo["B"].as<double>();
      double newOff = calibrationInfo.containsKey("offset")
          ? calibrationInfo["offset"].as<double>()
          : (double)(calibrationInfo["calibration_offset"] | 0.0);

      if (tinggi <= midHeight) {
        calHeightLowCm = tinggi;
        calALow = newA;
        calBLow = newB;
        calOffsetLow = newOff;
      } else {
        calHeightHighCm = tinggi;
        calAHigh = newA;
        calBHigh = newB;
        calOffsetHigh = newOff;
      }
    }

    if (calibrationInfo.containsKey("height_cm")) {
      double maxH = (calHeightHighCm > 48.0) ? calHeightHighCm : 48.0;
      double minH = (calHeightLowCm < 25.0) ? calHeightLowCm : 25.0;
      currentGrainHeightCm = constrain(calibrationInfo["height_cm"].as<float>(), (float)minH, (float)maxH);
    }

    double midHeight = (calHeightLowCm + calHeightHighCm) / 2.0;
    appliedOffset = ((double)currentGrainHeightCm <= midHeight) ? (float)calOffsetLow : (float)calOffsetHigh;
    moistureCalibrationOffset = appliedOffset;
  } else {
    float newOffset = calibrationInfo["calibration_offset"] | 0.0;
    if (newOffset < -50 || newOffset > 50) {
      sendCalibrationResponse(requestId, false, "Offset out of range", 0);
      return;
    }
    moistureCalibrationOffset = newOffset;
    calOffsetLow = (double)newOffset;
    calOffsetHigh = (double)newOffset;
    appliedOffset = newOffset;
  }
  
  saveCalibrationState();
  Serial.printf("✅ CALIBRATION SAVED (%s): low(%.1fcm)[A=%.2f, B=%.6f, off=%.2f] | high(%.1fcm)[A=%.2f, B=%.6f, off=%.2f] | h=%.1fcm\n",
                action.c_str(), calHeightLowCm, calALow, calBLow, calOffsetLow, calHeightHighCm, calAHigh, calBHigh, calOffsetHigh, currentGrainHeightCm);
  
  sendCalibrationResponse(requestId, true, "", appliedOffset);
  verificationFailCount = 0;
}

// ==================== DEVICE COMMAND HANDLER ====================

void handleDeviceCommand(String message) {
  Serial.println("\n📦 PROCESSING DEVICE COMMAND");
  
  if (!isClaimed) {
    sendDeviceResponse("", false, "Device not claimed");
    return;
  }
  
  DynamicJsonDocument doc(2048);
  DeserializationError error = deserializeJson(doc, message);
  if (error) {
    sendDeviceResponse("", false, "Invalid JSON format");
    return;
  }
  
  String requestId = doc["request_id"] | "";
  String action = doc["action"] | "";
  if (requestId == "" || action == "") return;
  if (lastReceivedPairRequestId == requestId) return;
  lastReceivedPairRequestId = requestId;
  
  if (action == "pair") {
    JsonObject deviceInfo = doc["device_info"];
    String expectedDeviceName = getValueAsString(deviceInfo["expected_device_name"]);
    
    if (expectedDeviceName.length() > 0 && expectedDeviceName != String(device_name)) {
      verificationFailCount++;
      sendDeviceResponse(requestId, false, "Device name mismatch");
      if (verificationFailCount >= MAX_VERIFICATION_FAIL) resetDevice();
      return;
    }
    verificationFailCount = 0;
    handlePair(requestId, doc);
  } else if (action == "unpair") {
    handleUnpair(requestId, doc);
  } else {
    sendDeviceResponse(requestId, false, "Unknown action");
  }
}

void handlePair(String requestId, DynamicJsonDocument& doc) {
  if (isPaired) {
    isPaired = false;
    pairedBedDryerId = "";
    pairedWarehouseId = "";
    pairedPairingId = "";
    savePairingState();
    sendPairingStatus();
    delay(500);
  }
  
  JsonObject pairingInfo = doc["pairing_info"];
  if (pairingInfo.isNull()) {
    sendDeviceResponse(requestId, false, "pairing_info missing");
    return;
  }
  
  pairedPairingId = getValueAsString(pairingInfo["device_pairing_id"]);
  pairedBedDryerId = getValueAsString(pairingInfo["bed_dryer_id"]);
  pairedWarehouseId = getValueAsString(pairingInfo["warehouse_id"]);
  
  if (pairedPairingId.length() > 0 && pairedBedDryerId.length() > 0) {
    isPaired = true;
    savePairingState();
    Serial.println("✅ PAIRING SUCCESSFUL!");
    sendDeviceResponse(requestId, true, "");
    sendPairingStatus();
    lastAction = millis();
  } else {
    sendDeviceResponse(requestId, false, "Missing required data");
  }
}

void handleUnpair(String requestId, DynamicJsonDocument& doc) {
  if (!isPaired) {
    sendDeviceResponse(requestId, false, "Device not paired");
    return;
  }
  
  isPaired = false;
  pairedBedDryerId = "";
  pairedWarehouseId = "";
  pairedPairingId = "";
  
  savePairingState();
  Serial.println("✅ DEVICE UNPAIRED");
  sendDeviceResponse(requestId, true, "");
  sendPairingStatus();
  lastAction = millis();
}

// ==================== SEND FUNCTIONS ====================

void sendClaimResponse(String requestId, bool success, String errorMessage) {
  if (!mqttClient.connected() || WiFi.status() != WL_CONNECTED) {
    if (WiFi.status() == WL_CONNECTED) connectMQTT();
    else return;
  }
  
  DynamicJsonDocument response(512);
  if (requestId.length() > 0) response["request_id"] = requestId;
  response["status"] = success ? "success" : "failed";
  response["timestamp"] = getCurrentTimestamp();
  
  JsonObject data = response.createNestedObject("data");
  data["partner_id"] = partner_id;
  data["iot_device_id"] = device_id;
  data["device_name"] = device_name;
  data["iot_type"] = iot_type;
  
  if (success) {
    data["client_id"] = client_id;
    data["rmu_name"] = rmu_name;
    data["claimed"] = true;
  }
  if (!success && errorMessage.length() > 0) {
    data["message"] = errorMessage;
  }
  
  String output;
  serializeJson(response, output);
  mqttClient.publish(claimResponseTopic.c_str(), output.c_str(), false);
  mqttClient.loop();
}

void sendTargetResponse(String requestId, bool success, String errorMessage) {
  if (!mqttClient.connected() || WiFi.status() != WL_CONNECTED) return;
  
  DynamicJsonDocument response(512);
  if (requestId.length() > 0) response["request_id"] = requestId;
  response["status"] = success ? "success" : "failed";
  response["timestamp"] = getCurrentTimestamp();
  
  JsonObject data = response.createNestedObject("data");
  data["sensor_type"] = "moisture";
  data["iot_device_id"] = device_id;
  data["device_name"] = device_name;
  
  if (success) {
    data["target_moisture"] = targetMoisture;
    data["dryer_id"] = currentDryerId;
    data["applied_at"] = getCurrentTimestamp();
    data["target_set"] = true;
  }
  if (!success && errorMessage.length() > 0) {
    data["message"] = errorMessage;
  }
  
  String output;
  serializeJson(response, output);
  mqttClient.publish(targetResponseTopic.c_str(), output.c_str(), false);
  mqttClient.loop();
}

void sendCalibrationResponse(String requestId, bool success, String errorMessage, float newOffset) {
  if (!mqttClient.connected() || WiFi.status() != WL_CONNECTED) return;
  
  DynamicJsonDocument response(512);
  if (requestId.length() > 0) response["request_id"] = requestId;
  response["status"] = success ? "success" : "failed";
  response["timestamp"] = getCurrentTimestamp();
  
  JsonObject data = response.createNestedObject("data");
  data["sensor_type"] = "moisture";
  data["iot_device_id"] = device_id;
  data["device_name"] = device_name;
  
  if (success) {
    data["calibration_offset"] = newOffset;
    data["applied_at"] = getCurrentTimestamp();
    data["calibrated"] = true;
  }
  if (!success && errorMessage.length() > 0) {
    data["message"] = errorMessage;
  }
  
  String output;
  serializeJson(response, output);
  mqttClient.publish(calibrationResponseTopic.c_str(), output.c_str(), false);
  mqttClient.loop();
}

void sendDeviceResponse(String requestId, bool success, String errorMessage) {
  if (!mqttClient.connected() || deviceResponseTopic.length() == 0) return;
  
  DynamicJsonDocument response(512);
  response["request_id"] = requestId;
  response["status"] = success ? "success" : "failed";
  response["timestamp"] = getCurrentTimestamp();
  
  JsonObject data = response.createNestedObject("data");
  if (!success && errorMessage.length() > 0) data["message"] = errorMessage;
  
  if (success && isPaired) {
    data["bed_dryer_id"] = pairedBedDryerId;
    data["warehouse_id"] = pairedWarehouseId;
    data["device_pairing_id"] = pairedPairingId;
    data["paired"] = true;
  }
  if (success && !isPaired) {
    data["paired"] = false;
  }
  
  String output;
  serializeJson(response, output);
  mqttClient.publish(deviceResponseTopic.c_str(), output.c_str(), false);
  mqttClient.loop();
}

void sendPairingStatus() {
  if (!mqttClient.connected() || !isClaimed) return;
  if (devicePairingStatusTopic.length() == 0) return;
  
  DynamicJsonDocument status(256);
  status["paired"] = isPaired;
  status["claimed"] = isClaimed;
  status["timestamp"] = getCurrentTimestamp();
  status["device_id"] = device_id;
  status["device_name"] = device_name;
  status["partner_id"] = partner_id;
  status["client_id"] = client_id;
  status["rmu_name"] = rmu_name;
  
  if (isPaired) {
    status["bed_dryer_id"] = pairedBedDryerId;
    status["warehouse_id"] = pairedWarehouseId;
    status["device_pairing_id"] = pairedPairingId;
  }
  
  String output;
  serializeJson(status, output);
  mqttClient.publish(devicePairingStatusTopic.c_str(), output.c_str(), false);
  mqttClient.loop();
}

void sendClaimPingPeriodic() {
  if (!mqttClient.connected() || isClaimed) return;
  if (WiFi.status() != WL_CONNECTED) return;
  
  DynamicJsonDocument ping(256);
  ping["action"] = "ping";
  ping["device_name"] = device_name;
  ping["device_id"] = device_id;
  ping["iot_type"] = iot_type;
  ping["timestamp"] = getCurrentTimestamp();
  ping["rssi"] = WiFi.RSSI();
  
  String output;
  serializeJson(ping, output);
  mqttClient.publish(claimPingTopic.c_str(), output.c_str(), false);
  mqttClient.loop();
}

void sendDeviceStatusPeriodic() {
  if (!mqttClient.connected() || !isClaimed || isPaired) return;
  if (deviceStatusTopic.length() == 0) return;
  
  DynamicJsonDocument status(256);
  status["status"] = "online";
  status["online"] = true;
  status["paired"] = false;
  status["claimed"] = true;
  status["timestamp"] = getCurrentTimestamp();
  status["rssi"] = WiFi.RSSI();
  status["device_name"] = device_name;
  status["device_id"] = device_id;
  status["partner_id"] = partner_id;
  status["client_id"] = client_id;
  status["rmu_name"] = rmu_name;
  
  String output;
  serializeJson(status, output);
  mqttClient.publish(deviceStatusTopic.c_str(), output.c_str(), false);
  mqttClient.loop();
}

void sendSensorDataPeriodic() {
  if (!mqttClient.connected() || !isPaired) return;
  if (sensorTopicPrefix.length() == 0) return;
  
  String sensorTopic = sensorTopicPrefix + "/" + pairedPairingId;
  
  DynamicJsonDocument doc(2048);
  
  doc["device_id"] = device_id;
  doc["date"] = getCurrentDate();
  doc["time"] = getCurrentTime();
  
  // 1. Kelembaban Gabah/Tanah (Model Eksponensial + Median ADC + Paket Audit 5 Detik)
  if (isMoistureValid && !isnan(latestMoisture)) {
    doc["moisture"] = round(latestMoisture * 100.0) / 100.0;
    doc["moisture_raw"] = round(latestRawMoisture * 100.0) / 100.0;
    doc["median_adc"] = round(latestMedianAdc * 100.0) / 100.0;
  } else {
    doc["moisture"] = nullptr;
    doc["moisture_raw"] = nullptr;
    doc["median_adc"] = nullptr;
  }
  doc["moisture_offset"] = moistureCalibrationOffset;
  doc["grain_height_cm"] = round(currentGrainHeightCm * 10.0) / 10.0;

  if (hasRawPackageReady) {
    JsonObject sortedObj = doc.createNestedObject("sorted_medians");
    JsonArray sortedArr = sortedObj.createNestedArray("sorted_adc");
    for (int i = 0; i < SECONDS_PER_INTERVAL; i++) {
      if (!isnan(sortedMedians5Sec_Soil[i])) {
        sortedArr.add(round(sortedMedians5Sec_Soil[i] * 100.0) / 100.0);
      }
    }
    sortedObj["time"] = lastPackageTime;

    JsonArray rawSamplesArr = doc.createNestedArray("raw_samples");
    for (int s = 0; s < SECONDS_PER_INTERVAL; s++) {
      JsonObject secObj = rawSamplesArr.createNestedObject();
      JsonArray adcArr = secObj.createNestedArray("adc");
      for (int k = 0; k < SAMPLES_PER_SECOND; k++) {
        if (rawSamples5Sec_Soil[s][k] >= 0) {
          adcArr.add(rawSamples5Sec_Soil[s][k]);
        } else {
          adcArr.add(nullptr);
        }
      }
      secObj["time"] = rawSampleTimes5Sec[s];
    }
  }

  // 2. Suhu Gabah (NTC Pin 36)
  if (isGrainTempValid && !isnan(latestGrainTemp)) {
    doc["grain_temperature"] = round(latestGrainTemp * 100.0) / 100.0;
  } else {
    doc["grain_temperature"] = nullptr;
  }

  // 3. Suhu Ruangan (DHT22 Rata-Rata)
  if (isRoomTempValid && !isnan(latestRoomTemp)) {
    doc["room_temperature"] = round(latestRoomTemp * 100.0) / 100.0;
  } else {
    doc["room_temperature"] = nullptr;
  }

  // 4. Kelembaban Ruangan (DHT22 Rata-Rata)
  if (isRoomHumValid && !isnan(latestRoomHum)) {
    doc["room_humidity"] = round(latestRoomHum * 100.0) / 100.0;
  } else {
    doc["room_humidity"] = nullptr;
  }

  // 5. Target Moisture & Dryer ID
  if (hasReceivedTarget) {
    doc["target_moisture"] = targetMoisture;
    doc["dryer_id"] = currentDryerId;
    doc["target_set"] = true;
  } else {
    doc["target_set"] = false;
  }
  
  doc["rssi"] = WiFi.RSSI();
  
  String output;
  serializeJson(doc, output);
  
  if (mqttClient.publish(sensorTopic.c_str(), output.c_str(), false)) {
    Serial.printf("📡 SPR2 Telemetry Sent: Moist: %.2f%% | Grain: %.2f°C | Room: %.2f°C | Hum: %.2f%%\n",
                  latestMoisture, latestGrainTemp, latestRoomTemp, latestRoomHum);
  }
}

// ==================== HELPER FUNCTIONS ====================

String getValueAsString(JsonVariant value) {
  if (value.isNull()) return "";
  if (value.is<String>()) return value.as<String>();
  if (value.is<int>()) return String(value.as<int>());
  if (value.is<float>()) return String(value.as<float>());
  return "";
}

String getCurrentTimestamp() {
  struct tm timeinfo;
  char buffer[30];
  if (getLocalTime(&timeinfo, 2000)) {
    strftime(buffer, sizeof(buffer), "%Y-%m-%dT%H:%M:%S", &timeinfo);
  } else {
    snprintf(buffer, sizeof(buffer), "%sT%s", getCurrentDate().c_str(), getCurrentTime().c_str());
  }
  return String(buffer);
}

String getCurrentDate() {
  struct tm timeinfo;
  char buffer[11];
  if (getLocalTime(&timeinfo, 2000)) {
    strftime(buffer, sizeof(buffer), "%Y-%m-%d", &timeinfo);
  } else {
    snprintf(buffer, sizeof(buffer), "2024-01-01");
  }
  return String(buffer);
}

String getCurrentTime() {
  struct tm timeinfo;
  char buffer[9];
  if (getLocalTime(&timeinfo, 2000)) {
    strftime(buffer, sizeof(buffer), "%H:%M:%S", &timeinfo);
  } else {
    snprintf(buffer, sizeof(buffer), "00:00:00");
  }
  return String(buffer);
}

void printCurrentMode() {
  Serial.println("\n📡 CURRENT MODE:");
  Serial.println("─────────────────────────────────────");
  if (!isClaimed) {
    Serial.println("   Mode: CLAIM MODE (Waiting for claim)");
  } else if (isClaimed && !isPaired) {
    Serial.println("   Mode: DEVICE STATUS MODE (Claimed, not paired)");
    Serial.printf("   Partner ID: %s\n", partner_id.c_str());
  } else if (isPaired) {
    Serial.println("   Mode: SENSOR MODE (Fully paired)");
    Serial.printf("   Pairing ID: %s\n", pairedPairingId.c_str());
  }
  Serial.println("─────────────────────────────────────");
  Serial.printf("   Target Moisture: %.2f%%\n", targetMoisture);
  Serial.printf("   Calibration Offset: %.2f\n", moistureCalibrationOffset);
}

// ==================== PREFERENCES STORAGE ====================

void saveClaimState() {
  preferences.putBool("claimed", isClaimed);
  preferences.putString("partner_id", partner_id);
  preferences.putString("client_id", client_id);
  preferences.putString("rmu_name", rmu_name);
  preferences.putInt("verif_fail", verificationFailCount);
}

void loadClaimState() {
  isClaimed = preferences.getBool("claimed", false);
  partner_id = preferences.getString("partner_id", "");
  client_id = preferences.getString("client_id", "");
  rmu_name = preferences.getString("rmu_name", "");
  verificationFailCount = preferences.getInt("verif_fail", 0);
}

void savePairingState() {
  preferences.putBool("paired", isPaired);
  preferences.putString("pair_id", pairedPairingId);
  preferences.putString("bed_dryer_id", pairedBedDryerId);
  preferences.putString("warehouse_id", pairedWarehouseId);
}

void loadPairingState() {
  isPaired = preferences.getBool("paired", false);
  pairedPairingId = preferences.getString("pair_id", "");
  pairedBedDryerId = preferences.getString("bed_dryer_id", "");
  pairedWarehouseId = preferences.getString("warehouse_id", "");
}

void saveCalibrationState() {
  preferences.putFloat("moisture_offset", moistureCalibrationOffset);
  preferences.putDouble("cal_h_low", calHeightLowCm);
  preferences.putDouble("cal_h_high", calHeightHighCm);
  preferences.putDouble("cal_a_low", calALow);
  preferences.putDouble("cal_b_low", calBLow);
  preferences.putDouble("cal_off_low", calOffsetLow);
  preferences.putDouble("cal_a_high", calAHigh);
  preferences.putDouble("cal_b_high", calBHigh);
  preferences.putDouble("cal_off_high", calOffsetHigh);
  preferences.putFloat("grain_h_cm", currentGrainHeightCm);
}

void loadCalibrationState() {
  calHeightLowCm = preferences.getDouble("cal_h_low", DEFAULT_HEIGHT_LOW_CM);
  calHeightHighCm = preferences.getDouble("cal_h_high", DEFAULT_HEIGHT_HIGH_CM);
  calALow = preferences.getDouble("cal_a_low", DEFAULT_A_LOW);
  calBLow = preferences.getDouble("cal_b_low", DEFAULT_B_LOW);
  calOffsetLow = preferences.getDouble("cal_off_low", DEFAULT_OFFSET_LOW);
  calAHigh = preferences.getDouble("cal_a_high", DEFAULT_A_HIGH);
  calBHigh = preferences.getDouble("cal_b_high", DEFAULT_B_HIGH);
  calOffsetHigh = preferences.getDouble("cal_off_high", DEFAULT_OFFSET_HIGH);
  currentGrainHeightCm = preferences.getFloat("grain_h_cm", DEFAULT_GRAIN_HEIGHT_CM);
  moistureCalibrationOffset = preferences.getFloat("moisture_offset", (float)DEFAULT_OFFSET_HIGH);
}

void saveTargetState() {
  preferences.putFloat("target_moisture", targetMoisture);
  preferences.putString("current_dryer_id", currentDryerId);
  preferences.putBool("has_target", hasReceivedTarget);
}

void loadTargetState() {
  targetMoisture = preferences.getFloat("target_moisture", 12.0);
  currentDryerId = preferences.getString("current_dryer_id", "");
  hasReceivedTarget = preferences.getBool("has_target", false);
}

void resetTargetState() {
  targetMoisture = 12.0;
  currentDryerId = "";
  hasReceivedTarget = false;
  saveTargetState();
}

void updateTopicsAfterClaim() {
  if (partner_id.length() > 0) {
    deviceStatusTopic = String("proyek-dua/iot/status/") + iot_type + "/" + device_id + "/" + partner_id;
    deviceCommandTopic = String("proyek-dua/iot/pairing/") + iot_type + "/" + device_id + "/" + partner_id;
    deviceResponseTopic = String("proyek-dua/iot/pairing/response/") + iot_type + "/" + device_id + "/" + partner_id;
    devicePairingStatusTopic = String("proyek-dua/iot/pairing/status/") + iot_type + "/" + device_id + "/" + partner_id;
    sensorTopicPrefix = String("proyek-dua/iot/sensor/") + iot_type + "/" + device_id + "/" + partner_id;
    
    calibrationResponseTopic = String("proyek-dua/iot/calibration/response/") + iot_type + "/" + device_id + "/" + partner_id;
    targetResponseTopic = String("proyek-dua/iot/target/response/") + iot_type + "/" + device_id + "/" + partner_id;
  }
}

// ==================== RESET & COMMAND FUNCTIONS ====================

void resetDevice() {
  Serial.println("\n⚠️⚠️⚠️ RESETTING DEVICE... ⚠️⚠️⚠️");
  preferences.clear();
  
  isClaimed = false;
  isPaired = false;
  partner_id = "";
  client_id = "";
  rmu_name = "";
  pairedPairingId = "";
  pairedBedDryerId = "";
  pairedWarehouseId = "";
  lastReceivedClaimRequestId = "";
  lastReceivedPairRequestId = "";
  lastReceivedCalibrationRequestId = "";
  lastReceivedTargetRequestId = "";
  verificationFailCount = 0;
  moistureCalibrationOffset = 0.0;
  targetMoisture = 12.0;
  currentDryerId = "";
  hasReceivedTarget = false;
  wifi_ssid = "";
  wifi_password = "";
  wifi_configured = false;
  
  Serial.println("✅ All data cleared!");
  delay(2000);
  ESP.restart();
}

void clearPreferencesOnly() {
  Serial.println("\n🗑️ Clearing preferences only...");
  preferences.clear();
  Serial.println("✅ Preferences cleared. Please restart device to apply changes.");
}

void showStatus() {
  Serial.println("\n╔════════════════════════════════════════════════════════════════╗");
  Serial.println("║               SPR2 DEVICE STATUS REPORT                        ║");
  Serial.println("╠════════════════════════════════════════════════════════════════╣");
  Serial.printf("║ Device Name:     %-50s ║\n", device_name);
  Serial.printf("║ Device ID:       %-50s ║\n", device_id);
  Serial.printf("║ IoT Type:        %-50s ║\n", iot_type);
  Serial.println("╠════════════════════════════════════════════════════════════════╣");
  Serial.printf("║ WiFi Status:     %-50s ║\n", WiFi.status() == WL_CONNECTED ? "Connected" : "Disconnected");
  if (WiFi.status() == WL_CONNECTED) {
    Serial.printf("║ WiFi SSID:       %-50s ║\n", wifi_ssid.c_str());
    Serial.printf("║ IP Address:      %-50s ║\n", WiFi.localIP().toString().c_str());
  }
  Serial.printf("║ MQTT Status:     %-50s ║\n", mqttClient.connected() ? "Connected" : "Disconnected");
  Serial.println("╠════════════════════════════════════════════════════════════════╣");
  Serial.printf("║ Claimed:         %-50s ║\n", isClaimed ? "YES" : "NO");
  Serial.printf("║ Paired:          %-50s ║\n", isPaired ? "YES" : "NO");
  Serial.println("╠════════════════════════════════════════════════════════════════╣");
  Serial.printf("║ 🌾 Soil Moisture:   %-42s ║\n", (isMoistureValid ? (String(latestMoisture, 2) + " %").c_str() : "ERROR"));
  Serial.printf("║ 🌡️  Grain Temp:      %-42s ║\n", (isGrainTempValid ? (String(latestGrainTemp, 2) + " °C").c_str() : "ERROR"));
  Serial.printf("║ 🌡️  Room Temp:       %-42s ║\n", (isRoomTempValid ? (String(latestRoomTemp, 2) + " °C").c_str() : "ERROR"));
  Serial.printf("║ 💧 Room Hum:        %-42s ║\n", (isRoomHumValid ? (String(latestRoomHum, 2) + " %").c_str() : "ERROR"));
  Serial.printf("║ 🎯 Target:          %-42s ║\n", String(targetMoisture, 2).c_str());
  Serial.printf("║ 🔧 Calib Offset:    %-42s ║\n", String(moistureCalibrationOffset, 2).c_str());
  Serial.println("╠════════════════════════════════════════════════════════════════╣");
  Serial.printf("║ 🟡 KUNING (Pin 26):  %-42s ║\n", digitalRead(RELAY1) ? "ON" : "OFF");
  Serial.printf("║ 🟢 HIJAU (Pin 27):   %-42s ║\n", digitalRead(RELAY2) ? "ON" : "OFF");
  Serial.printf("║ 🔴 MERAH (Pin 14):   %-42s ║\n", digitalRead(RELAY3) ? "ON" : "OFF");
  Serial.println("╚════════════════════════════════════════════════════════════════╝\n");
}

void processSerialCommands() {
  if (Serial.available()) {
    String command = Serial.readStringUntil('\n');
    command.trim();
    
    if (command.indexOf("ssid\"") >= 0 && command.indexOf("pw\"") >= 0) {
      handleWifiConfiguration(command);
      return;
    }
    
    String lowerCommand = command;
    lowerCommand.toLowerCase();
    
    if (lowerCommand == "reset") {
      resetDevice();
    } 
    else if (lowerCommand == "status") {
      showStatus();
    }
    else if (lowerCommand == "clear") {
      clearPreferencesOnly();
    }
    else if (lowerCommand == "wifi_clear") {
      wifi_ssid = "";
      wifi_password = "";
      wifi_configured = false;
      saveWifiConfig();
      Serial.println("✅ WiFi configuration cleared!");
    }
    else if (lowerCommand.startsWith("calib ")) {
      float newOffset = command.substring(6).toFloat();
      if (newOffset >= -50 && newOffset <= 50) {
        moistureCalibrationOffset = newOffset;
        saveCalibrationState();
        Serial.printf("✅ Calibration offset changed to %.2f\n", newOffset);
      }
    }
    else if (lowerCommand.startsWith("target ")) {
      float newTarget = command.substring(7).toFloat();
      if (newTarget >= 1 && newTarget <= 100) {
        targetMoisture = newTarget;
        hasReceivedTarget = true;
        saveTargetState();
        Serial.printf("✅ Target moisture changed to %.2f\n", newTarget);
      }
    }
    else if (lowerCommand == "target_reset") {
      resetTargetState();
      Serial.println("✅ Target moisture reset to default 12%");
    }
    else if (lowerCommand == "c") {
      calibrateSensor();
    }
  }
}

// ==================== BLUETOOTH FUNCTIONS ====================

void processBluetoothCommands() {
  if (SerialBT.available()) {
    String command = SerialBT.readStringUntil('\n');
    command.trim();
    
    Serial.printf("\n📱 Command dari Bluetooth: '%s'\n", command.c_str());
    
    if (command.indexOf("ssid\"") >= 0 && command.indexOf("pw\"") >= 0) {
      handleWifiConfiguration(command);
      SerialBT.println("WIFI_CONFIG_RECEIVED");
      return;
    }
    
    String lowerCommand = command;
    lowerCommand.toLowerCase();
    
    if (lowerCommand == "reset") {
      SerialBT.println("RESETTING_DEVICE");
      resetDevice();
    }
    else if (lowerCommand == "status") {
      showStatus();
      SerialBT.println("STATUS_PRINTED_TO_SERIAL");
    }
    else if (lowerCommand == "clear") {
      clearPreferencesOnly();
      SerialBT.println("PREFERENCES_CLEARED");
    }
    else if (lowerCommand == "wifi_clear") {
      wifi_ssid = "";
      wifi_password = "";
      wifi_configured = false;
      saveWifiConfig();
      SerialBT.println("WIFI_CLEARED");
    }
    else if (lowerCommand.startsWith("calib ")) {
      float newOffset = command.substring(6).toFloat();
      if (newOffset >= -50 && newOffset <= 50) {
        moistureCalibrationOffset = newOffset;
        saveCalibrationState();
        SerialBT.println("CALIB_CHANGED");
      } else {
        SerialBT.println("INVALID_OFFSET");
      }
    }
    else if (lowerCommand.startsWith("target ")) {
      float newTarget = command.substring(7).toFloat();
      if (newTarget >= 1 && newTarget <= 100) {
        targetMoisture = newTarget;
        hasReceivedTarget = true;
        saveTargetState();
        SerialBT.println("TARGET_CHANGED");
      } else {
        SerialBT.println("INVALID_TARGET");
      }
    }
    else if (lowerCommand == "target_reset") {
      resetTargetState();
      SerialBT.println("TARGET_RESET");
    }
    else if (lowerCommand == "c") {
      calibrateSensor();
      SerialBT.println("CALIBRATION_FINISHED");
    }
    else if (command.length() > 0) {
      SerialBT.println("UNKNOWN_COMMAND");
    }
  }
}

// Helper untuk mengecek waktu pengiriman telemetry pas pada angka jam kelipatan 5 detik (00, 05, 10, 15, dst)
static int lastSentSecondSPR2New = -1;
static unsigned long lastFallbackSendMillisSPR2New = 0;

bool isTimeToSendSensorData() {
    struct tm timeinfo;
    if (getLocalTime(&timeinfo, 0)) {
        int currentSec = timeinfo.tm_sec;
        if (currentSec % 5 == 0 && currentSec != lastSentSecondSPR2New) {
            lastSentSecondSPR2New = currentSec;
            lastFallbackSendMillisSPR2New = millis();
            return true;
        }
        return false;
    } else {
        // Fallback jika NTP belum tersinkronisasi
        unsigned long now = millis();
        if (now - lastFallbackSendMillisSPR2New >= SENSOR_INTERVAL_MS) {
            lastFallbackSendMillisSPR2New = now;
            return true;
        }
        return false;
    }
}

// ==================== MAIN LOOP ====================

void loop() {
  unsigned long now = millis();
  
  updateLEDStatus();
  
  processSerialCommands();
  processBluetoothCommands();
  
  maintainWiFiConnection();

  if (now - lastHardwareSampleTime >= HARDWARE_SAMPLE_INTERVAL_MS) {
    lastHardwareSampleTime = now;
    sampleHardwareSensors100ms();
  }
  
  if (WiFi.status() == WL_CONNECTED) {
    maintainMQTTConnection();
    mqttClient.loop();
    
    if (!isClaimed) {
      if (now - lastAction >= CLAIM_PING_INTERVAL_MS) {
        lastAction = now;
        sendClaimPingPeriodic();
      }
    } else if (isClaimed && !isPaired) {
      if (now - lastAction >= DEVICE_STATUS_INTERVAL_MS) {
        lastAction = now;
        sendDeviceStatusPeriodic();
      }
    } else if (isPaired) {
      if (isTimeToSendSensorData()) {
        sendSensorDataPeriodic();
      }
    }
  }
  
  if (now - lastDebugPrint >= DEBUG_INTERVAL_MS) {
    lastDebugPrint = now;
    showStatus();
  }
  
  delay(10);
}
