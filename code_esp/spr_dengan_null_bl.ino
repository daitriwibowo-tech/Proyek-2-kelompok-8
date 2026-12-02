#include <WiFi.h>
#include <PubSubClient.h>
#include <ArduinoJson.h>
#include <time.h>
#include <Preferences.h>

// ==================== TAMBAHAN BLUETOOTH ====================
#include "BluetoothSerial.h"

#if !defined(CONFIG_BT_ENABLED) || !defined(CONFIG_BLUEDROID_ENABLED)
#error Bluetooth is not enabled! Please run `make menuconfig` to and enable it
#endif

BluetoothSerial SerialBT;
// ============================================================

// ==================== KONFIGURASI ====================
// WIFI akan dibaca dari Preferences, tidak hardcode lagi
const char* mqtt_broker = "broker.hivemq.com";
const int mqtt_port = 1883;
const char* iot_type = "spr";
const char* device_id = "8";
const char* device_name = "sri_tmb_test666_008";

// ==================== Wifi Uji Coba =======================
// ssid"Idk", pw"I Love IDK"
// ssid"Mahasiswa", pw"@Keretacepat2023"
// ssid"TIARA KOST 2", pw"02122009"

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

// FITUR BARU: Kalibrasi moisture
float moistureCalibrationOffset = 0.0;
String lastReceivedCalibrationRequestId = "";

// FITUR BARU: Target moisture untuk drying session
float targetMoisture = 5.0;
String currentDryerId = "";
bool hasReceivedTarget = false;
String lastReceivedTargetRequestId = "";

// Untuk tracking request
String lastReceivedClaimRequestId = "";
String lastReceivedPairRequestId = "";

// Counter verifikasi
int verificationFailCount = 0;
const int MAX_VERIFICATION_FAIL = 3;

// ==================== TIMING ====================
unsigned long lastAction = 0;
unsigned long lastClaimPing = 0;
unsigned long lastDebugPrint = 0;
unsigned long lastReconnectAttempt = 0;

// Interval berdasarkan mode
const unsigned long CLAIM_PING_INTERVAL_MS = 1000;
const unsigned long DEVICE_STATUS_INTERVAL_MS = 1000;
const unsigned long SENSOR_INTERVAL_MS = 1000;
const unsigned long DEBUG_INTERVAL_MS = 60000;
const unsigned long RECONNECT_INTERVAL_MS = 5000;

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

// FITUR BARU: Variabel State untuk Simulasi Nilai Perlahan & Menurun
float currentMoisture = 30.0;

// KONFIGURASI RANGE PENGURANGAN MOISTURE
const float MOISTURE_REDUCE_MIN = 0.01;
const float MOISTURE_REDUCE_MAX = 0.09;

// KONFIGURASI PROBABILITAS NULL
// Menentukan kesempatan (dalam persen) setiap data mengirimkan nilai NULL
const int NULL_PROBABILITY = 10; // 10% kesempatan

float currentGrainTemp = 36.0;    // Nilai awal pertengahan (30 - 42)
float currentRoomTemp = 29.0;     // Nilai awal pertengahan (25 - 33)
float currentRoomHumidity = 65.0; // Nilai awal pertengahan (50 - 80)

// Forward declarations
void sendClaimResponse(String requestId, bool success, String errorMessage);
void sendDeviceResponse(String requestId, bool success, String errorMessage);
void sendPairingStatus();
void updateTopicsAfterClaim();
void processSerialCommands();
void processBluetoothCommands(); // Deklarasi fungsi baru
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
void saveWifiConfig();
void loadWifiConfig();
void setupWiFiFromPreferences();
void handleWifiConfiguration(String input);

// ==================== SETUP ====================
void setup() {
  Serial.begin(115200);

  // --- TAMBAHAN KODE BLUETOOTH ---
  String btName = String(device_name);
  SerialBT.begin(btName);
  // -------------------------------

  delay(1000);

  Serial.println("\n==========================================");
  Serial.println("ESP32 MQTT - SMART IOT DEVICE");
  Serial.printf("📡 Bluetooth Config Aktif: %s\n", btName.c_str());
  Serial.println("==========================================\n");

  Serial.printf("📱 Device Name: %s\n", device_name);
  Serial.printf("🔧 Device ID: %s\n", device_id);
  Serial.printf("🏷️  IoT Type: %s\n", iot_type);

  // Initialize Preferences
  preferences.begin("iot_device", false);

  // Load semua state dari Preferences
  loadClaimState();
  loadPairingState();
  loadCalibrationState();
  loadTargetState();
  loadWifiConfig();

  setupTopics();

  // Setup WiFi dengan konfigurasi yang sudah disimpan
  if (wifi_configured && wifi_ssid.length() > 0) {
    setupWiFiFromPreferences();
  } else {
    Serial.println("\n⚠️ WiFi not configured yet!");
    Serial.println("📝 Please configure WiFi using format: ssid\"nama wifi\", pw\"password wifi\"");
    Serial.println("   Example: ssid\"Tiara kost\", pw\"Sandi Tanya bu kost\"");
    Serial.println("   Note: Case sensitive and supports spaces!\n");
  }

  setupMQTT();

  configTime(7 * 3600, 0, "pool.ntp.org", "time.nist.gov");

  Serial.println("\n✅ Setup completed!");
  printCurrentMode();
  Serial.println("\n💡 Commands available via Serial Monitor & Bluetooth:");
  Serial.println("   • ssid\"nama wifi\", pw\"password\" - Configure WiFi (supports spaces)");
  Serial.println("   • status - Show device status");
  Serial.println("   • reset - Reset all data and restart");
  Serial.println("   • clear - Clear preferences only");
  Serial.println("   • wifi_clear - Clear saved WiFi configuration");
  Serial.println("   • calib X - Set calibration offset (-50 to 50)");
  Serial.println("   • target X - Set target moisture (1 to 100)");
  Serial.println("   • target_reset - Reset target to default 5%");
  Serial.println("   • set_moist X - Set current moisture for simulation (0 to 100)");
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

  if (wifi_configured && wifi_ssid.length() > 0) {
    Serial.printf("💾 WiFi config loaded: SSID='%s'\n", wifi_ssid.c_str());
  } else {
    Serial.println("💾 No WiFi configuration found");
  }
}

void setupWiFiFromPreferences() {
  if (!wifi_configured || wifi_ssid.length() == 0) {
    Serial.println("❌ WiFi not configured!");
    return;
  }

  Serial.printf("\n📡 Connecting to WiFi: '%s'\n", wifi_ssid.c_str());
  Serial.printf("   Password: '%s'\n", wifi_password.c_str());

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
    Serial.printf("  Signal Strength: %d dBm\n", WiFi.RSSI());
    wifi_connecting = false;
  } else {
    Serial.println("\n✗ WiFi connection failed!");
    Serial.println("  Please check:");
    Serial.println("  1. SSID name (case sensitive)");
    Serial.println("  2. Password (case sensitive)");
    Serial.println("  3. WiFi signal strength");
    Serial.println("  4. Router settings (2.4GHz only)");
    wifi_connecting = false;
  }
}

void handleWifiConfiguration(String input) {
  Serial.println("\n📝 Processing WiFi configuration...");
  Serial.printf("Raw input: '%s'\n", input.c_str());

  input.trim();

  int ssidStart = input.indexOf("ssid\"");
  int pwStart = input.indexOf("pw\"");

  if (ssidStart == -1) {
    Serial.println("❌ Invalid format: Missing 'ssid\"'");
    Serial.println("   Correct format: ssid\"nama wifi\", pw\"password wifi\"");
    Serial.println("   Example: ssid\"Tiara kost\", pw\"Sandi Tanya bu kost\"");
    return;
  }

  if (pwStart == -1) {
    Serial.println("❌ Invalid format: Missing 'pw\"'");
    Serial.println("   Correct format: ssid\"nama wifi\", pw\"password wifi\"");
    return;
  }

  int ssidQuoteStart = ssidStart + 5;
  int ssidQuoteEnd = input.indexOf("\"", ssidQuoteStart);

  if (ssidQuoteEnd > ssidQuoteStart) {
    wifi_ssid = input.substring(ssidQuoteStart, ssidQuoteEnd);
    wifi_ssid.trim();
  } else {
    Serial.println("❌ Invalid SSID format: Missing closing quote");
    return;
  }

  int pwQuoteStart = pwStart + 3;
  int pwQuoteEnd = input.indexOf("\"", pwQuoteStart);

  if (pwQuoteEnd > pwQuoteStart) {
    wifi_password = input.substring(pwQuoteStart, pwQuoteEnd);
  } else {
    Serial.println("❌ Invalid password format: Missing closing quote");
    return;
  }

  if (wifi_ssid.length() == 0) {
    Serial.println("❌ SSID cannot be empty!");
    return;
  }

  if (wifi_password.length() == 0) {
    Serial.println("⚠️ Warning: Password is empty!");
  }

  Serial.println("\n✅ WiFi configuration parsed:");
  Serial.printf("   SSID: '%s' (length: %d)\n", wifi_ssid.c_str(), wifi_ssid.length());
  Serial.printf("   Password: '%s' (length: %d)\n", wifi_password.c_str(), wifi_password.length());

  wifi_configured = true;
  saveWifiConfig();

  Serial.println("\n🔄 Attempting to connect to WiFi...");

  WiFi.disconnect(true);
  delay(1000);

  setupWiFiFromPreferences();

  if (WiFi.status() == WL_CONNECTED) {
    if (mqttClient.connected()) {
      mqttClient.disconnect();
    }
    setupMQTT();
    Serial.println("\n✅ Device is now online and ready!");
  } else {
    Serial.println("\n⚠️ Failed to connect with provided credentials.");
    Serial.println("   You can try again with correct SSID and password.");
  }
}

void maintainWiFiConnection() {
  if (WiFi.status() != WL_CONNECTED) {
    if (!wifi_connecting && (millis() - lastWifiAttempt > WIFI_RECONNECT_INTERVAL)) {
      wifi_connecting = true;
      lastWifiAttempt = millis();
      Serial.println("\n⚠️ WiFi disconnected! Attempting to reconnect...");

      if (wifi_configured && wifi_ssid.length() > 0) {
        Serial.printf("   Reconnecting to: '%s'\n", wifi_ssid.c_str());
        WiFi.begin(wifi_ssid.c_str(), wifi_password.c_str());
      } else {
        Serial.println("❌ No WiFi configuration saved!");
        wifi_connecting = false;
      }
    }

    if (WiFi.status() == WL_CONNECTED) {
      Serial.println("\n✓ WiFi reconnected successfully!");
      Serial.printf("  IP Address: %s\n", WiFi.localIP().toString().c_str());
      Serial.printf("  Signal Strength: %d dBm\n", WiFi.RSSI());
      wifi_connecting = false;

      if (!mqttClient.connected()) {
        connectMQTT();
      }
    } else if (wifi_connecting && (millis() - lastWifiAttempt > 15000)) {
      Serial.println("\n✗ WiFi reconnection timeout!");
      wifi_connecting = false;
    }
  }
}

// ==================== MQTT CONNECTION ====================

void setupMQTT() {
  if (WiFi.status() != WL_CONNECTED) {
    Serial.println("⚠️ Cannot setup MQTT: WiFi not connected");
    return;
  }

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

  if (WiFi.status() != WL_CONNECTED) {
    return false;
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
  if (!mqttClient.connected()) return;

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

  // Filter pesan berdasarkan device name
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
    Serial.println("⚠️ Device already claimed!");
    sendClaimResponse("", false, "Device already claimed");
    return;
  }

  DynamicJsonDocument doc(1024);
  DeserializationError error = deserializeJson(doc, message);
  if (error) {
    Serial.println("❌ Claim JSON Parse Failed!");
    sendClaimResponse("", false, "Invalid JSON format");
    return;
  }

  String requestId = doc["request_id"] | "";
  String action = doc["action"] | "";

  if (action != "claim") {
    Serial.printf("⚠️ Unknown action: %s\n", action.c_str());
    return;
  }

  if (requestId.length() > 0 && lastReceivedClaimRequestId == requestId) {
    Serial.println("⚠️ Duplicate claim request, ignoring");
    return;
  }

  if (requestId.length() > 0) {
    lastReceivedClaimRequestId = requestId;
  }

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

  Serial.println("\n📋 CLAIM INFO:");
  Serial.printf("  Request ID: %s\n", requestId.c_str());
  Serial.printf("  Partner ID: %s\n", newPartnerId.c_str());
  Serial.printf("  Client ID: %s\n", newClientId.c_str());
  Serial.printf("  RMU Name: %s\n", newRmuName.c_str());
  Serial.printf("  Expected Device Name: %s\n", expectedDeviceName.c_str());
  Serial.printf("  Actual Device Name: %s\n", device_name);

  if (expectedDeviceName != String(device_name)) {
    Serial.println("❌ CLAIM FAILED: Device name mismatch!");
    verificationFailCount++;
    sendClaimResponse(requestId, false, "Device name mismatch. Expected: " + expectedDeviceName);

    if (verificationFailCount >= MAX_VERIFICATION_FAIL) {
      Serial.println("⚠️ Too many verification failures! Resetting device...");
      delay(1000);
      resetDevice();
    }
    return;
  }

  if (newPartnerId.length() == 0) {
    Serial.println("❌ CLAIM FAILED: Invalid partner_id (empty)");
    sendClaimResponse(requestId, false, "Invalid partner_id");
    return;
  }

  Serial.println("\n✅ CLAIM SUCCESSFUL!");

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

  JsonObject deviceInfo = doc["device_info"];
  String expectedDeviceName = getValueAsString(deviceInfo["expected_device_name"]);

  Serial.println("\n🔐 TARGET DEVICE NAME VERIFICATION");
  Serial.printf("  Expected: %s\n", expectedDeviceName.c_str());
  Serial.printf("  Actual:   %s\n", device_name);

  if (expectedDeviceName != String(device_name)) {
    Serial.println("❌ TARGET VERIFICATION FAILED: Device name mismatch!");
    verificationFailCount++;
    sendTargetResponse(requestId, false, "Device name mismatch. Expected: " + expectedDeviceName);

    if (verificationFailCount >= MAX_VERIFICATION_FAIL) {
      Serial.println("⚠️ Too many verification failures! Resetting device...");
      delay(1000);
      resetDevice();
    }
    return;
  }

  float newTargetMoisture = doc["target_moisture"] | 5.0;
  String dryerId = doc["dryer_id"] | "";

  if (newTargetMoisture < 1 || newTargetMoisture > 100) {
    sendTargetResponse(requestId, false, "Target moisture out of range (1 to 100)");
    return;
  }

  if (dryerId.length() == 0) {
    sendTargetResponse(requestId, false, "dryer_id is required");
    return;
  }

  float oldTarget = targetMoisture;
  targetMoisture = newTargetMoisture;
  currentDryerId = dryerId;
  hasReceivedTarget = true;

  // LOGIKA BARU: SET KE 35% KETIKA MENDAPATKAN TARGET BARU
  currentMoisture = 35.0;

  saveTargetState();

  Serial.printf("\n✅ TARGET SAVED: %.2f -> %.2f, Dryer: %s\n", oldTarget, newTargetMoisture, dryerId.c_str());
  Serial.println("✅ Simulasi Moisture di-reset ke 35.0%");

  sendTargetResponse(requestId, true, "");
  verificationFailCount = 0;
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
    Serial.printf("⚠️ Unknown calibration action: %s\n", action.c_str());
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

  Serial.println("\n🔐 CALIBRATION DEVICE NAME VERIFICATION");
  Serial.printf("  Expected: %s\n", expectedDeviceName.c_str());
  Serial.printf("  Actual:   %s\n", device_name);

  if (expectedDeviceName != String(device_name)) {
    Serial.println("❌ CALIBRATION FAILED: Device name mismatch!");
    verificationFailCount++;
    sendCalibrationResponse(requestId, false, "Device name mismatch. Expected: " + expectedDeviceName, 0);

    if (verificationFailCount >= MAX_VERIFICATION_FAIL) {
      Serial.println("⚠️ Too many verification failures! Resetting device...");
      delay(1000);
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
    sendCalibrationResponse(requestId, false, "Unsupported sensor type: " + sensorType, 0);
    return;
  }

  if (newOffset < -50 || newOffset > 50) {
    sendCalibrationResponse(requestId, false, "Calibration offset out of range (-50 to 50)", 0);
    return;
  }

  float oldOffset = moistureCalibrationOffset;
  moistureCalibrationOffset = newOffset;

  saveCalibrationState();

  Serial.printf("\n✅ CALIBRATION: offset %.2f -> %.2f\n", oldOffset, newOffset);

  sendCalibrationResponse(requestId, true, "", newOffset);
  verificationFailCount = 0;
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
    Serial.println("❌ Invalid request");
    return;
  }

  if (lastReceivedPairRequestId == requestId) {
    Serial.println("⚠️ Duplicate request, ignoring");
    return;
  }
  lastReceivedPairRequestId = requestId;

  if (action == "pair") {
    String expectedDeviceName = doc["device_info"]["expected_device_name"] | "";

    Serial.println("\n🔐 DEVICE NAME VERIFICATION");
    Serial.printf("  Expected: %s\n", expectedDeviceName.c_str());
    Serial.printf("  Actual:   %s\n", device_name);

    if (expectedDeviceName != String(device_name)) {
      Serial.println("❌ VERIFICATION FAILED!");
      verificationFailCount++;
      sendDeviceResponse(requestId, false, "Device name mismatch. Expected: " + expectedDeviceName);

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
    sendDeviceResponse(requestId, false, "Unknown action");
  }
}

void handlePair(String requestId, DynamicJsonDocument& doc) {
  Serial.println("\n📦 PROCESSING PAIR COMMAND");

  // JIKA SUDAH PAIRED, ESP32 HARUS MENGALAH DAN MERESET DIRINYA
  if (isPaired) {
    Serial.println("⚠️ Device already paired, unpairing first for new pair request...");
    isPaired = false;
    pairedBedDryerId = "";
    pairedWarehouseId = "";
    pairedPairingId = "";
    savePairingState();
    sendPairingStatus();
    delay(500); // Beri jeda sejenak agar sistem stabil sebelum menerima pairing baru
  }

  JsonObject pairingInfo = doc["pairing_info"];
  if (pairingInfo.isNull()) {
    sendDeviceResponse(requestId, false, "pairation_info missing");
    return;
  }

  String newPairingId = getValueAsString(pairingInfo["device_pairing_id"]);
  String newBedDryerId = getValueAsString(pairingInfo["bed_dryer_id"]);
  String newWarehouseId = getValueAsString(pairingInfo["warehouse_id"]);

  if (newPairingId.length() == 0 || newBedDryerId.length() == 0) {
    sendDeviceResponse(requestId, false, "Invalid pairation info");
    return;
  }

  pairedPairingId = newPairingId;
  pairedBedDryerId = newBedDryerId;
  pairedWarehouseId = newWarehouseId;
  isPaired = true;

  savePairingState();

  Serial.println("\n✅ PAIRING SUCCESSFUL!");
  sendDeviceResponse(requestId, true, "");
  sendPairingStatus();
}

void handleUnpair(String requestId, DynamicJsonDocument& doc) {
  Serial.println("\n🗑️ PROCESSING UNPAIR COMMAND");

  if (!isPaired) {
    Serial.println("⚠️ Device not paired!");
    sendDeviceResponse(requestId, false, "Device not paired");
    return;
  }

  isPaired = false;
  pairedBedDryerId = "";
  pairedWarehouseId = "";
  pairedPairingId = "";

  savePairingState();
  sendDeviceResponse(requestId, true, "");
  sendPairingStatus();

  Serial.println("\n✅ DEVICE UNPAIRED");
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
    data["code"] = "TARGET_FAILED";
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
    data["code"] = "CALIBRATION_FAILED";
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

  if (!success && errorMessage.length() > 0) {
    data["message"] = errorMessage;
  }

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

  DynamicJsonDocument doc(512);

  // LOGIKA BARU: PENGURANGAN MOISTURE MENGGUNAKAN VARIABEL HARDCODE
  float rawMoisture = currentMoisture; // Ambil nilai saat ini

  // Konversi batas min & max menjadi bilangan bulat (dikali 10000 agar dapat desimal lebih halus)
  long minRand = (long)(MOISTURE_REDUCE_MIN * 10000);
  long maxRand = (long)(MOISTURE_REDUCE_MAX * 10000);

  // Kurangi nilai moisture secara acak sesuai range hardcode
  float reduceAmount = random(minRand, maxRand + 1) / 10000.0;
  currentMoisture -= reduceAmount;

  // Jika sudah menyentuh 0 atau di bawahnya
  if (currentMoisture <= 0.0) {
    rawMoisture = 0.0;       // Pastikan yang dikirim saat ini adalah 0% pas
    currentMoisture = 30.0;  // Reset nilai ke 30% untuk siklus pengiriman berikutnya
  }

  // LOGIKA: SENSOR LAIN NAIK TURUN PERLAHAN
  // Grain Temp fluktuasi perlahan (-0.2 s/d 0.2)
  currentGrainTemp += random(-2, 3) / 10.0;
  if (currentGrainTemp < 30.0) currentGrainTemp = 30.0;
  if (currentGrainTemp > 42.0) currentGrainTemp = 42.0;
  float grainTemp = currentGrainTemp;

  // Room Temp fluktuasi perlahan (-0.2 s/d 0.2)
  currentRoomTemp += random(-2, 3) / 10.0;
  if (currentRoomTemp < 25.0) currentRoomTemp = 25.0;
  if (currentRoomTemp > 33.0) currentRoomTemp = 33.0;
  float roomTemp = currentRoomTemp;

  // Room Humidity fluktuasi perlahan (-0.5 s/d 0.5)
  currentRoomHumidity += random(-5, 6) / 10.0;
  if (currentRoomHumidity < 50.0) currentRoomHumidity = 50.0;
  if (currentRoomHumidity > 80.0) currentRoomHumidity = 80.0;
  float roomHumidity = currentRoomHumidity;

  float calibratedMoisture = rawMoisture + moistureCalibrationOffset;
  if (calibratedMoisture < 0) calibratedMoisture = 0;
  if (calibratedMoisture > 100) calibratedMoisture = 100;

  // --- IMPLEMENTASI FITUR PELUANG DATA NULL ---
  // Jika angka acak 0-99 lebih kecil dari NULL_PROBABILITY (misal 10), maka nilainya null.

  if (random(0, 100) < NULL_PROBABILITY) {
    doc["moisture"] = nullptr;
  } else {
    doc["moisture"] = calibratedMoisture;
  }

  if (random(0, 100) < NULL_PROBABILITY) {
    doc["moisture_raw"] = nullptr;
  } else {
    doc["moisture_raw"] = rawMoisture;
  }

  doc["moisture_offset"] = moistureCalibrationOffset; // Offset tetap dikirim karena bukan reading sensor

  if (random(0, 100) < NULL_PROBABILITY) {
    doc["grain_temperature"] = nullptr;
  } else {
    doc["grain_temperature"] = grainTemp;
  }

  if (random(0, 100) < NULL_PROBABILITY) {
    doc["room_temperature"] = nullptr;
  } else {
    doc["room_temperature"] = roomTemp;
  }

  if (random(0, 100) < NULL_PROBABILITY) {
    doc["room_humidity"] = nullptr;
  } else {
    doc["room_humidity"] = roomHumidity;
  }
  // --- AKHIR IMPLEMENTASI FITUR PELUANG DATA NULL ---

  doc["date"] = getCurrentDate();
  doc["time"] = getCurrentTime();

  if (hasReceivedTarget) {
    doc["target_moisture"] = targetMoisture;
    doc["dryer_id"] = currentDryerId;
    doc["target_set"] = true;
  } else {
    doc["target_set"] = false;
  }

  String output;
  serializeJson(doc, output);

  mqttClient.publish(sensorTopic.c_str(), output.c_str(), false);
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

void printCurrentMode() {
  Serial.println("\n📡 CURRENT MODE:");
  Serial.println("─────────────────────────────────────────────────");
  if (!isClaimed) {
    Serial.println("   Mode: CLAIM MODE (Waiting for claim)");
  } else if (isClaimed && !isPaired) {
    Serial.println("   Mode: DEVICE STATUS MODE (Claimed, not paired)");
    Serial.printf("   Partner ID: %s\n", partner_id.c_str());
  } else if (isPaired) {
    Serial.println("   Mode: SENSOR MODE (Fully paired)");
    Serial.printf("   Pairing ID: %s\n", pairedPairingId.c_str());
  }
  Serial.println("─────────────────────────────────────────────────");
  Serial.printf("   Claimed: %s\n", isClaimed ? "YES" : "NO");
  Serial.printf("   Paired: %s\n", isPaired ? "YES" : "NO");
  Serial.printf("   WiFi: %s\n", WiFi.status() == WL_CONNECTED ? "Connected" : "Disconnected");
  if (WiFi.status() == WL_CONNECTED) {
    Serial.printf("   WiFi SSID: %s\n", wifi_ssid.c_str());
  }
  Serial.printf("   🔥 Moisture Offset: %.2f%%\n", moistureCalibrationOffset);
  Serial.printf("   🔥 Target Moisture: %.2f%%\n", targetMoisture);
  Serial.println("─────────────────────────────────────────────────");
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
}

void loadCalibrationState() {
  moistureCalibrationOffset = preferences.getFloat("moisture_offset", 0.0);
}

void saveTargetState() {
  preferences.putFloat("target_moisture", targetMoisture);
  preferences.putString("current_dryer_id", currentDryerId);
  preferences.putBool("has_target", hasReceivedTarget);
}

void loadTargetState() {
  targetMoisture = preferences.getFloat("target_moisture", 5.0);
  currentDryerId = preferences.getString("current_dryer_id", "");
  hasReceivedTarget = preferences.getBool("has_target", false);
}

void resetTargetState() {
  targetMoisture = 5.0;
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

// ==================== MAINTENANCE ====================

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
  Serial.println("Clearing all preferences and restarting...");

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
  targetMoisture = 5.0;
  currentDryerId = "";
  hasReceivedTarget = false;
  wifi_ssid = "";
  wifi_password = "";
  wifi_configured = false;

  Serial.println("✅ All data cleared!");
  Serial.println("Restarting in 2 seconds...");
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
  Serial.println("║                    DEVICE STATUS REPORT                        ║");
  Serial.println("╠════════════════════════════════════════════════════════════════╣");
  Serial.printf("║ Device Name:     %-50s ║\n", device_name);
  Serial.printf("║ Device ID:       %-50s ║\n", device_id);
  Serial.printf("║ IoT Type:        %-50s ║\n", iot_type);
  Serial.println("╠════════════════════════════════════════════════════════════════╣");
  Serial.printf("║ WiFi Status:     %-50s ║\n", WiFi.status() == WL_CONNECTED ? "Connected" : "Disconnected");
  if (WiFi.status() == WL_CONNECTED) {
    Serial.printf("║ WiFi SSID:       %-50s ║\n", wifi_ssid.c_str());
    Serial.printf("║ IP Address:      %-50s ║\n", WiFi.localIP().toString().c_str());
    Serial.printf("║ Signal Strength: %-50s ║\n", String(WiFi.RSSI()) + " dBm");
    Serial.printf("║ MAC Address:     %-50s ║\n", WiFi.macAddress().c_str());
  } else {
    Serial.printf("║ WiFi SSID:       %-50s ║\n", wifi_configured ? wifi_ssid.c_str() : "Not configured");
    if (wifi_configured) {
      Serial.printf("║ WiFi Password:   %-50s ║\n", "********");
    }
  }
  Serial.printf("║ MQTT Status:     %-50s ║\n", mqttClient.connected() ? "Connected" : "Disconnected");
  Serial.println("╠════════════════════════════════════════════════════════════════╣");
  Serial.printf("║ Claimed:         %-50s ║\n", isClaimed ? "YES" : "NO");
  if (isClaimed) {
    Serial.printf("║ Partner ID:      %-50s ║\n", partner_id.c_str());
  }
  Serial.printf("║ Paired:       %-50s ║\n", isPaired ? "YES" : "NO");
  if (isPaired) {
    Serial.printf("║ Pairing ID: %-50s ║\n", pairedPairingId.c_str());
  }
  Serial.println("╠════════════════════════════════════════════════════════════════╣");
  Serial.printf("║ 🔥 Moisture Offset: %-42s ║\n", String(moistureCalibrationOffset, 2).c_str());
  Serial.printf("║ 🔥 Target Moisture: %-42s ║\n", String(targetMoisture, 2).c_str());
  Serial.printf("║ 🔥 Target Set:      %-42s ║\n", hasReceivedTarget ? "YES" : "NO");
  Serial.println("╠════════════════════════════════════════════════════════════════╣");
  Serial.printf("║ Verification Fail: %-38d ║\n", verificationFailCount);
  Serial.printf("║ Free Heap:          %-38d ║\n", ESP.getFreeHeap());
  Serial.println("╚════════════════════════════════════════════════════════════════╝\n");
}

void processSerialCommands() {
  // --- Fungsi asli tidak diubah ---
  if (Serial.available()) {
    String command = Serial.readStringUntil('\n');
    command.trim();

    Serial.printf("\n🔍 Received command: '%s'\n", command.c_str());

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
      Serial.println("   Please configure new WiFi using:");
      Serial.println("   ssid\"nama wifi\", pw\"password wifi\"");
    }
    else if (lowerCommand.startsWith("calib ")) {
      float newOffset = command.substring(6).toFloat();
      if (newOffset >= -50 && newOffset <= 50) {
        float oldOffset = moistureCalibrationOffset;
        moistureCalibrationOffset = newOffset;
        saveCalibrationState();
        Serial.printf("✅ Calibration offset changed from %.2f to %.2f\n", oldOffset, newOffset);
      } else {
        Serial.println("❌ Invalid offset! Range: -50 to 50");
      }
    }
    else if (lowerCommand.startsWith("target ")) {
      float newTarget = command.substring(7).toFloat();
      if (newTarget >= 1 && newTarget <= 100) {
        float oldTarget = targetMoisture;
        targetMoisture = newTarget;
        hasReceivedTarget = true;
        saveTargetState();
        Serial.printf("✅ Target moisture changed from %.2f to %.2f\n", oldTarget, newTarget);
      } else {
        Serial.println("❌ Invalid target! Range: 1 to 100");
      }
    }
    else if (lowerCommand == "target_reset") {
      resetTargetState();
      Serial.println("✅ Target moisture reset to default 5%");
    }
    else if (lowerCommand.startsWith("set_moist ")) {
      float setMoist = command.substring(10).toFloat();
      if (setMoist >= 0 && setMoist <= 100) {
        currentMoisture = setMoist;
        Serial.printf("✅ Current moisture simulation manually set to %.2f%%\n", setMoist);
      } else {
        Serial.println("❌ Invalid moisture! Range: 0 to 100");
      }
    }
    else if (command.length() > 0) {
      Serial.printf("❌ Unknown command: '%s'\n", command.c_str());
      Serial.println("\n📋 Available commands:");
      Serial.println("  • ssid\"nama wifi\", pw\"password wifi\" - Configure WiFi");
      Serial.println("  • status - Show device status");
      Serial.println("  • reset - Reset all data");
      Serial.println("  • clear - Clear preferences");
      Serial.println("  • wifi_clear - Clear WiFi config");
      Serial.println("  • calib [value] - Set calibration");
      Serial.println("  • target [value] - Set target moisture");
      Serial.println("  • target_reset - Reset target");
      Serial.println("  • set_moist [value] - Set current simulated moisture");
    }
  }
}

// ==================== FUNGSI BARU BLUETOOTH ====================
void processBluetoothCommands() {
  if (SerialBT.available()) {
    String command = SerialBT.readStringUntil('\n');
    command.trim();

    Serial.printf("\n📱 Command dari Bluetooth: '%s'\n", command.c_str());

    // Command Parsing untuk WiFi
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
      Serial.println("✅ Preferences cleared.");
      SerialBT.println("PREFERENCES_CLEARED");
    }
    else if (lowerCommand == "wifi_clear") {
      wifi_ssid = "";
      wifi_password = "";
      wifi_configured = false;
      saveWifiConfig();
      Serial.println("✅ WiFi configuration cleared!");
      SerialBT.println("WIFI_CLEARED");
    }
    else if (lowerCommand.startsWith("calib ")) {
      float newOffset = command.substring(6).toFloat();
      if (newOffset >= -50 && newOffset <= 50) {
        float oldOffset = moistureCalibrationOffset;
        moistureCalibrationOffset = newOffset;
        saveCalibrationState();
        Serial.printf("✅ Calibration offset changed from %.2f to %.2f\n", oldOffset, newOffset);
        SerialBT.println("CALIB_CHANGED");
      } else {
        Serial.println("❌ Invalid offset!");
        SerialBT.println("INVALID_OFFSET");
      }
    }
    else if (lowerCommand.startsWith("target ")) {
      float newTarget = command.substring(7).toFloat();
      if (newTarget >= 1 && newTarget <= 100) {
        targetMoisture = newTarget;
        hasReceivedTarget = true;
        saveTargetState();
        Serial.println("✅ Target moisture updated.");
        SerialBT.println("TARGET_CHANGED");
      } else {
        Serial.println("❌ Invalid target!");
        SerialBT.println("INVALID_TARGET");
      }
    }
    else if (lowerCommand == "target_reset") {
      resetTargetState();
      Serial.println("✅ Target reset.");
      SerialBT.println("TARGET_RESET");
    }
    else if (lowerCommand.startsWith("set_moist ")) {
      float setMoist = command.substring(10).toFloat();
      if (setMoist >= 0 && setMoist <= 100) {
        currentMoisture = setMoist;
        Serial.println("✅ Moisture updated.");
        SerialBT.println("MOIST_SET");
      }
    }
    else if (command.length() > 0) {
      Serial.printf("❌ Unknown command: '%s'\n", command.c_str());
      SerialBT.println("UNKNOWN_COMMAND");
    }
  }
}

// ==================== MAIN LOOP ====================

void loop() {
  unsigned long now = millis();

  processSerialCommands();      // Fungsi asli dipertahankan
  processBluetoothCommands();   // <-- Pemanggilan fungsi bluetooth ditambahkan disini

  maintainWiFiConnection();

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
      if (now - lastAction >= SENSOR_INTERVAL_MS) {
        lastAction = now;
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
