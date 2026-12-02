#include <WiFi.h>
#include <PubSubClient.h>
#include <ArduinoJson.h>
#include <time.h>
#include <Preferences.h>
#include <DHT.h>

// ==================== KONFIGURASI WIFI & MQTT ====================
const char* ssid = "Idk";
const char* password = "I Love IDK";
const char* mqtt_broker = "broker.hivemq.com";
const int mqtt_port = 1883;
const char* iot_type = "tombak";
const char* device_id = "1";
const char* device_name = "sri_tmb_test100_001";

// ==================== KONFIGURASI PIN SEVEN SEGMENT ====================
#define SDI_PIN 13      // Data pin (MOSI) ke seven segment pertama
#define SCLK_PIN 14     // Clock pin (shared ke semua seven segment)
#define LOAD_PIN 25     // Load/CS pin (shared ke semua seven segment)

// ==================== KONFIGURASI PIN SENSOR ====================
#define ANALOG_PIN_MOIS 39          // Pin analog untuk sensor moisture
#define ANALOG_PIN_GRAIN_TEMP 36    // Pin analog untuk termistor (Suhu Gabah)
#define DHTPIN 2                    // GPIO untuk DHT22
#define DHTTYPE DHT22               // Tipe sensor DHT

// ==================== KALIBRASI SOIL MOISTURE ====================
const int dryValue = 2910;    // Nilai saat tanah kering
const int wetValue = 1465;    // Nilai saat tanah basah

// ==================== KONSTANTA TERMISTOR (Suhu Gabah) ====================
const float R1 = 10000.0;      // Resistor referensi (10k ohm)
const float Beta = 3950.0;     // Nilai Beta termistor
const float To = 298.15;       // Suhu referensi dalam Kelvin (25°C = 298.15K)
const float Ro = 10000.0;      // Resistansi termistor pada suhu 25°C (10k ohm)
const float Vs = 3.3;          // Tegangan referensi ESP32 (3.3V)
const float adcMax = 4095.0;   // Resolusi ADC ESP32 (12-bit)

// ==================== SEVEN SEGMENT PATTERNS (Common Anode) ====================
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
  B1111111   // 10 = all off
};

// ==================== PREFERENCES ====================
Preferences preferences;

// ==================== STATE ====================
String partner_id = "";
String client_id = "";
String rmu_name = "";
bool isClaimed = false;
bool isInstalled = false;
String installedBedDryerId = "";
String installedWarehouseId = "";
String installedInstallationId = "";

// 🔥 FITUR BARU: Kalibrasi moisture
float moistureCalibrationOffset = 0.0;
String lastReceivedCalibrationRequestId = "";

// 🔥 FITUR BARU: Target moisture untuk drying session
float targetMoistureFromServer = 14.0;  // Default target 14% (sama dengan target moisture local)
String currentDryerId = "";
bool hasReceivedTarget = false;
String lastReceivedTargetRequestId = "";

// Untuk tracking request
String lastReceivedClaimRequestId = "";
String lastReceivedInstallRequestId = "";

// Counter verifikasi
int verificationFailCount = 0;
const int MAX_VERIFICATION_FAIL = 3;

// ==================== VARIABEL SENSOR ====================
DHT dht(DHTPIN, DHTTYPE);

// Soil Moisture (Kadar Air)
bool soilSensorTerbaca = false;
float soilKelembaban = 0;
float soilKelembabanDisplay = 0;
int soilAnalogValue = 0;

// Termistor (Suhu Gabah)
bool termistorTerbaca = false;
float suhuGabah = 0;
float suhuGabahDisplay = 0;
int termistorAnalogValue = 0;
float resistansiTermistor = 0;

// DHT22 (Suhu Ruangan & Kelembapan)
bool dhtSensorTerbaca = false;
float suhuUdara = 0;
float suhuUdaraDisplay = 0;
float kelembapanUdara = 0;
float kelembapanUdaraDisplay = 0;

// Target Moisture Lokal (bisa diubah via Serial)
float targetMoistureLocal = 14.0;
float targetMoistureDisplay = 0;

// ==================== TIMING ====================
unsigned long lastAction = 0;
unsigned long lastSensorRead = 0;
unsigned long lastDebugPrint = 0;
unsigned long lastReconnectAttempt = 0;
unsigned long lastSevenSegmentUpdate = 0;

// Interval
const unsigned long CLAIM_PING_INTERVAL_MS = 1000;
const unsigned long DEVICE_STATUS_INTERVAL_MS = 1000;
const unsigned long SENSOR_INTERVAL_MS = 2000;      // Kirim sensor setiap 2 detik
const unsigned long SEVEN_SEGMENT_INTERVAL_MS = 2000; // Update seven segment setiap 2 detik
const unsigned long DEBUG_INTERVAL_MS = 30000;
const unsigned long RECONNECT_INTERVAL_MS = 5000;

// ==================== MQTT TOPICS ====================
String claimPingTopic;
String claimCommandTopic;
String claimResponseTopic;

String deviceStatusTopic;
String deviceCommandTopic;
String deviceResponseTopic;
String deviceInstallStatusTopic;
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
void sendClaimResponse(String requestId, bool success, String errorMessage);
void sendDeviceResponse(String requestId, bool success, String errorMessage);
void sendInstallationStatus();
void updateTopicsAfterClaim();
void processSerialCommands();
void updateSubscriptions();

// Sensor functions
void bacaSoilMoisture();
void bacaTermistor();
void bacaDHT22();
void bacaSerialCommand();
void tampilkanKeSevenSegmentCascade();
void ekstrakDigit(float nilai, byte* digits);
void tampilkanSemuaHasil();
void testSevenSegment();

// MQTT functions
void handleCalibrationCommand(String message);
void sendCalibrationResponse(String requestId, bool success, String errorMessage, float newOffset);
void saveCalibrationState();
void loadCalibrationState();

void handleTargetCommand(String message);
void sendTargetResponse(String requestId, bool success, String errorMessage);
void saveTargetState();
void loadTargetState();
void resetTargetState();

float getCalibratedMoisture(float rawMoisture);

// ==================== SETUP ====================
void setup() {
  Serial.begin(115200);
  delay(1000);
  
  Serial.println("\n==========================================");
  Serial.println("ESP32 MQTT - SMART IOT DEVICE");
  Serial.println("DENGAN SENSOR REAL & SEVEN SEGMENT");
  Serial.println("==========================================\n");
  
  Serial.printf("📱 Device Name: %s\n", device_name);
  Serial.printf("🔧 Device ID: %s\n", device_id);
  Serial.printf("🏷️  IoT Type: %s\n", iot_type);
  
  // Inisialisasi pin seven segment
  pinMode(SDI_PIN, OUTPUT);
  pinMode(SCLK_PIN, OUTPUT);
  pinMode(LOAD_PIN, OUTPUT);
  digitalWrite(LOAD_PIN, LOW);
  
  // Inisialisasi pin analog
  pinMode(ANALOG_PIN_MOIS, INPUT);
  pinMode(ANALOG_PIN_GRAIN_TEMP, INPUT);
  
  // Inisialisasi DHT22
  dht.begin();
  
  // Initialize Preferences
  preferences.begin("iot_device", false);
  
  // Load state dari Preferences
  loadClaimState();
  loadInstallationState();
  loadCalibrationState();
  loadTargetState();
  
  setupTopics();
  setupWiFi();
  setupMQTT();
  
  configTime(7 * 3600, 0, "pool.ntp.org", "time.nist.gov");
  
  // Test seven segment
  testSevenSegment();
  
  Serial.println("\n✅ Setup completed!");
  printCurrentMode();
  Serial.println("\n💡 Commands available via Serial Monitor:");
  Serial.println("   'reset' - Reset all data and restart");
  Serial.println("   'status' - Show current status");
  Serial.println("   'clear' - Clear preferences only");
  Serial.println("   'calib X' - Set calibration offset (X = nilai offset)");
  Serial.println("   'target X' - Set target moisture local (X = nilai target)");
  Serial.println("   'target_reset' - Reset target to default 14%");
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
    deviceCommandTopic = String("proyek-dua/iot/installation/") + iot_type + "/" + device_id + "/" + partner_id;
    deviceResponseTopic = String("proyek-dua/iot/installation/response/") + iot_type + "/" + device_id + "/" + partner_id;
    deviceInstallStatusTopic = String("proyek-dua/iot/installation/status/") + iot_type + "/" + device_id + "/" + partner_id;
    sensorTopicPrefix = String("proyek-dua/iot/sensor/") + iot_type + "/" + device_id + "/" + partner_id;
    
    calibrationResponseTopic = String("proyek-dua/iot/calibration/response/") + iot_type + "/" + device_id + "/" + partner_id;
    targetResponseTopic = String("proyek-dua/iot/target/response/") + iot_type + "/" + device_id + "/" + partner_id;
  } else {
    deviceStatusTopic = "";
    deviceCommandTopic = "";
    deviceResponseTopic = "";
    deviceInstallStatusTopic = "";
    sensorTopicPrefix = "";
    calibrationResponseTopic = String("proyek-dua/iot/calibration/response/") + iot_type + "/" + device_id;
    targetResponseTopic = String("proyek-dua/iot/target/response/") + iot_type + "/" + device_id;
  }
  
  Serial.println("\n📡 MQTT Topics:");
  Serial.printf("  Claim Ping: %s\n", claimPingTopic.c_str());
  Serial.printf("  Claim Command: %s\n", claimCommandTopic.c_str());
  Serial.printf("  Calibration Command: %s\n", calibrationCommandTopic.c_str());
  Serial.printf("  Target Command: %s\n", targetCommandTopic.c_str());
}

void setupWiFi() {
  Serial.print("Connecting to WiFi");
  WiFi.begin(ssid, password);
  int attempts = 0;
  while (WiFi.status() != WL_CONNECTED && attempts < 30) {
    delay(500);
    Serial.print(".");
    attempts++;
  }
  
  if (WiFi.status() == WL_CONNECTED) {
    Serial.println("\n✓ WiFi connected!");
    Serial.printf("  IP Address: %s\n", WiFi.localIP().toString().c_str());
  } else {
    Serial.println("\n✗ WiFi connection failed!");
  }
}

void setupMQTT() {
  mqttClient.setServer(mqtt_broker, mqtt_port);
  mqttClient.setCallback(mqttCallback);
  mqttClient.setKeepAlive(60);
  mqttClient.setSocketTimeout(10);
  mqttClient.setBufferSize(2048);
  connectMQTT();
}

bool connectMQTT() {
  if (mqttClient.connected()) {
    return true;
  }
  
  Serial.print("Connecting to MQTT broker...");
  String clientId = String(device_name) + "_" + String(device_id);
  if (mqttClient.connect(clientId.c_str())) {
    Serial.println(" ✓ Connected!");
    updateSubscriptions();
    mqttClient.loop();
    return true;
  } else {
    Serial.printf("❌ MQTT Connect Failed. rc=%d\n", mqttClient.state());
    return false;
  }
}

void updateSubscriptions() {
  Serial.println("\n🔄 Updating MQTT subscriptions...");
  
  String calibrationWildcard = String("proyek-dua/iot/calibration/") + iot_type + "/" + device_id + "/+";
  mqttClient.subscribe(calibrationWildcard.c_str(), 1);
  Serial.printf("  ✅ Subscribed to: %s\n", calibrationWildcard.c_str());
  
  String targetWildcard = String("proyek-dua/iot/target/") + iot_type + "/" + device_id + "/+";
  mqttClient.subscribe(targetWildcard.c_str(), 1);
  Serial.printf("  ✅ Subscribed to: %s\n", targetWildcard.c_str());
  
  mqttClient.subscribe(claimCommandTopic.c_str(), 1);
  Serial.printf("  ✅ Subscribed to: %s\n", claimCommandTopic.c_str());
  
  if (isClaimed && deviceCommandTopic.length() > 0) {
    mqttClient.subscribe(deviceCommandTopic.c_str(), 1);
    Serial.printf("  ✅ Subscribed to: %s\n", deviceCommandTopic.c_str());
  }
  
  Serial.println("✅ Subscription update complete");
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
  
  Serial.printf("\n📨 MQTT Message received on: %s\n", receivedTopic.c_str());
  
  if (receivedTopic.indexOf("/target/") > 0 && receivedTopic.endsWith(device_id)) {
    handleTargetCommand(message);
    return;
  }
  
  if (receivedTopic.indexOf("/calibration/") > 0 && receivedTopic.endsWith(device_id)) {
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

// ==================== SENSOR FUNCTIONS ====================

void bacaSoilMoisture() {
  soilAnalogValue = analogRead(ANALOG_PIN_MOIS);
  
  if (soilAnalogValue > 0 && soilAnalogValue <= 4095) {
    soilSensorTerbaca = true;
    soilKelembaban = (soilAnalogValue - dryValue) * 100.0 / (wetValue - dryValue);
    
    if (soilKelembaban < 0) soilKelembaban = 0;
    if (soilKelembaban > 100) soilKelembaban = 100;
    
    soilKelembaban = round(soilKelembaban * 10) / 10.0;
    if (soilKelembaban > 99.9) soilKelembaban = 99.9;
  } else {
    soilSensorTerbaca = false;
    soilKelembaban = 0;
  }
}

void bacaTermistor() {
  termistorAnalogValue = analogRead(ANALOG_PIN_GRAIN_TEMP);
  
  if (termistorAnalogValue > 0 && termistorAnalogValue <= adcMax) {
    termistorTerbaca = true;
    
    float Vout = termistorAnalogValue * Vs / adcMax;
    resistansiTermistor = R1 * (Vs - Vout) / Vout;
    
    float T_kelvin = 1.0 / (1.0/To + log(resistansiTermistor/Ro) / Beta);
    suhuGabah = T_kelvin - 273.15;
    
    if (suhuGabah < -20 || suhuGabah > 100 || isnan(suhuGabah)) {
      termistorTerbaca = false;
      suhuGabah = 0;
    }
    
    suhuGabah = round(suhuGabah * 10) / 10.0;
    if (suhuGabah > 99.9) suhuGabah = 99.9;
    if (suhuGabah < 0) suhuGabah = 0;
  } else {
    termistorTerbaca = false;
    suhuGabah = 0;
    resistansiTermistor = 0;
  }
}

void bacaDHT22() {
  kelembapanUdara = dht.readHumidity();
  suhuUdara = dht.readTemperature();
  
  if (isnan(kelembapanUdara) || isnan(suhuUdara)) {
    dhtSensorTerbaca = false;
    suhuUdara = 0;
    kelembapanUdara = 0;
  } else {
    dhtSensorTerbaca = true;
  }
  
  suhuUdara = round(suhuUdara * 10) / 10.0;
  if (suhuUdara > 99.9) suhuUdara = 99.9;
  if (suhuUdara < 0) suhuUdara = 0;
  
  kelembapanUdara = round(kelembapanUdara * 10) / 10.0;
  if (kelembapanUdara > 99.9) kelembapanUdara = 99.9;
  if (kelembapanUdara < 0) kelembapanUdara = 0;
}

void bacaSerialCommand() {
  if (Serial.available()) {
    String input = Serial.readStringUntil('\n');
    input.trim();
    
    // Format: T=14.5 untuk target lokal
    if (input.startsWith("T=") || input.startsWith("t=")) {
      String valueStr = input.substring(2);
      float newTarget = valueStr.toFloat();
      
      if (newTarget >= 0 && newTarget <= 100) {
        targetMoistureLocal = newTarget;
        targetMoistureLocal = round(targetMoistureLocal * 10) / 10.0;
        if (targetMoistureLocal > 99.9) targetMoistureLocal = 99.9;
        
        Serial.print("✓ Target Moisture Local berhasil diubah menjadi: ");
        Serial.print(targetMoistureLocal, 1);
        Serial.println(" %");
      } else {
        Serial.println("✗ Nilai target harus antara 0 - 100");
      }
    }
    // Command untuk target dari server
    else if (input.startsWith("target ")) {
      float newTarget = input.substring(7).toFloat();
      if (newTarget >= 1 && newTarget <= 100) {
        float oldTarget = targetMoistureFromServer;
        targetMoistureFromServer = newTarget;
        hasReceivedTarget = true;
        saveTargetState();
        Serial.printf("✅ Target moisture from server changed from %.2f to %.2f\n", oldTarget, newTarget);
      } else {
        Serial.println("❌ Invalid target! Range: 1 to 100");
      }
    }
    else if (input == "target_reset") {
      resetTargetState();
      Serial.println("✅ Target moisture reset to default 14%");
    }
    else if (input == "reset") {
      resetDevice();
    }
    else if (input == "status") {
      showStatus();
    }
    else if (input == "clear") {
      clearPreferencesOnly();
    }
    else if (input.startsWith("calib ")) {
      float newOffset = input.substring(6).toFloat();
      if (newOffset >= -50 && newOffset <= 50) {
        float oldOffset = moistureCalibrationOffset;
        moistureCalibrationOffset = newOffset;
        saveCalibrationState();
        Serial.printf("✅ Calibration offset changed from %.2f to %.2f\n", oldOffset, newOffset);
      } else {
        Serial.println("❌ Invalid offset! Range: -50 to 50");
      }
    }
    else if (input.length() > 0) {
      Serial.printf("Unknown command: '%s'\n", input.c_str());
      Serial.println("Available commands: reset, status, clear, calib [value], T=[value], target [value], target_reset");
    }
  }
}

float getCalibratedMoisture(float rawMoisture) {
  float calibrated = rawMoisture + moistureCalibrationOffset;
  if (calibrated < 0) calibrated = 0;
  if (calibrated > 100) calibrated = 100;
  return calibrated;
}

// ==================== SEVEN SEGMENT FUNCTIONS ====================

void tampilkanKeSevenSegmentCascade() {
  byte displayData[15];
  
  // Segment 1 - Kadar Air (dengan kalibrasi)
  float calibratedMoisture = getCalibratedMoisture(soilKelembaban);
  byte digitsAir[3];
  ekstrakDigit(calibratedMoisture, digitsAir);
  displayData[0] = digitPatterns[digitsAir[0]];
  displayData[1] = digitPatterns[digitsAir[1]];
  displayData[2] = digitPatterns[digitsAir[2]];
  
  // Segment 2 - Suhu Gabah
  byte digitsGabah[3];
  ekstrakDigit(suhuGabah, digitsGabah);
  displayData[3] = digitPatterns[digitsGabah[0]];
  displayData[4] = digitPatterns[digitsGabah[1]];
  displayData[5] = digitPatterns[digitsGabah[2]];
  
  // Segment 3 - Suhu Ruangan
  byte digitsRuangan[3];
  ekstrakDigit(suhuUdara, digitsRuangan);
  displayData[6] = digitPatterns[digitsRuangan[0]];
  displayData[7] = digitPatterns[digitsRuangan[1]];
  displayData[8] = digitPatterns[digitsRuangan[2]];
  
  // Segment 4 - Kelembapan Udara
  byte digitsHumidity[3];
  ekstrakDigit(kelembapanUdara, digitsHumidity);
  displayData[9] = digitPatterns[digitsHumidity[0]];
  displayData[10] = digitPatterns[digitsHumidity[1]];
  displayData[11] = digitPatterns[digitsHumidity[2]];
  
  // Segment 5 - Target Moisture (prioritas dari server jika ada)
  float displayTarget = hasReceivedTarget ? targetMoistureFromServer : targetMoistureLocal;
  byte digitsTarget[3];
  ekstrakDigit(displayTarget, digitsTarget);
  displayData[12] = digitPatterns[digitsTarget[0]];
  displayData[13] = digitPatterns[digitsTarget[1]];
  displayData[14] = digitPatterns[digitsTarget[2]];
  
  digitalWrite(LOAD_PIN, LOW);
  
  for (int i = 14; i >= 0; i--) {
    byte dataToSend = displayData[i];
    
    if (i == 1 || i == 4 || i == 7 || i == 10 || i == 13) {
      dataToSend &= B01111111;
    } else {
      dataToSend |= B10000000;
    }
    
    shiftOut(SDI_PIN, SCLK_PIN, MSBFIRST, dataToSend);
  }
  
  digitalWrite(LOAD_PIN, HIGH);
  delayMicroseconds(10);
  digitalWrite(LOAD_PIN, LOW);
}

void ekstrakDigit(float nilai, byte* digits) {
  if (nilai < 0) nilai = 0;
  if (nilai > 99.9) nilai = 99.9;
  
  int intPart = (int)nilai;
  int decPart = (int)((nilai - intPart) * 10 + 0.5);
  if (decPart > 9) decPart = 9;
  
  digits[0] = (intPart / 10) % 10;
  digits[1] = intPart % 10;
  digits[2] = decPart;
}

void tampilkanSemuaHasil() {
  float calibratedMoisture = getCalibratedMoisture(soilKelembaban);
  float displayTarget = hasReceivedTarget ? targetMoistureFromServer : targetMoistureLocal;
  
  Serial.println("\n========================================");
  Serial.println("HASIL PEMBACAAN SENSOR");
  Serial.println("========================================");
  
  Serial.println("\n[1. KADAR AIR - Soil Moisture]");
  Serial.print("  Status      : ");
  Serial.println(soilSensorTerbaca ? "✓ TERBACA" : "✗ TIDAK TERBACA");
  Serial.print("  Raw Value   : ");
  Serial.print(soilKelembaban, 1);
  Serial.println(" %");
  Serial.print("  Calibrated  : ");
  Serial.print(calibratedMoisture, 1);
  Serial.println(" %");
  Serial.print("  Offset      : ");
  Serial.print(moistureCalibrationOffset, 2);
  Serial.println(" %");
  
  Serial.println("\n[2. SUHU GABAH - Termistor]");
  Serial.print("  Status      : ");
  Serial.println(termistorTerbaca ? "✓ TERBACA" : "✗ TIDAK TERBACA");
  Serial.print("  Suhu Gabah  : ");
  Serial.print(suhuGabah, 1);
  Serial.println(" °C");
  
  Serial.println("\n[3. SUHU RUANGAN - DHT22]");
  Serial.print("  Status      : ");
  Serial.println(dhtSensorTerbaca ? "✓ TERBACA" : "✗ TIDAK TERBACA");
  Serial.print("  Suhu Ruangan: ");
  Serial.print(suhuUdara, 1);
  Serial.println(" °C");
  
  Serial.println("\n[4. KELEMBAPAN UDARA - DHT22]");
  Serial.print("  Status      : ");
  Serial.println(dhtSensorTerbaca ? "✓ TERBACA" : "✗ TIDAK TERBACA");
  Serial.print("  Kelembapan  : ");
  Serial.print(kelembapanUdara, 1);
  Serial.println(" %");
  
  Serial.println("\n[5. TARGET MOISTURE]");
  Serial.print("  From Server : ");
  Serial.print(hasReceivedTarget ? "YES" : "NO");
  if (hasReceivedTarget) {
    Serial.print(" (");
    Serial.print(targetMoistureFromServer, 1);
    Serial.println(" %)");
  } else {
    Serial.println();
  }
  Serial.print("  Local       : ");
  Serial.print(targetMoistureLocal, 1);
  Serial.println(" %");
  Serial.print("  Active      : ");
  Serial.print(displayTarget, 1);
  Serial.println(" %");
  
  Serial.println("\n[STATUS KADAR AIR vs TARGET]");
  if (soilSensorTerbaca) {
    if (calibratedMoisture < displayTarget) {
      Serial.print("  ⚠️ Kadar Air (");
      Serial.print(calibratedMoisture, 1);
      Serial.print("%) < Target (");
      Serial.print(displayTarget, 1);
      Serial.println("%) → MASIH KERING");
    } else if (calibratedMoisture > displayTarget) {
      Serial.print("  ✓ Kadar Air (");
      Serial.print(calibratedMoisture, 1);
      Serial.print("%) > Target (");
      Serial.print(displayTarget, 1);
      Serial.println("%) → SUDAH BASAH");
    } else {
      Serial.print("  ✓ Kadar Air (");
      Serial.print(calibratedMoisture, 1);
      Serial.print("%) = Target (");
      Serial.print(displayTarget, 1);
      Serial.println("%) → TERCAPAI!");
    }
  }
  
  Serial.println("\n========================================");
  Serial.println("TAMPILAN SEVEN SEGMENT:");
  Serial.println("  [SEG-1] Kadar Air        : XX.X%");
  Serial.println("  [SEG-2] Suhu Gabah       : XX.X°C");
  Serial.println("  [SEG-3] Suhu Ruangan     : XX.X°C");
  Serial.println("  [SEG-4] Kelembapan Udara : XX.X%");
  Serial.println("  [SEG-5] Target Moisture  : XX.X%");
  Serial.println("========================================\n");
}

void testSevenSegment() {
  Serial.println("\n=== TEST SEVEN SEGMENT CASCADE ===");
  
  for (int angka = 0; angka <= 9; angka++) {
    digitalWrite(LOAD_PIN, LOW);
    for (int seg = 0; seg < 15; seg++) {
      shiftOut(SDI_PIN, SCLK_PIN, MSBFIRST, digitPatterns[angka]);
    }
    digitalWrite(LOAD_PIN, HIGH);
    delay(200);
  }
  
  digitalWrite(LOAD_PIN, LOW);
  for (int seg = 0; seg < 15; seg++) {
    shiftOut(SDI_PIN, SCLK_PIN, MSBFIRST, digitPatterns[10]);
  }
  digitalWrite(LOAD_PIN, HIGH);
  
  Serial.println("Test selesai!\n");
}

// ==================== MQTT SEND FUNCTIONS ====================

void sendClaimPingPeriodic() {
  if (!mqttClient.connected()) return;
  if (isClaimed) return;
  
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
  if (!mqttClient.connected()) return;
  if (!isClaimed) return;
  if (isInstalled) return;
  if (deviceStatusTopic.length() == 0) return;
  
  DynamicJsonDocument status(256);
  status["status"] = "on";
  status["online"] = true;
  status["installed"] = false;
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
  if (!mqttClient.connected()) return;
  if (!isInstalled) return;
  if (sensorTopicPrefix.length() == 0) return;
  
  bacaSoilMoisture();
  bacaTermistor();
  bacaDHT22();
  
  String sensorTopic = sensorTopicPrefix + "/" + installedInstallationId;
  
  DynamicJsonDocument doc(512);
  
  float calibratedMoisture = getCalibratedMoisture(soilKelembaban);
  float activeTarget = hasReceivedTarget ? targetMoistureFromServer : targetMoistureLocal;
  
  doc["moisture"] = calibratedMoisture;
  doc["moisture_raw"] = soilKelembaban;
  doc["moisture_offset"] = moistureCalibrationOffset;
  doc["grain_temperature"] = suhuGabah;
  doc["room_temperature"] = suhuUdara;
  doc["humidity"] = kelembapanUdara;
  doc["date"] = getCurrentDate();
  doc["time"] = getCurrentTime();
  
  doc["target_moisture"] = activeTarget;
  doc["target_set"] = hasReceivedTarget;
  if (hasReceivedTarget) {
    doc["dryer_id"] = currentDryerId;
  }
  
  // Informasi sensor status
  doc["sensor_status"] = String(
    (soilSensorTerbaca ? "1" : "0") +
    (termistorTerbaca ? "1" : "0") +
    (dhtSensorTerbaca ? "1" : "0")
  ).toInt();
  
  String output;
  serializeJson(doc, output);
  
  mqttClient.publish(sensorTopic.c_str(), output.c_str(), false);
  mqttClient.loop();
}

// ==================== TARGET HANDLER ====================

void handleTargetCommand(String message) {
  Serial.println("\n🎯 PROCESSING TARGET COMMAND");
  
  DynamicJsonDocument doc(1024);
  DeserializationError error = deserializeJson(doc, message);
  if (error) {
    Serial.println("❌ Target JSON Parse Failed!");
    sendTargetResponse("", false, "Invalid JSON format");
    return;
  }
  
  String requestId = doc["request_id"] | "";
  String action = doc["action"] | "";
  
  if (action != "set_target") {
    Serial.printf("⚠️ Unknown target action: %s\n", action.c_str());
    return;
  }
  
  if (requestId.length() > 0 && lastReceivedTargetRequestId == requestId) {
    Serial.println("⚠️ Duplicate target request, ignoring");
    return;
  }
  
  if (requestId.length() > 0) {
    lastReceivedTargetRequestId = requestId;
  }
  
  // Device name verification
  JsonObject deviceInfo = doc["device_info"];
  String expectedDeviceName = getValueAsString(deviceInfo["expected_device_name"]);
  
  if (expectedDeviceName != String(device_name)) {
    Serial.println("❌ TARGET VERIFICATION FAILED: Device name mismatch!");
    verificationFailCount++;
    sendTargetResponse(requestId, false, "Device name mismatch");
    
    if (verificationFailCount >= MAX_VERIFICATION_FAIL) {
      resetDevice();
    }
    return;
  }
  
  float newTargetMoisture = doc["target_moisture"] | 14.0;
  String dryerId = doc["dryer_id"] | "";
  
  if (newTargetMoisture < 1 || newTargetMoisture > 100) {
    sendTargetResponse(requestId, false, "Target moisture out of range");
    return;
  }
  
  if (dryerId.length() == 0) {
    sendTargetResponse(requestId, false, "dryer_id is required");
    return;
  }
  
  targetMoistureFromServer = newTargetMoisture;
  currentDryerId = dryerId;
  hasReceivedTarget = true;
  
  saveTargetState();
  
  Serial.printf("✅ Target saved: %.2f%% for dryer %s\n", targetMoistureFromServer, currentDryerId.c_str());
  
  sendTargetResponse(requestId, true, "");
  
  verificationFailCount = 0;
}

void sendTargetResponse(String requestId, bool success, String errorMessage) {
  if (!mqttClient.connected()) {
    connectMQTT();
    delay(500);
  }
  
  DynamicJsonDocument response(512);
  
  if (requestId.length() > 0) {
    response["request_id"] = requestId;
  }
  response["status"] = success ? "success" : "failed";
  response["timestamp"] = getCurrentTimestamp();
  
  JsonObject data = response.createNestedObject("data");
  data["iot_device_id"] = device_id;
  data["device_name"] = device_name;
  
  if (success) {
    data["target_moisture"] = targetMoistureFromServer;
    data["dryer_id"] = currentDryerId;
    data["applied_at"] = getCurrentTimestamp();
    data["target_set"] = true;
  }
  
  if (!success && errorMessage.length() > 0) {
    data["message"] = errorMessage;
  }
  
  String output;
  serializeJson(response, output);
  
  mqttClient.publish(targetResponseTopic.c_str(), output.c_str(), true);
  mqttClient.loop();
  
  Serial.printf("📤 Target response sent to: %s\n", targetResponseTopic.c_str());
}

// ==================== CALIBRATION HANDLER ====================

void handleCalibrationCommand(String message) {
  Serial.println("\n🔧 PROCESSING CALIBRATION COMMAND");
  
  DynamicJsonDocument doc(1024);
  DeserializationError error = deserializeJson(doc, message);
  if (error) {
    Serial.println("❌ Calibration JSON Parse Failed!");
    sendCalibrationResponse("", false, "Invalid JSON format", 0);
    return;
  }
  
  String requestId = doc["request_id"] | "";
  String action = doc["action"] | "";
  
  if (action != "calibrate_moisture") {
    return;
  }
  
  if (requestId.length() > 0 && lastReceivedCalibrationRequestId == requestId) {
    Serial.println("⚠️ Duplicate calibration request, ignoring");
    return;
  }
  
  if (requestId.length() > 0) {
    lastReceivedCalibrationRequestId = requestId;
  }
  
  JsonObject deviceInfo = doc["device_info"];
  String expectedDeviceName = getValueAsString(deviceInfo["expected_device_name"]);
  
  if (expectedDeviceName != String(device_name)) {
    Serial.println("❌ CALIBRATION FAILED: Device name mismatch!");
    verificationFailCount++;
    sendCalibrationResponse(requestId, false, "Device name mismatch", 0);
    
    if (verificationFailCount >= MAX_VERIFICATION_FAIL) {
      resetDevice();
    }
    return;
  }
  
  JsonObject calibrationInfo = doc["calibration_info"];
  if (calibrationInfo.isNull()) {
    sendCalibrationResponse(requestId, false, "calibration_info missing", 0);
    return;
  }
  
  String sensorType = calibrationInfo["sensor_type"] | "";
  float newOffset = calibrationInfo["calibration_offset"] | 0.0;
  
  if (sensorType != "moisture") {
    sendCalibrationResponse(requestId, false, "Unsupported sensor type", 0);
    return;
  }
  
  if (newOffset < -50 || newOffset > 50) {
    sendCalibrationResponse(requestId, false, "Offset out of range", 0);
    return;
  }
  
  moistureCalibrationOffset = newOffset;
  saveCalibrationState();
  
  sendCalibrationResponse(requestId, true, "", newOffset);
  verificationFailCount = 0;
}

void sendCalibrationResponse(String requestId, bool success, String errorMessage, float newOffset) {
  if (!mqttClient.connected()) {
    connectMQTT();
    delay(500);
  }
  
  DynamicJsonDocument response(512);
  
  if (requestId.length() > 0) {
    response["request_id"] = requestId;
  }
  response["status"] = success ? "success" : "failed";
  response["timestamp"] = getCurrentTimestamp();
  
  JsonObject data = response.createNestedObject("data");
  data["sensor_type"] = "moisture";
  data["iot_device_id"] = device_id;
  data["device_name"] = device_name;
  
  if (success) {
    data["calibration_offset"] = newOffset;
    data["applied_at"] = getCurrentTimestamp();
  }
  
  if (!success && errorMessage.length() > 0) {
    data["message"] = errorMessage;
  }
  
  String output;
  serializeJson(response, output);
  
  mqttClient.publish(calibrationResponseTopic.c_str(), output.c_str(), true);
  mqttClient.loop();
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
  
  if (action != "claim") {
    return;
  }
  
  if (requestId.length() > 0 && lastReceivedClaimRequestId == requestId) {
    return;
  }
  
  if (requestId.length() > 0) {
    lastReceivedClaimRequestId = requestId;
  }
  
  JsonObject claimInfo = doc["claim_info"];
  JsonObject deviceInfo = doc["device_info"];
  String expectedDeviceName = getValueAsString(deviceInfo["expected_device_name"]);
  
  String newPartnerId = getValueAsString(claimInfo["partner_id"]);
  String newClientId = getValueAsString(claimInfo["client_id"]);
  String newRmuName = getValueAsString(claimInfo["rmu_name"]);
  
  if (expectedDeviceName != String(device_name)) {
    verificationFailCount++;
    sendClaimResponse(requestId, false, "Device name mismatch");
    
    if (verificationFailCount >= MAX_VERIFICATION_FAIL) {
      resetDevice();
    }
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
  
  sendClaimResponse(requestId, true, "");
}

void updateTopicsAfterClaim() {
  if (partner_id.length() > 0) {
    deviceStatusTopic = String("proyek-dua/iot/status/") + iot_type + "/" + device_id + "/" + partner_id;
    deviceCommandTopic = String("proyek-dua/iot/installation/") + iot_type + "/" + device_id + "/" + partner_id;
    deviceResponseTopic = String("proyek-dua/iot/installation/response/") + iot_type + "/" + device_id + "/" + partner_id;
    deviceInstallStatusTopic = String("proyek-dua/iot/installation/status/") + iot_type + "/" + device_id + "/" + partner_id;
    sensorTopicPrefix = String("proyek-dua/iot/sensor/") + iot_type + "/" + device_id + "/" + partner_id;
    
    calibrationResponseTopic = String("proyek-dua/iot/calibration/response/") + iot_type + "/" + device_id + "/" + partner_id;
    targetResponseTopic = String("proyek-dua/iot/target/response/") + iot_type + "/" + device_id + "/" + partner_id;
  }
}

void sendClaimResponse(String requestId, bool success, String errorMessage) {
  if (!mqttClient.connected()) {
    connectMQTT();
    delay(500);
  }
  
  DynamicJsonDocument response(512);
  
  if (requestId.length() > 0) {
    response["request_id"] = requestId;
  }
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
  
  mqttClient.publish(claimResponseTopic.c_str(), output.c_str(), true);
  mqttClient.loop();
}

// ==================== DEVICE COMMAND HANDLER ====================

void handleDeviceCommand(String message) {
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
  
  if (requestId == "" || action == "") {
    return;
  }
  
  if (lastReceivedInstallRequestId == requestId) {
    return;
  }
  lastReceivedInstallRequestId = requestId;
  
  if (action == "install") {
    String expectedDeviceName = doc["device_info"]["expected_device_name"] | "";
    
    if (expectedDeviceName != String(device_name)) {
      verificationFailCount++;
      sendDeviceResponse(requestId, false, "Device name mismatch");
      
      if (verificationFailCount >= MAX_VERIFICATION_FAIL) {
        resetDevice();
      }
      return;
    }
    
    verificationFailCount = 0;
    handleInstall(requestId, doc);
    
  } else if (action == "uninstall") {
    handleUninstall(requestId, doc);
  } else {
    sendDeviceResponse(requestId, false, "Unknown action");
  }
}

void handleInstall(String requestId, DynamicJsonDocument& doc) {
  if (isInstalled) {
    sendDeviceResponse(requestId, false, "Device already installed");
    return;
  }
  
  JsonObject installationInfo = doc["installation_info"];
  if (installationInfo.isNull()) {
    sendDeviceResponse(requestId, false, "installation_info missing");
    return;
  }
  
  String newInstallationId = getValueAsString(installationInfo["device_installation_id"]);
  String newBedDryerId = getValueAsString(installationInfo["bed_dryer_id"]);
  String newWarehouseId = getValueAsString(installationInfo["warehouse_id"]);
  
  if (newInstallationId.length() == 0 || newBedDryerId.length() == 0) {
    sendDeviceResponse(requestId, false, "Invalid installation info");
    return;
  }
  
  installedInstallationId = newInstallationId;
  installedBedDryerId = newBedDryerId;
  installedWarehouseId = newWarehouseId;
  isInstalled = true;
  
  saveInstallationState();
  
  sendDeviceResponse(requestId, true, "");
  sendInstallationStatus();
}

void handleUninstall(String requestId, DynamicJsonDocument& doc) {
  if (!isInstalled) {
    sendDeviceResponse(requestId, false, "Device not installed");
    return;
  }
  
  isInstalled = false;
  installedBedDryerId = "";
  installedWarehouseId = "";
  installedInstallationId = "";
  
  saveInstallationState();
  sendDeviceResponse(requestId, true, "");
  sendInstallationStatus();
}

void sendDeviceResponse(String requestId, bool success, String errorMessage) {
  if (!mqttClient.connected()) {
    connectMQTT();
    delay(500);
  }
  
  if (deviceResponseTopic.length() == 0) return;
  
  DynamicJsonDocument response(512);
  response["request_id"] = requestId;
  response["status"] = success ? "success" : "failed";
  response["timestamp"] = getCurrentTimestamp();
  
  JsonObject data = response.createNestedObject("data");
  
  if (!success && errorMessage.length() > 0) {
    data["message"] = errorMessage;
  }
  
  if (success && isInstalled) {
    data["bed_dryer_id"] = installedBedDryerId;
    data["warehouse_id"] = installedWarehouseId;
    data["device_installation_id"] = installedInstallationId;
    data["installed"] = true;
  }
  
  if (success && !isInstalled) {
    data["installed"] = false;
  }
  
  String output;
  serializeJson(response, output);
  
  mqttClient.publish(deviceResponseTopic.c_str(), output.c_str(), true);
  mqttClient.loop();
}

void sendInstallationStatus() {
  if (!mqttClient.connected() || !isClaimed) return;
  if (deviceInstallStatusTopic.length() == 0) return;
  
  DynamicJsonDocument status(256);
  status["installed"] = isInstalled;
  status["claimed"] = isClaimed;
  status["timestamp"] = getCurrentTimestamp();
  status["device_id"] = device_id;
  status["device_name"] = device_name;
  status["partner_id"] = partner_id;
  status["client_id"] = client_id;
  status["rmu_name"] = rmu_name;
  
  if (isInstalled) {
    status["bed_dryer_id"] = installedBedDryerId;
    status["warehouse_id"] = installedWarehouseId;
    status["device_installation_id"] = installedInstallationId;
  }
  
  String output;
  serializeJson(status, output);
  
  mqttClient.publish(deviceInstallStatusTopic.c_str(), output.c_str(), false);
  mqttClient.loop();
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

void saveInstallationState() {
  preferences.putBool("installed", isInstalled);
  preferences.putString("install_id", installedInstallationId);
  preferences.putString("bed_dryer_id", installedBedDryerId);
  preferences.putString("warehouse_id", installedWarehouseId);
}

void loadInstallationState() {
  isInstalled = preferences.getBool("installed", false);
  installedInstallationId = preferences.getString("install_id", "");
  installedBedDryerId = preferences.getString("bed_dryer_id", "");
  installedWarehouseId = preferences.getString("warehouse_id", "");
}

void saveCalibrationState() {
  preferences.putFloat("moisture_offset", moistureCalibrationOffset);
}

void loadCalibrationState() {
  moistureCalibrationOffset = preferences.getFloat("moisture_offset", 0.0);
}

void saveTargetState() {
  preferences.putFloat("target_moisture_server", targetMoistureFromServer);
  preferences.putString("current_dryer_id", currentDryerId);
  preferences.putBool("has_target", hasReceivedTarget);
}

void loadTargetState() {
  targetMoistureFromServer = preferences.getFloat("target_moisture_server", 14.0);
  currentDryerId = preferences.getString("current_dryer_id", "");
  hasReceivedTarget = preferences.getBool("has_target", false);
}

void resetTargetState() {
  targetMoistureFromServer = 14.0;
  currentDryerId = "";
  hasReceivedTarget = false;
  saveTargetState();
}

// ==================== STATUS & RESET ====================

void printCurrentMode() {
  Serial.println("\n📡 CURRENT MODE:");
  Serial.println("─────────────────────────────────────────────────");
  if (!isClaimed) {
    Serial.println("   Mode: CLAIM MODE (Waiting for claim)");
  } else if (isClaimed && !isInstalled) {
    Serial.println("   Mode: DEVICE STATUS MODE (Claimed, not installed)");
    Serial.printf("   Partner ID: %s\n", partner_id.c_str());
  } else if (isInstalled) {
    Serial.println("   Mode: SENSOR MODE (Fully installed)");
    Serial.printf("   Installation ID: %s\n", installedInstallationId.c_str());
  }
  Serial.println("─────────────────────────────────────────────────");
  Serial.printf("   Claimed: %s\n", isClaimed ? "YES" : "NO");
  Serial.printf("   Installed: %s\n", isInstalled ? "YES" : "NO");
  Serial.printf("   Moisture Offset: %.2f%%\n", moistureCalibrationOffset);
  Serial.printf("   Target from Server: %.2f%%\n", targetMoistureFromServer);
  Serial.printf("   Target Local: %.2f%%\n", targetMoistureLocal);
  Serial.printf("   Target Active: %.2f%%\n", hasReceivedTarget ? targetMoistureFromServer : targetMoistureLocal);
  Serial.println("─────────────────────────────────────────────────");
}

void showStatus() {
  float calibratedMoisture = getCalibratedMoisture(soilKelembaban);
  float activeTarget = hasReceivedTarget ? targetMoistureFromServer : targetMoistureLocal;
  
  Serial.println("\n╔════════════════════════════════════════════════════════════════╗");
  Serial.println("║                    DEVICE STATUS REPORT                        ║");
  Serial.println("╠════════════════════════════════════════════════════════════════╣");
  Serial.printf("║ Device Name:     %-50s ║\n", device_name);
  Serial.printf("║ Device ID:       %-50s ║\n", device_id);
  Serial.printf("║ Claimed:         %-50s ║\n", isClaimed ? "YES" : "NO");
  Serial.printf("║ Installed:       %-50s ║\n", isInstalled ? "YES" : "NO");
  Serial.printf("║ Moisture Offset: %-42s ║\n", String(moistureCalibrationOffset, 2).c_str());
  Serial.printf("║ Current Moisture:%-42s ║\n", String(calibratedMoisture, 1).c_str());
  Serial.printf("║ Target Moisture: %-42s ║\n", String(activeTarget, 1).c_str());
  Serial.printf("║ Grain Temp:      %-42s ║\n", String(suhuGabah, 1).c_str());
  Serial.printf("║ Room Temp:       %-42s ║\n", String(suhuUdara, 1).c_str());
  Serial.printf("║ Humidity:        %-42s ║\n", String(kelembapanUdara, 1).c_str());
  Serial.printf("║ WiFi RSSI:       %-42d ║\n", WiFi.RSSI());
  Serial.printf("║ Free Heap:       %-38d ║\n", ESP.getFreeHeap());
  Serial.println("╚════════════════════════════════════════════════════════════════╝\n");
}

void resetDevice() {
  Serial.println("\n⚠️ RESETTING DEVICE...");
  preferences.clear();
  ESP.restart();
}

void clearPreferencesOnly() {
  Serial.println("\n🗑️ Clearing preferences only...");
  preferences.clear();
  Serial.println("✅ Preferences cleared. Type 'reset' to restart.");
}

void maintainMQTTConnection() {
  unsigned long now = millis();
  
  if (!mqttClient.connected()) {
    if (now - lastReconnectAttempt > RECONNECT_INTERVAL_MS) {
      lastReconnectAttempt = now;
      if (connectMQTT()) {
        Serial.println(" MQTT reconnected ✓");
      }
    }
  }
}

// ==================== MAIN LOOP ====================

void loop() {
  unsigned long now = millis();
  
  processSerialCommands();
  maintainMQTTConnection();
  mqttClient.loop();
  
  // Baca sensor secara periodik
  if (now - lastSensorRead >= SENSOR_INTERVAL_MS) {
    lastSensorRead = now;
    bacaSoilMoisture();
    bacaTermistor();
    bacaDHT22();
  }
  
  // Update seven segment
  if (now - lastSevenSegmentUpdate >= SEVEN_SEGMENT_INTERVAL_MS) {
    lastSevenSegmentUpdate = now;
    tampilkanKeSevenSegmentCascade();
    tampilkanSemuaHasil();
  }
  
  // MQTT sending berdasarkan mode
  if (!isClaimed) {
    if (now - lastAction >= CLAIM_PING_INTERVAL_MS) {
      lastAction = now;
      sendClaimPingPeriodic();
    }
  } else if (isClaimed && !isInstalled) {
    if (now - lastAction >= DEVICE_STATUS_INTERVAL_MS) {
      lastAction = now;
      sendDeviceStatusPeriodic();
    }
  } else if (isInstalled) {
    if (now - lastAction >= SENSOR_INTERVAL_MS) {
      lastAction = now;
      sendSensorDataPeriodic();
    }
  }
  
  // Debug print
  if (now - lastDebugPrint >= DEBUG_INTERVAL_MS) {
    lastDebugPrint = now;
    showStatus();
  }
  
  delay(10);
}