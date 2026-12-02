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
const char* iot_type = "spha";
const char* device_id = "9";
const char* device_name = "sri_pmn_test666_009";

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

// Untuk tracking request
String lastReceivedClaimRequestId = "";
String lastReceivedPairRequestId = "";

// Counter verifikasi
int verificationFailCount = 0;
const int MAX_VERIFICATION_FAIL = 3;

// ==================== BURNER SENSOR VARIABLES ====================
float currentBurnerTemp = 30.0;
bool currentAgitatorStatus = false;
unsigned long agitatorToggleTime = 0;
float targetBurnerTemp = 70.0;
float targetMoisture = 25.0;
float currentMoisture = 25.0;

// KONFIGURASI PROBABILITAS NULL
// Menentukan kesempatan (dalam persen) setiap data mengirimkan nilai NULL
const int NULL_PROBABILITY = 10; // 10% kesempatan

// FITUR BARU: Variabel Target untuk efek naik/turun perlahan
float currentAgitatorValue = 120.5;
float targetAgitatorValue = 120.5;

float currentBlowerValue = 1500.0;
float targetBlowerValue = 1500.0;

float currentAirFlowValue = 2.45;
float targetAirFlowValue = 2.45;

float currentInletHumidity = 65.0;
float targetInletHumidity = 65.0;

// Timing 1 Menit & Status Fluktuasi
unsigned long lastValueToggleTime = 0;
bool isLowState = false;

enum BurnerStage {
    STAGE_STARTUP,
    STAGE_OPERATING,
    STAGE_COOLDOWN
};
BurnerStage currentStage = STAGE_STARTUP;
unsigned long stageStartTime = 0;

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

// ==================== GLOBAL ====================
WiFiClient espClient;
PubSubClient mqttClient(espClient);
unsigned long messageCount = 0;

// Forward declarations
void sendClaimResponse(String requestId, bool success, String errorMessage);
void sendDeviceResponse(String requestId, bool success, String errorMessage);
void sendPairingStatus();
void updateTopicsAfterClaim();
void processSerialCommands();
void processBluetoothCommands(); // Deklarasi fungsi baru
void updateSubscriptions();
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
    Serial.println("ESP32 SPHA - SMART IOT DEVICE");
    Serial.printf("📡 Bluetooth Config Aktif: %s\n", btName.c_str());
    Serial.println("==========================================\n");

    Serial.printf("📱 Device Name: %s\n", device_name);
    Serial.printf("🔧 Device ID: %s\n", device_id);
    Serial.printf("🏷️  IoT Type: %s\n", iot_type);

    // Initialize Preferences
    preferences.begin("iot_spha", false);

    // Load semua state dari Preferences
    loadClaimState();
    loadPairingState();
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

    // Initialize timers
    stageStartTime = millis();
    agitatorToggleTime = millis();
    lastValueToggleTime = millis();

    Serial.println("\n✅ Setup completed!");
    printCurrentMode();
    Serial.println("\n💡 Commands available via Serial Monitor & Bluetooth:");
    Serial.println("   • ssid\"nama wifi\", pw\"password\" - Configure WiFi (supports spaces)");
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

    Serial.println("\n📡 MQTT Topics:");
    Serial.printf("  Claim Ping: %s\n", claimPingTopic.c_str());
    Serial.printf("  Claim Command: %s\n", claimCommandTopic.c_str());
    Serial.printf("  Claim Response: %s\n", claimResponseTopic.c_str());
    if (isClaimed && partner_id.length() > 0) {
        Serial.printf("  Device Status: %s\n", deviceStatusTopic.c_str());
        Serial.printf("  Device Command: %s\n", deviceCommandTopic.c_str());
        Serial.printf("  Device Response: %s\n", deviceResponseTopic.c_str());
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

    Serial.println("\n🔍 Character check:");
    Serial.print("   SSID characters: ");
    for (int i = 0; i < wifi_ssid.length(); i++) {
        Serial.printf("[%c] ", wifi_ssid[i]);
    }
    Serial.println();
    Serial.print("   Password characters: ");
    for (int i = 0; i < wifi_password.length(); i++) {
        Serial.printf("[%c] ", wifi_password[i]);
    }
    Serial.println();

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

    if (receivedTopic == claimCommandTopic) {
        handleClaimCommand(message);
        return;
    }

    if (isClaimed && receivedTopic == deviceCommandTopic) {
        handleDeviceCommand(message);
        return;
    }

    Serial.println("⚠️ Unknown topic or not authorized to process");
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

void updateTopicsAfterClaim() {
    if (partner_id.length() > 0) {
        deviceStatusTopic = String("proyek-dua/iot/status/") + iot_type + "/" + device_id + "/" + partner_id;
        deviceCommandTopic = String("proyek-dua/iot/pairing/") + iot_type + "/" + device_id + "/" + partner_id;
        deviceResponseTopic = String("proyek-dua/iot/pairing/response/") + iot_type + "/" + device_id + "/" + partner_id;
        devicePairingStatusTopic = String("proyek-dua/iot/pairing/status/") + iot_type + "/" + device_id + "/" + partner_id;
        sensorTopicPrefix = String("proyek-dua/iot/sensor/") + iot_type + "/" + device_id + "/" + partner_id;

        Serial.println("\n📡 Topics updated after claim:");
        Serial.printf("  Device Status: %s\n", deviceStatusTopic.c_str());
        Serial.printf("  Device Command: %s\n", deviceCommandTopic.c_str());
        Serial.printf("  Device Response: %s\n", deviceResponseTopic.c_str());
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

    mqttClient.publish(claimResponseTopic.c_str(), output.c_str(), false);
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

    if (isPaired) {
        Serial.println("⚠️ Device already paired, unpairing first...");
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
        sendDeviceResponse(requestId, false, "pairation_info missing");
        return;
    }

    pairedPairingId = getValueAsString(pairingInfo["device_pairing_id"]);
    pairedBedDryerId = getValueAsString(pairingInfo["bed_dryer_id"]);
    pairedWarehouseId = getValueAsString(pairingInfo["warehouse_id"]);

    Serial.printf("  Device Pairing ID: %s\n", pairedPairingId.c_str());
    Serial.printf("  Bed Dryer ID: %s\n", pairedBedDryerId.c_str());
    Serial.printf("  Warehouse ID: %s\n", pairedWarehouseId.c_str());

    if (pairedPairingId.length() > 0 && pairedBedDryerId.length() > 0) {
        isPaired = true;
        savePairingState();

        Serial.println("\n✅ PAIRING SUCCESSFUL!");
        sendDeviceResponse(requestId, true, "");
        sendPairingStatus();
        lastAction = millis();
    } else {
        sendDeviceResponse(requestId, false, "Missing required data");
    }
}

void handleUnpair(String requestId, DynamicJsonDocument& doc) {
    Serial.println("\n🗑️ PROCESSING UNPAIR COMMAND");

    if (!isPaired) {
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

    if (!success && errorMessage.length() > 0) {
        data["message"] = errorMessage;
    }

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

// ==================== BURNER SIMULATION ====================

void updateBurnerSimulation() {
    unsigned long elapsed = (millis() - stageStartTime) / 1000;
    unsigned long now = millis();

    // Logika asli untuk Burner Stage dan Inlet Temperature
    switch (currentStage) {
        case STAGE_STARTUP:
            if (elapsed > 30) {
                currentStage = STAGE_OPERATING;
                stageStartTime = millis();
                Serial.println("🔥 Burner: STARTUP → OPERATING");
            }
            break;
        case STAGE_OPERATING:
            if (elapsed > random(300, 600)) {
                currentStage = STAGE_COOLDOWN;
                stageStartTime = millis();
                Serial.println("🌡️ Burner: OPERATING → COOLDOWN");
            }
            break;
        case STAGE_COOLDOWN:
            if (elapsed > 60) {
                currentStage = STAGE_STARTUP;
                stageStartTime = millis();
                Serial.println("⏱️ Burner: COOLDOWN → STARTUP");
            }
            break;
    }

    elapsed = (millis() - stageStartTime) / 1000;
    float targetTemp;

    switch (currentStage) {
        case STAGE_STARTUP:
            targetTemp = (elapsed < 30) ? 30 + (targetBurnerTemp - 30) * (elapsed / 30.0) : targetBurnerTemp;
            targetTemp += getRandomNoise(2.0);
            break;
        case STAGE_OPERATING:
            targetTemp = targetBurnerTemp + getRandomNoise(5.0);
            break;
        case STAGE_COOLDOWN:
            targetTemp = (elapsed < 60) ? targetBurnerTemp * (1 - elapsed / 60.0) + 30 * (elapsed / 60.0) : 30;
            targetTemp += getRandomNoise(1.0);
            break;
    }

    currentBurnerTemp = currentBurnerTemp * 0.7 + targetTemp * 0.3;
    currentBurnerTemp = constrain(currentBurnerTemp, 25.0, 120.0);

    currentMoisture -= 0.001;
    if (currentMoisture < 5.0) currentMoisture = 5.0;

    targetBurnerTemp = constrain(60.0 + (currentMoisture - 5.0) * 0.5, 55.0, 85.0);

    // ---------------- LOGIKA BARU: AGITATOR, BLOWER, AIRFLOW ----------------

    // Setiap 1 menit, peluang 50% untuk berubah State (Naik / Turun 50%)
    if (now - lastValueToggleTime >= 60000) {
        lastValueToggleTime = now;

        // Peluang 50% untuk menukar status (jadi bisa saja 1 menit kedepan tidak menukar status alias tetap)
        if (random(0, 100) < 50) {
            isLowState = !isLowState;
        }

        if (isLowState) {
            targetAgitatorValue = 60.25; // 50% dari 120.50 (berubah ke low)
            targetBlowerValue = 750.0;   // 50% dari 1500.0 (berubah ke low)
            targetAirFlowValue = 1.22;   // 50% dari 2.45 (berubah ke low)
        } else {
            targetAgitatorValue = 120.50; // Kembali ke high
            targetBlowerValue = 1500.0;   // Kembali ke high
            targetAirFlowValue = 2.45;    // Kembali ke high
        }
    }

    // Smoothing: Perlahan mendekati Target (Naik / Turun tidak drastis)
    // 0.85 & 0.15 mengatur seberapa lambat perubahannya. Semakin besar nilai pertama, makin lambat.
    currentAgitatorValue = (currentAgitatorValue * 0.85) + (targetAgitatorValue * 0.15);
    currentBlowerValue = (currentBlowerValue * 0.85) + (targetBlowerValue * 0.15);

    // Airflow perlahan membuntuti pergerakan blower dengan nilai smoothing yang lebih besar (lebih lambat merambat)
    currentAirFlowValue = (currentAirFlowValue * 0.90) + (targetAirFlowValue * 0.10);

    // Kelembaban perlahan berubah-ubah dengan sedikit noise buatan
    targetInletHumidity += getRandomNoise(1.5);
    targetInletHumidity = constrain(targetInletHumidity, 40.0, 85.0); // Jaga agar masuk akal
    currentInletHumidity = (currentInletHumidity * 0.9) + (targetInletHumidity * 0.1);
}

float getRandomNoise(float maxNoise) {
    return ((float)random(-100, 100) / 100.0) * maxNoise;
}

// ==================== SEND FUNCTIONS ====================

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

    updateBurnerSimulation();

    if (millis() - agitatorToggleTime >= (currentAgitatorStatus ? 45000 : 15000)) {
        currentAgitatorStatus = !currentAgitatorStatus;
        agitatorToggleTime = millis();
        Serial.printf("🔄 Agitator: %s\n", currentAgitatorStatus ? "ON" : "OFF");
    }

    String sensorTopic = sensorTopicPrefix + "/" + pairedPairingId;

    // Memperbesar DynamicJsonDocument sedikit agar aman dengan kondisi nullptr
    DynamicJsonDocument doc(512);

    doc["device_id"] = device_id;
    doc["date"] = getCurrentDate();
    doc["time"] = getCurrentTime();

    // --- IMPLEMENTASI FITUR PELUANG DATA NULL ---
    if (random(0, 100) < NULL_PROBABILITY) {
        doc["inlet_temperature"] = nullptr;
    } else {
        doc["inlet_temperature"] = round(currentBurnerTemp * 100) / 100.0;
    }

    if (random(0, 100) < NULL_PROBABILITY) {
        doc["inlet_humidity"] = nullptr;
    } else {
        doc["inlet_humidity"] = round(currentInletHumidity * 100) / 100.0;
    }

    if (random(0, 100) < NULL_PROBABILITY) {
        doc["burner_temperature"] = nullptr;
    } else {
        doc["burner_temperature"] = round(currentBurnerTemp * 100) / 100.0;
    }

    if (random(0, 100) < NULL_PROBABILITY) {
        doc["agitator_value"] = nullptr;
    } else {
        doc["agitator_value"] = round(currentAgitatorValue * 100) / 100.0;
    }

    if (random(0, 100) < NULL_PROBABILITY) {
        doc["agitator_status"] = nullptr;
    } else {
        doc["agitator_status"] = currentAgitatorStatus;
    }

    if (random(0, 100) < NULL_PROBABILITY) {
        doc["blower_value"] = nullptr;
    } else {
        doc["blower_value"] = round(currentBlowerValue * 100) / 100.0;
    }

    if (random(0, 100) < NULL_PROBABILITY) {
        doc["blower_status"] = nullptr;
    } else {
        doc["blower_status"] = currentAgitatorStatus;
    }

    if (random(0, 100) < NULL_PROBABILITY) {
        doc["air_flow_value"] = nullptr;
    } else {
        doc["air_flow_value"] = round(currentAirFlowValue * 100) / 100.0;
    }

    if (random(0, 100) < NULL_PROBABILITY) {
        doc["burner_stage"] = nullptr;
    } else {
        doc["burner_stage"] = (int)currentStage;
    }

    if (random(0, 100) < NULL_PROBABILITY) {
        doc["target_temperature"] = nullptr;
    } else {
        doc["target_temperature"] = round(targetBurnerTemp * 100) / 100.0;
    }

    if (random(0, 100) < NULL_PROBABILITY) {
        doc["moisture"] = nullptr;
    } else {
        doc["moisture"] = round(currentMoisture * 10) / 10.0;
    }
    // --- AKHIR IMPLEMENTASI FITUR PELUANG DATA NULL ---

    doc["rssi"] = WiFi.RSSI();

    String output;
    serializeJson(doc, output);

    if (mqttClient.publish(sensorTopic.c_str(), output.c_str(), false)) {
        const char* stageNames[] = {"STARTUP", "OPERATING", "COOLDOWN"};
        Serial.printf("📡 Sensor sent: %.1f°C | Target: %.1f°C | Moisture: %.1f%% | Agitator: %s | Stage: %s\n",
                     currentBurnerTemp, targetBurnerTemp, currentMoisture,
                     currentAgitatorStatus ? "ON" : "OFF", stageNames[currentStage]);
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
        Serial.printf("   → Sending claim ping every %d seconds\n", CLAIM_PING_INTERVAL_MS / 1000);
        Serial.println("   → Subscribed to: claim_command only");
    } else if (isClaimed && !isPaired) {
        Serial.println("   Mode: DEVICE STATUS MODE (Claimed, not paired)");
        Serial.printf("   → Sending device status every %d seconds\n", DEVICE_STATUS_INTERVAL_MS / 1000);
        Serial.printf("   → Partner ID: %s\n", partner_id.c_str());
        Serial.printf("   → Client: %s - %s\n", client_id.c_str(), rmu_name.c_str());
        Serial.println("   → Subscribed to: claim_command, device_command");
    } else if (isPaired) {
        Serial.println("   Mode: SENSOR MODE (Fully paired)");
        Serial.printf("   → Sending sensor data every %d seconds\n", SENSOR_INTERVAL_MS / 1000);
        Serial.printf("   → Pairing ID: %s\n", pairedPairingId.c_str());
        Serial.println("   → Subscribed to: claim_command, device_command");
    }
    Serial.println("─────────────────────────────────────");
    Serial.printf("   Claimed: %s\n", isClaimed ? "YES" : "NO");
    Serial.printf("   Paired: %s\n", isPaired ? "YES" : "NO");
    Serial.printf("   WiFi: %s\n", WiFi.status() == WL_CONNECTED ? "Connected" : "Disconnected");
    if (WiFi.status() == WL_CONNECTED) {
        Serial.printf("   WiFi SSID: %s\n", wifi_ssid.c_str());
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
    Serial.println("💾 Claim state saved to Preferences");
}

void loadClaimState() {
    isClaimed = preferences.getBool("claimed", false);
    partner_id = preferences.getString("partner_id", "");
    client_id = preferences.getString("client_id", "");
    rmu_name = preferences.getString("rmu_name", "");
    verificationFailCount = preferences.getInt("verif_fail", 0);

    if (isClaimed) {
        Serial.println("💾 Claim state loaded from Preferences");
        Serial.printf("   Claimed: YES, Partner ID: %s\n", partner_id.c_str());
        Serial.printf("   Client: %s - %s\n", client_id.c_str(), rmu_name.c_str());
        Serial.printf("   Verification failures: %d\n", verificationFailCount);
    } else {
        Serial.println("💾 Claim state loaded: NOT CLAIMED");
    }
}

void savePairingState() {
    preferences.putBool("paired", isPaired);
    preferences.putString("pair_id", pairedPairingId);
    preferences.putString("bed_dryer_id", pairedBedDryerId);
    preferences.putString("warehouse_id", pairedWarehouseId);
    Serial.println("💾 Pairing state saved to Preferences");
}

void loadPairingState() {
    isPaired = preferences.getBool("paired", false);
    pairedPairingId = preferences.getString("pair_id", "");
    pairedBedDryerId = preferences.getString("bed_dryer_id", "");
    pairedWarehouseId = preferences.getString("warehouse_id", "");

    if (isPaired) {
        Serial.println("💾 Pairing state loaded from Preferences");
        Serial.printf("   Paired: YES, ID: %s\n", pairedPairingId.c_str());
        Serial.printf("   Bed Dryer ID: %s\n", pairedBedDryerId.c_str());
    } else {
        Serial.println("💾 Pairing state loaded: NOT PAIRED");
    }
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
    verificationFailCount = 0;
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
    Serial.println("\n╔══════════════════════════════════════════════════════════════╗");
    Serial.println("║                 SPHA DEVICE STATUS REPORT                 ║");
    Serial.println("╠══════════════════════════════════════════════════════════════╣");
    Serial.printf("║ Device Name:     %-48s ║\n", device_name);
    Serial.printf("║ Device ID:       %-48s ║\n", device_id);
    Serial.printf("║ IoT Type:        %-48s ║\n", iot_type);
    Serial.println("╠══════════════════════════════════════════════════════════════╣");
    Serial.printf("║ WiFi Status:     %-48s ║\n", WiFi.status() == WL_CONNECTED ? "Connected" : "Disconnected");
    if (WiFi.status() == WL_CONNECTED) {
        Serial.printf("║ WiFi SSID:       %-48s ║\n", wifi_ssid.c_str());
        Serial.printf("║ IP Address:      %-48s ║\n", WiFi.localIP().toString().c_str());
        Serial.printf("║ Signal Strength: %-48s ║\n", String(WiFi.RSSI()) + " dBm");
        Serial.printf("║ MAC Address:     %-48s ║\n", WiFi.macAddress().c_str());
    } else {
        Serial.printf("║ WiFi SSID:       %-48s ║\n", wifi_configured ? wifi_ssid.c_str() : "Not configured");
    }
    Serial.printf("║ MQTT Status:     %-48s ║\n", mqttClient.connected() ? "Connected" : "Disconnected");
    Serial.println("╠══════════════════════════════════════════════════════════════╣");
    Serial.printf("║ Claimed:         %-48s ║\n", isClaimed ? "YES" : "NO");
    if (isClaimed) {
        Serial.printf("║ Partner ID:      %-48s ║\n", partner_id.c_str());
        Serial.printf("║ Client ID:       %-48s ║\n", client_id.c_str());
        Serial.printf("║ RMU Name:        %-48s ║\n", rmu_name.c_str());
    }
    Serial.printf("║ Paired:       %-48s ║\n", isPaired ? "YES" : "NO");
    if (isPaired) {
        Serial.printf("║ Pairing ID: %-48s ║\n", pairedPairingId.c_str());
        Serial.printf("║ Bed Dryer ID:    %-48s ║\n", pairedBedDryerId.c_str());
        Serial.printf("║ Burner Temp:     %-48.1f°C ║\n", currentBurnerTemp);
        Serial.printf("║ Target Temp:     %-48.1f°C ║\n", targetBurnerTemp);
        Serial.printf("║ Moisture:        %-48.1f%% ║\n", currentMoisture);
        Serial.printf("║ Agitator:        %-48s ║\n", currentAgitatorStatus ? "ON" : "OFF");
    }
    Serial.println("╠══════════════════════════════════════════════════════════════╣");
    Serial.printf("║ Verification Fail: %-40d ║\n", verificationFailCount);
    Serial.printf("║ Messages Received: %-40d ║\n", messageCount);
    Serial.printf("║ Free Heap:         %-40d ║\n", ESP.getFreeHeap());
    Serial.println("╚══════════════════════════════════════════════════════════════╝\n");
}

void processSerialCommands() {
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
        else if (command.length() > 0) {
            Serial.printf("❌ Unknown command: '%s'\n", command.c_str());
            Serial.println("\n📋 Available commands:");
            Serial.println("  • ssid\"nama wifi\", pw\"password wifi\" - Configure WiFi");
            Serial.println("  • status - Show device status");
            Serial.println("  • reset - Reset all data");
            Serial.println("  • clear - Clear preferences");
            Serial.println("  • wifi_clear - Clear WiFi config");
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
        else if (command.length() > 0) {
            Serial.printf("❌ Unknown command: '%s'\n", command.c_str());
            SerialBT.println("UNKNOWN_COMMAND");
        }
    }
}

// ==================== MAIN LOOP ====================

void loop() {
    unsigned long now = millis();

    processSerialCommands();
    processBluetoothCommands(); // <-- Pemanggilan fungsi bluetooth ditambahkan disini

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
