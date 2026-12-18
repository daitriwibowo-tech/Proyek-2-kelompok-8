#include "mqtt_handlers.h"

#include "../../config.h"
#include "../system/state.h"
#include "mqtt_manager.h"
#include "../calibration/moisture_calibration.h"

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
