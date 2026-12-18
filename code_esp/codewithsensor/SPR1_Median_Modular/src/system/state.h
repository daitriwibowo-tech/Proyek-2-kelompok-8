#pragma once

#include <Arduino.h>
#include <Preferences.h>
#include <ArduinoJson.h>

// ==================== PREFERENCES ====================
extern Preferences preferences;

// ==================== WIFI CONFIGURATION STATE ====================
extern String wifi_ssid;
extern String wifi_password;
extern bool wifi_configured;
extern bool wifi_connecting;
extern unsigned long lastWifiAttempt;

// ==================== DEVICE CLAIM & PAIRING STATE ====================
extern String partner_id;
extern String client_id;
extern String rmu_name;
extern bool isClaimed;
extern bool isPaired;
extern String pairedBedDryerId;
extern String pairedWarehouseId;
extern String pairedPairingId;

// ==================== TARGET MOISTURE STATE ====================
extern float targetMoisture;
extern String currentDryerId;
extern bool hasReceivedTarget;
extern String lastReceivedTargetRequestId;

// ==================== REQUEST TRACKING & VERIFICATION ====================
extern String lastReceivedClaimRequestId;
extern String lastReceivedPairRequestId;
extern int verificationFailCount;

// ==================== TIMING TRACKERS ====================
extern unsigned long lastHardwareSampleTime;
extern unsigned long lastAction;
extern unsigned long lastDebugPrint;
extern unsigned long lastReconnectAttempt;
extern unsigned long messageCount;

// ==================== STORAGE & HELPER FUNCTIONS ====================
void initStorage();
void saveWifiConfig();
void loadWifiConfig();
void saveClaimState();
void loadClaimState();
void savePairingState();
void loadPairingState();
void saveTargetState();
void loadTargetState();
void resetTargetState();
void resetDevice();
void clearPreferencesOnly();
void printCurrentMode();
String getValueAsString(JsonVariant value);
