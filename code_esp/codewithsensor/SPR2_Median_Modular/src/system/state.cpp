#include "state.h"
#include "../../config.h"
#include "../calibration/moisture_calibration.h"

// ==================== PREFERENCES ====================
Preferences preferences;

// ==================== WIFI CONFIGURATION STATE ====================
String wifi_ssid = "";
String wifi_password = "";
bool wifi_configured = false;
bool wifi_connecting = false;
unsigned long lastWifiAttempt = 0;

// ==================== DEVICE CLAIM & PAIRING STATE ====================
String partner_id = "";
String client_id = "";
String rmu_name = "";
bool isClaimed = false;
bool isPaired = false;
String pairedBedDryerId = "";
String pairedWarehouseId = "";
String pairedPairingId = "";

// ==================== TARGET MOISTURE STATE ====================
float targetMoisture = 12.0;  // DEFAULT TARGET 12%
String currentDryerId = "";
bool hasReceivedTarget = false;
String lastReceivedTargetRequestId = "";

// ==================== REQUEST TRACKING & VERIFICATION ====================
String lastReceivedClaimRequestId = "";
String lastReceivedPairRequestId = "";
int verificationFailCount = 0;

// ==================== TIMING TRACKERS ====================
unsigned long lastHardwareSampleTime = 0;
unsigned long lastAction = 0;
unsigned long lastDebugPrint = 0;
unsigned long lastReconnectAttempt = 0;
unsigned long messageCount = 0;

// ==================== STORAGE FUNCTIONS ====================

void initStorage() {
  preferences.begin("iot_device", false);
}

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

String getValueAsString(JsonVariant value) {
  if (value.isNull()) return "";
  if (value.is<String>()) return value.as<String>();
  if (value.is<int>()) return String(value.as<int>());
  if (value.is<float>()) return String(value.as<float>());
  return "";
}
