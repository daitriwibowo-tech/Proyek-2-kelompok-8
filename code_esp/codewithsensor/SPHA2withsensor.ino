#include <WiFi.h>
#include <PubSubClient.h>
#include <ArduinoJson.h>
#include <time.h>
#include <Preferences.h>
#include <Adafruit_MAX31865.h>
#include <SPI.h>
#include <math.h>

// ==================== KONFIGURASI DEVICE (SPHA 2 WITH REAL BLOWER SENSOR) ====================
const char* mqtt_broker = "broker.hivemq.com";
const int mqtt_port = 1883;
const char* iot_type = "spha";
const char* device_id = "3";
const char* device_name = "sri_spha_testingperg_001";

// ==================== KONFIGURASI MAX31865 (SUHU INLET) ====================
#define RTD_CS    21   // Chip Select (CS)
#define RTD_SCLK  18   // Clock (SCK)
#define RTD_MISO  19   // Master In Slave Out
#define RTD_MOSI  23   // Master Out Slave In
#define RREF      430.0   // Resistor referensi (430 ohm)
#define RNOMINAL  100.0   // Resistansi PT100 pada 0°C

Adafruit_MAX31865 rtd(RTD_CS);

// ==================== KONFIGURASI SEVEN SEGMENT (SUHU INLET) ====================
#define SDI_PIN   33   // Data pin (MOSI)
#define SCLK_PIN  32   // Clock pin
#define LOAD_PIN  25   // Load/CS pin

#define NUM_MODULES 1        // 1 modul seven segment
#define DIGITS_PER_MOD 3     // 3 digit
#define TOTAL_DIGITS (NUM_MODULES * DIGITS_PER_MOD)  // 3 digit

// Pola digit seven segment (Common Anode) – bit 7 = titik desimal (0 = nyala)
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

// ==================== KONFIGURASI LED WIFI ====================
#define LED_WIFI 12   // LED indikator WiFi


// ==================== KONFIGURASI SENSOR ARUS AC ====================
const int PIN_AC_BLOWER    = 34; // Pin ADC Blower (Sensor Asli)
const int PIN_AC_AGITATOR1 = 35; // Pin ADC Agitator 1 (Bypass -> Kirim 0)
const int PIN_AC_AGITATOR2 = 32; // Pin ADC Agitator 2 (Bypass -> Kirim 0)

#define ACTectionRange 100.0        // Model SCT-013 (100A)
#define VREF 3.3                  // Tegangan referensi ESP32 ADC
const float currentThreshold = 0.4; // Ambang batas status aktif (Ampere)
const int samples = 5;             // Jumlah sampel per pembacaan (sesuai ac.ino)

// ==================== PREFERENCES ====================
Preferences preferences;

// ==================== WIFI CONFIGURATION ====================
String wifi_ssid = "";
String wifi_password = "";
bool wifi_configured = false;
bool wifi_connecting = false;
unsigned long lastWifiAttempt = 0;
const unsigned long WIFI_RECONNECT_INTERVAL = 10000; // 10 detik

// ==================== STATE ====================
String partner_id = "";
String client_id = "";
String rmu_name = "";
bool isClaimed = false;
bool isPaired = false;
String pairedBedDryerId = "";
String pairedWarehouseId = "";
String pairedPairingId = "";

// Tracking request
String lastReceivedClaimRequestId = "";
String lastReceivedPairRequestId = "";

// Counter verifikasi
int verificationFailCount = 0;
const int MAX_VERIFICATION_FAIL = 3;

// ==================== BURNER / OPERATIONAL STATE ====================
float targetBurnerTemp = 70.0;
float currentMoisture = 25.0;

enum BurnerStage {
    STAGE_STARTUP,
    STAGE_OPERATING,
    STAGE_COOLDOWN
};
BurnerStage currentStage = STAGE_OPERATING;

// ==================== TIMING & SAMPLING RATA-RATA ====================
const unsigned long HARDWARE_SAMPLE_INTERVAL_MS = 100; // Sampel sensor setiap 100 ms (0.1 detik)
const int SAMPLES_PER_INTERVAL = 50;                   // 50 sampel per 5 detik untuk di-ratarata

unsigned long lastHardwareSampleTime = 0;
unsigned long lastAction = 0;
unsigned long lastDebugPrint = 0;
unsigned long lastReconnectAttempt = 0;

const unsigned long CLAIM_PING_INTERVAL_MS = 1000;
const unsigned long DEVICE_STATUS_INTERVAL_MS = 1000;
const unsigned long SENSOR_INTERVAL_MS = 5000;       // 5 detik telemetry MQTT
const unsigned long DEBUG_INTERVAL_MS = 60000;
const unsigned long RECONNECT_INTERVAL_MS = 5000;

// ==================== LED INDICATOR STATE ====================
unsigned long lastLEDBlinkTime = 0;
bool ledState = LOW;
const unsigned long LED_BLINK_INTERVAL = 500; // Interval kedap-kedip 500ms


// ==================== AKUMULATOR SENSOR (50 SAMPEL PER 5 DETIK) ====================
int sampleCount = 0;

double sumInletTemp = 0.0;
int validInletCount = 0;

double sumBlowerCurrent = 0.0;
int validBlowerCount = 0;

double sumAgitator1Current = 0.0;
int validAgitator1Count = 0;

double sumAgitator2Current = 0.0;
int validAgitator2Count = 0;

// Hasil Rata-Rata 1 Detik untuk MQTT Telemetry & Display Status
float latestInletTemp = NAN;
bool isInletValid = false;

float latestBlowerValue = 0.0;
bool isBlowerStatus = false;
bool isBlowerValid = false;

float latestAgitatorValue = 0.0;
bool isAgitatorStatus = false;
bool isAgitatorValid = false;

// ==================== MQTT TOPICS ====================
String claimPingTopic;
String claimCommandTopic;
String claimResponseTopic;

String deviceStatusTopic;
String deviceCommandTopic;
String deviceResponseTopic;
String devicePairingStatusTopic;
String sensorTopicPrefix;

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
void maintainWiFiConnection();
void resetDevice();
void clearPreferencesOnly();
void showStatus();
void processSerialCommands();
void saveWifiConfig();
void loadWifiConfig();
void setupWiFiFromPreferences();
void handleWifiConfiguration(String input);
void updateSubscriptions();
void updateLEDIndicator();


// Hardware Sensor & Display Functions
float readACCurrentValue(int pin);
float bacaSuhuInletMAX31865(bool &isValid);
void sampleHardwareSensors100ms();
void tampilkanNilaiSevenSegment(int nilai);

// ==================== HARDWARE SENSOR FUNCTIONS ====================

// Fungsi Pembaca Arus AC sesuai kode asli Sensor AC/ac.ino
float readACCurrentValue(int pin) {
    float ACCurrentValue = 0;
    float peakVoltage = 0;
    float voltageVirtualValue = 0;
    int offset = 0;

    // 1. Hitung offset/noise baseline
    for (int i = 0; i < samples; i++) {
        offset += analogRead(pin);
        delay(1);
    }
    offset = offset / samples;

    // 2. Baca peak voltage
    for (int i = 0; i < samples; i++) {
        peakVoltage += abs(analogRead(pin) - offset);
        delay(1);
    }
    peakVoltage = peakVoltage / samples;

    // 3. Konversi ke tegangan RMS (Virtual Value)
    voltageVirtualValue = peakVoltage * 0.707;

    // 4. Konversi ADC ke Volt
    voltageVirtualValue = (voltageVirtualValue / 4095.0) * VREF;

    // 5. Konversi ke Arus (Ampere)
    ACCurrentValue = (voltageVirtualValue / (VREF / 2.0)) * ACTectionRange;

    return ACCurrentValue;
}

float bacaSuhuInletMAX31865(bool &isValid) {
    uint8_t fault = rtd.readFault();
    if (fault) {
        rtd.clearFault();
        isValid = false;
        return NAN;
    }
    float temp = rtd.temperature(RNOMINAL, RREF);

    if (isnan(temp) || temp < -40.0 || temp > 300.0) {
        isValid = false;
        return NAN;
    } else {
        isValid = true;
        return temp;
    }
}

// Fungsi untuk menampilkan nilai 0-999 di 3 digit Seven Segment (Suhu Inlet)
void tampilkanNilaiSevenSegment(int nilai) {
    byte displayData[TOTAL_DIGITS];

    // 1. Set semua digit ke kondisi MATI (pattern ke-10) jika nilai invalid
    for (int i = 0; i < TOTAL_DIGITS; i++) {
        displayData[i] = digitPatterns[10]; // mati
    }

    if (nilai >= 0 && nilai <= 999) {
        // 2. Ekstrak digit ratusan, puluhan, satuan
        int ratusan = (nilai / 100) % 10;
        int puluhan = (nilai / 10) % 10;
        int satuan  = nilai % 10;

        // 3. Isi 3 digit
        displayData[0] = digitPatterns[ratusan];
        displayData[1] = digitPatterns[puluhan];
        displayData[2] = digitPatterns[satuan];

        // Matikan titik desimal pada ketiga digit tersebut
        for (int i = 0; i < TOTAL_DIGITS; i++) {
            displayData[i] |= B10000000; // bit7=1 -> DP off
        }
    }

    // 4. Kirim data secara cascade (dari digit terakhir ke pertama)
    digitalWrite(LOAD_PIN, LOW);
    for (int i = TOTAL_DIGITS - 1; i >= 0; i--) {
        shiftOut(SDI_PIN, SCLK_PIN, MSBFIRST, displayData[i]);
    }
    digitalWrite(LOAD_PIN, HIGH);
    delayMicroseconds(10);
    digitalWrite(LOAD_PIN, LOW);
}

void sampleHardwareSensors100ms() {
    // 1. Sampel Suhu Inlet (MAX31865)
    bool inletValid = false;
    float tempInlet = bacaSuhuInletMAX31865(inletValid);
    if (inletValid) {
        sumInletTemp += tempInlet;
        validInletCount++;
    }

    // 2. Sampel Arus Blower (Pin 34) - Menggunakan sensor asli (ac.ino)
    float currBlower = readACCurrentValue(PIN_AC_BLOWER);
    sumBlowerCurrent += currBlower;
    validBlowerCount++;

    // 3. Agitator 1 & 2 (Bypass membaca sensor fisik -> tetapkan nilai 0.0)
    sumAgitator1Current += 0.0;
    validAgitator1Count++;

    sumAgitator2Current += 0.0;
    validAgitator2Count++;

    sampleCount++;

    // Jika Sudah Terkumpul 50 Sampel (Tepat 5 Detik) -> Hitung Rata-Rata 5 Detik
    if (sampleCount >= SAMPLES_PER_INTERVAL) {

        // Rata-Rata Suhu Inlet
        if (validInletCount > 0) {
            latestInletTemp = sumInletTemp / validInletCount;
            isInletValid = true;
            tampilkanNilaiSevenSegment((int)round(latestInletTemp));
        } else {
            latestInletTemp = NAN;
            isInletValid = false;
            tampilkanNilaiSevenSegment(-1);
        }

        // Rata-Rata Blower (Sensor Asli Pin 34)
        latestBlowerValue = (validBlowerCount > 0) ? (sumBlowerCurrent / validBlowerCount) : 0.0;
        isBlowerValid = true;
        isBlowerStatus = (latestBlowerValue > currentThreshold);

        // Rata-Rata Agitator (Tidak membaca sensor -> selalu 0.0 A & Status false)
        latestAgitatorValue = 0.0;
        isAgitatorValid = true;
        isAgitatorStatus = false;

        // Reset Akumulator untuk 5 Detik Berikutnya
        sampleCount = 0;
        sumInletTemp = 0.0;
        validInletCount = 0;

        sumBlowerCurrent = 0.0;
        validBlowerCount = 0;

        sumAgitator1Current = 0.0;
        validAgitator1Count = 0;

        sumAgitator2Current = 0.0;
        validAgitator2Count = 0;
    }
}

// ==================== SETUP ====================

void setup() {
    Serial.begin(115200);
    delay(1000);
    
    Serial.println("\n==========================================");
    Serial.println("ESP32 SPHA2 (BLOWER SENSOR) - SAMPLING 100MS, RATA-RATA 5S");
    Serial.println("==========================================\n");
    
    Serial.printf("📱 Device Name: %s\n", device_name);
    Serial.printf("🔧 Device ID: %s\n", device_id);
    Serial.printf("🏷️  IoT Type: %s\n", iot_type);

    // Inisialisasi MAX31865 SPI
    SPI.begin(RTD_SCLK, RTD_MISO, RTD_MOSI);
    if (rtd.begin(MAX31865_2WIRE)) {
        rtd.enable50Hz(true);
        rtd.enableBias(true);
        rtd.autoConvert(true);
        Serial.println("✅ Modul MAX31865 (Suhu Inlet) Terdeteksi");
    } else {
        Serial.println("❌ Modul MAX31865 GAGAL Terdeteksi!");
    }

    // Config Pin Sensor AC
    pinMode(PIN_AC_BLOWER, INPUT);
    pinMode(PIN_AC_AGITATOR1, INPUT);
    pinMode(PIN_AC_AGITATOR2, INPUT);
    Serial.println("✅ Sensor Arus AC Blower (Pin 34) Siap | Agitator 1 & 2 (Pin 35, 32) Bypass (0.0A)");

    // Config Pin LED WiFi
    pinMode(LED_WIFI, OUTPUT);
    digitalWrite(LED_WIFI, LOW);
    Serial.println("✅ LED WiFi Indikator Siap (Pin 12)");


    // Konfigurasi Pin Seven Segment (1 Modul x 3 Digit)
    pinMode(SDI_PIN, OUTPUT);
    pinMode(SCLK_PIN, OUTPUT);
    pinMode(LOAD_PIN, OUTPUT);
    digitalWrite(LOAD_PIN, LOW);
    tampilkanNilaiSevenSegment(-1);
    Serial.println("✅ Seven Segment 3 Digit (Suhu Inlet) Siap (SDI: 33, SCLK: 32, LOAD: 25)");
    Serial.println("⏱️  Sistem mengambil 50 sampel tiap 100ms dan mengirim RATA-RATA per 5 detik (Pas angka kelipatan 5).");
    
    // Initialize Preferences
    preferences.begin("iot_spha", false);
    
    // Load state
    loadClaimState();
    loadPairingState();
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
    Serial.println("\n💡 Commands available via Serial Monitor:");
    Serial.println("   • ssid\"nama wifi\", pw\"password\" - Configure WiFi");
    Serial.println("   • status - Show device status");
    Serial.println("   • reset - Reset all data and restart");
    Serial.println("   • clear - Clear preferences only");
    Serial.println("   • wifi_clear - Clear saved WiFi configuration");
    Serial.println("==========================================\n");
}

void setupTopics() {
    claimPingTopic = String("proyek-dua/iot/claim_device/") + iot_type + "/" + device_id;
    claimCommandTopic = String("proyek-dua/iot/claim_command/") + iot_type + "/" + device_id;
    claimResponseTopic = String("proyek-dua/iot/claim_response/") + iot_type + "/" + device_id;
    
    if (isClaimed && partner_id.length() > 0) {
        deviceStatusTopic = String("proyek-dua/iot/status/") + iot_type + "/" + device_id + "/" + partner_id;
        deviceCommandTopic = String("proyek-dua/iot/pairing/") + iot_type + "/" + device_id + "/" + partner_id;
        deviceResponseTopic = String("proyek-dua/iot/pairing/response/") + iot_type + "/" + device_id + "/" + partner_id;
        devicePairingStatusTopic = String("proyek-dua/iot/pairing/status/") + iot_type + "/" + device_id + "/" + partner_id;
        sensorTopicPrefix = String("proyek-dua/iot/sensor/") + iot_type + "/" + device_id + "/" + partner_id;
    } else {
        deviceStatusTopic = "";
        deviceCommandTopic = "";
        deviceResponseTopic = "";
        devicePairingStatusTopic = "";
        sensorTopicPrefix = "";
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
        wifi_connecting = false;
    } else {
        Serial.println("\n✗ WiFi connection failed!");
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

// ==================== LED INDICATOR LOGIC ====================
void updateLEDIndicator() {
    bool wifiConnected = (WiFi.status() == WL_CONNECTED);
    bool mqttConnected = mqttClient.connected();

    if (wifiConnected && mqttConnected) {
        // Terhubung ke WiFi DAN Broker MQTT -> Nyala terus-menerus
        digitalWrite(LED_WIFI, HIGH);
    } else if (wifiConnected && !mqttConnected) {
        // Terhubung ke WiFi tetapi TIDAK terhubung ke Broker MQTT -> Kedap-kedip (blinking)
        unsigned long currentMillis = millis();
        if (currentMillis - lastLEDBlinkTime >= LED_BLINK_INTERVAL) {
            lastLEDBlinkTime = currentMillis;
            ledState = !ledState;
            digitalWrite(LED_WIFI, ledState);
        }
    } else {
        // Tidak terhubung ke WiFi -> LED Mati
        digitalWrite(LED_WIFI, LOW);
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

void updateSubscriptions() {
    if (!mqttClient.connected()) return;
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
                Serial.printf("   Expected: %s, Actual: %s\n", expectedDeviceName.c_str(), device_name);
                return;
            }
        }
    }
    
    Serial.printf("\n📨 MQTT Message received on: %s\n", receivedTopic.c_str());
    Serial.printf("   Message: %s\n", message.c_str());
    
    if (receivedTopic == claimCommandTopic) {
        handleClaimCommand(message);
        return;
    }
    
    if (isClaimed && receivedTopic == deviceCommandTopic) {
        handleDeviceCommand(message);
        return;
    }
    
    Serial.println("⚠️ Topic not matched or device not authorized to process message.");
}

// ==================== CLAIM HANDLER ====================

void handleClaimCommand(String message) {
    Serial.println("\n🔗 PROCESSING CLAIM COMMAND");
    
    if (isClaimed) {
        Serial.println("⚠️ Device already claimed!");
        sendClaimResponse("", false, "Device already claimed");
        return;
    }
    
    DynamicJsonDocument doc(1024);
    DeserializationError error = deserializeJson(doc, message);
    if (error) {
        Serial.println("❌ JSON Parse Failed!");
        sendClaimResponse("", false, "Invalid JSON format");
        return;
    }
    
    String requestId = doc["request_id"] | "";
    String action = doc["action"] | "";
    if (action != "claim") return;
    
    if (requestId.length() > 0 && lastReceivedClaimRequestId == requestId) {
        Serial.println("⚠️ Duplicate claim request, ignoring");
        return;
    }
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
    
    Serial.printf("  Request ID: %s | Partner ID: %s | Client ID: %s | RMU: %s\n",
                  requestId.c_str(), newPartnerId.c_str(), newClientId.c_str(), newRmuName.c_str());
    
    if (expectedDeviceName.length() > 0 && expectedDeviceName != String(device_name)) {
        Serial.println("❌ Device name mismatch!");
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

void updateTopicsAfterClaim() {
    if (partner_id.length() > 0) {
        deviceStatusTopic = String("proyek-dua/iot/status/") + iot_type + "/" + device_id + "/" + partner_id;
        deviceCommandTopic = String("proyek-dua/iot/pairing/") + iot_type + "/" + device_id + "/" + partner_id;
        deviceResponseTopic = String("proyek-dua/iot/pairing/response/") + iot_type + "/" + device_id + "/" + partner_id;
        devicePairingStatusTopic = String("proyek-dua/iot/pairing/status/") + iot_type + "/" + device_id + "/" + partner_id;
        sensorTopicPrefix = String("proyek-dua/iot/sensor/") + iot_type + "/" + device_id + "/" + partner_id;
    }
}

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
    data["device_name_verified"] = success;
    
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
    if (mqttClient.publish(claimResponseTopic.c_str(), output.c_str(), false)) {
        Serial.printf("📡 Claim Response Published to: %s\n", claimResponseTopic.c_str());
    } else {
        Serial.println("❌ Claim Response Publish Failed!");
    }
    mqttClient.loop();
}

// ==================== DEVICE COMMAND HANDLER ====================

void handleDeviceCommand(String message) {
    Serial.println("\n📦 PROCESSING DEVICE COMMAND");
    
    if (!isClaimed) {
        Serial.println("❌ Device not claimed!");
        sendDeviceResponse("", false, "Device not claimed");
        return;
    }
    
    DynamicJsonDocument doc(2048);
    DeserializationError error = deserializeJson(doc, message);
    if (error) {
        Serial.println("❌ JSON Parse Failed!");
        sendDeviceResponse("", false, "Invalid JSON format");
        return;
    }
    
    String requestId = doc["request_id"] | "";
    String action = doc["action"] | "";
    
    if (requestId == "" || action == "") {
        Serial.println("❌ Invalid request parameters");
        return;
    }
    if (lastReceivedPairRequestId == requestId) {
        Serial.println("⚠️ Duplicate pairing request, ignoring");
        return;
    }
    lastReceivedPairRequestId = requestId;
    
    if (action == "pair") {
        JsonObject deviceInfo = doc["device_info"];
        String expectedDeviceName = getValueAsString(deviceInfo["expected_device_name"]);
        
        Serial.println("\n🔐 DEVICE NAME VERIFICATION");
        Serial.printf("  Expected: %s\n", expectedDeviceName.c_str());
        Serial.printf("  Actual:   %s\n", device_name);
        
        if (expectedDeviceName.length() > 0 && expectedDeviceName != String(device_name)) {
            Serial.println("❌ VERIFICATION FAILED!");
            verificationFailCount++;
            sendDeviceResponse(requestId, false, "Device name mismatch");
            if (verificationFailCount >= MAX_VERIFICATION_FAIL) {
                Serial.println("⚠️ Too many verification failures! Resetting device...");
                delay(1000);
                resetDevice();
            }
            return;
        }
        Serial.println("✅ DEVICE NAME VERIFIED!");
        verificationFailCount = 0;
        handlePair(requestId, doc);
    } else if (action == "unpair") {
        handleUnpair(requestId, doc);
    } else {
        Serial.printf("❌ Unknown action: %s\n", action.c_str());
        sendDeviceResponse(requestId, false, "Unknown action");
    }
}

void handlePair(String requestId, DynamicJsonDocument& doc) {
    Serial.println("\n📦 PROCESSING PAIR COMMAND");
    
    if (isPaired) {
        Serial.println("⚠️ Device already paired, resetting pairing state first...");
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
        Serial.println("❌ pairing_info missing!");
        sendDeviceResponse(requestId, false, "pairing_info missing");
        return;
    }
    
    pairedPairingId = getValueAsString(pairingInfo["device_pairing_id"]);
    pairedBedDryerId = getValueAsString(pairingInfo["bed_dryer_id"]);
    pairedWarehouseId = getValueAsString(pairingInfo["warehouse_id"]);
    
    Serial.printf("  Device Pairing ID: %s\n", pairedPairingId.c_str());
    Serial.printf("  Bed Dryer ID:      %s\n", pairedBedDryerId.c_str());
    Serial.printf("  Warehouse ID:      %s\n", pairedWarehouseId.c_str());
    
    if (pairedPairingId.length() > 0 && pairedBedDryerId.length() > 0) {
        isPaired = true;
        savePairingState();
        Serial.println("✅ PAIRING SUCCESSFUL!");
        sendDeviceResponse(requestId, true, "");
        sendPairingStatus();
        lastAction = millis();
    } else {
        Serial.println("❌ Missing required pairing data!");
        sendDeviceResponse(requestId, false, "Missing required data");
    }
}

void handleUnpair(String requestId, DynamicJsonDocument& doc) {
    Serial.println("\n🗑️ PROCESSING UNPAIR COMMAND");
    
    if (!isPaired) {
        Serial.println("❌ Device not paired!");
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

void sendDeviceResponse(String requestId, bool success, String errorMessage) {
    if (!mqttClient.connected() || deviceResponseTopic.length() == 0) {
        if (WiFi.status() == WL_CONNECTED) connectMQTT();
        else return;
    }
    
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
        data["device_name_verified"] = true;
    }
    if (success && !isPaired) {
        data["paired"] = false;
    }
    
    String output;
    serializeJson(response, output);
    if (mqttClient.publish(deviceResponseTopic.c_str(), output.c_str(), false)) {
        Serial.printf("📡 Response Published to: %s\n", deviceResponseTopic.c_str());
    } else {
        Serial.println("❌ Response Publish Failed!");
    }
    mqttClient.loop();
}

void sendPairingStatus() {
    if (!mqttClient.connected() || !isClaimed) {
        if (WiFi.status() == WL_CONNECTED && isClaimed) connectMQTT();
        else return;
    }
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
    if (mqttClient.publish(devicePairingStatusTopic.c_str(), output.c_str(), false)) {
        Serial.printf("📡 Pairing Status Published to: %s\n", devicePairingStatusTopic.c_str());
    } else {
        Serial.println("❌ Pairing Status Publish Failed!");
    }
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
    
    DynamicJsonDocument doc(512);
    
    doc["device_id"] = device_id;
    doc["date"] = getCurrentDate();
    doc["time"] = getCurrentTime();
    
    // 1. Suhu Inlet Rata-Rata 1 Detik (MAX31865 PT100)
    if (isInletValid) {
        doc["inlet_temperature"] = round(latestInletTemp * 100.0) / 100.0;
    } else {
        doc["inlet_temperature"] = nullptr;
    }

    // 2. Kelembaban Inlet (Tidak digunakan -> kirim null)
    doc["inlet_humidity"] = nullptr;

    // 3. Suhu Burner (MAX31865 digunakan untuk Suhu Inlet -> Burner Temp null)
    doc["burner_temperature"] = nullptr;

    // 4. Agitator Rata-Rata Value & Status (Bypass -> kirim 0.0 & false)
    doc["agitator_value"] = 0.0;
    doc["agitator_status"] = false;

    // 5. Blower Value & Status (Sensor Arus AC Pin 34)
    if (isBlowerValid) {
        doc["blower_value"] = round(latestBlowerValue * 100.0) / 100.0;
        doc["blower_status"] = isBlowerStatus;
    } else {
        doc["blower_value"] = nullptr;
        doc["blower_status"] = nullptr;
    }

    // 6. Air Flow Value (Tidak digunakan -> kirim null)
    doc["air_flow_value"] = nullptr;

    // 7. Burner Stage, Target Temperature, Moisture
    doc["burner_stage"] = (int)currentStage;
    doc["target_temperature"] = round(targetBurnerTemp * 100.0) / 100.0;
    doc["moisture"] = round(currentMoisture * 10.0) / 10.0;
    doc["rssi"] = WiFi.RSSI();
    
    String output;
    serializeJson(doc, output);
    
    if (mqttClient.publish(sensorTopic.c_str(), output.c_str(), false)) {
        Serial.printf("📡 SPHA2 Telemetry Sent (Rata-rata 5s): Inlet: %s°C | Blower: %s (%.2fA) | Agitator: OFF (0.00A)\n",
                      isInletValid ? String(latestInletTemp, 2).c_str() : "NULL",
                      isBlowerValid ? (isBlowerStatus ? "ON" : "OFF") : "NULL", latestBlowerValue);
    }
}

// ==================== HELPER FUNCTIONS ====================

String getValueAsString(JsonVariant value) {
    if (value.isNull()) return "";
    if (value.is<String>()) return value.as<String>();
    if (value.is<int>()) return String(value.as<int>());
    if (value.is<float>()) return String(value.as<float>());
    if (value.is<bool>()) return value.as<bool>() ? "1" : "0";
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
        Serial.printf("   → Partner ID: %s\n", partner_id.c_str());
    } else if (isPaired) {
        Serial.println("   Mode: SENSOR MODE (Fully paired)");
        Serial.printf("   → Pairing ID: %s\n", pairedPairingId.c_str());
    }
    Serial.println("─────────────────────────────────────");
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

// ==================== MQTT CONNECTION MAINTENANCE ====================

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
    verificationFailCount = 0;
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
    Serial.println("\n╔══════════════════════════════════════════════════════════════╗");
    Serial.println("║                SPHA2 DEVICE STATUS REPORT                    ║");
    Serial.println("╠══════════════════════════════════════════════════════════════╣");
    Serial.printf("║ Device Name:     %-48s ║\n", device_name);
    Serial.printf("║ Device ID:       %-48s ║\n", device_id);
    Serial.printf("║ IoT Type:        %-48s ║\n", iot_type);
    Serial.println("╠══════════════════════════════════════════════════════════════╣");
    Serial.printf("║ WiFi Status:     %-48s ║\n", WiFi.status() == WL_CONNECTED ? "Connected" : "Disconnected");
    if (WiFi.status() == WL_CONNECTED) {
        Serial.printf("║ WiFi SSID:       %-48s ║\n", wifi_ssid.c_str());
        Serial.printf("║ IP Address:      %-48s ║\n", WiFi.localIP().toString().c_str());
    }
    Serial.printf("║ MQTT Status:     %-48s ║\n", mqttClient.connected() ? "Connected" : "Disconnected");
    Serial.println("╠══════════════════════════════════════════════════════════════╣");
    Serial.printf("║ Claimed:         %-48s ║\n", isClaimed ? "YES" : "NO");
    Serial.printf("║ Paired:          %-48s ║\n", isPaired ? "YES" : "NO");
    Serial.println("╠══════════════════════════════════════════════════════════════╣");
    Serial.printf("║ 🌡️  Inlet Temp (Avg): %-42s ║\n", isInletValid ? (String(latestInletTemp, 2) + " °C").c_str() : "NULL / ERROR");
    Serial.printf("║ 💨 Blower Current(Avg): %-40s ║\n", isBlowerValid ? (String(latestBlowerValue, 3) + " A (" + (isBlowerStatus ? "ON" : "OFF") + ")").c_str() : "NULL / ERROR");
    Serial.printf("║ 🔄 Agitator Total(Avg): %-40s ║\n", "0.000 A (OFF) [Bypassed]");
    Serial.println("╚══════════════════════════════════════════════════════════════╝\n");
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
    }
}

// Helper untuk mengecek waktu pengiriman telemetry pas pada angka jam kelipatan 5 detik (00, 05, 10, 15, dst)
static int lastSentSecondSPHA2 = -1;
static unsigned long lastFallbackSendMillisSPHA2 = 0;

bool isTimeToSendSensorData() {
    struct tm timeinfo;
    if (getLocalTime(&timeinfo, 0)) {
        int currentSec = timeinfo.tm_sec;
        if (currentSec % 5 == 0 && currentSec != lastSentSecondSPHA2) {
            lastSentSecondSPHA2 = currentSec;
            lastFallbackSendMillisSPHA2 = millis();
            return true;
        }
        return false;
    } else {
        // Fallback jika NTP belum tersinkronisasi
        unsigned long now = millis();
        if (now - lastFallbackSendMillisSPHA2 >= SENSOR_INTERVAL_MS) {
            lastFallbackSendMillisSPHA2 = now;
            return true;
        }
        return false;
    }
}

// ==================== MAIN LOOP ====================

void loop() {
    unsigned long now = millis();
    
    processSerialCommands();
    maintainWiFiConnection();
    updateLEDIndicator();


    // 1. Sampel sensor hardware setiap 100 ms
    if (now - lastHardwareSampleTime >= HARDWARE_SAMPLE_INTERVAL_MS) {
        lastHardwareSampleTime = now;
        sampleHardwareSensors100ms();
    }
    
    // 2. Pertahankan koneksi MQTT & kirim data rata-rata 5 detik (pas angka kelipatan 5)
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
