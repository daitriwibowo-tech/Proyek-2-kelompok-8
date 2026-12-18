#include "mqtt_manager.h"
#include <ArduinoJson.h>
#include <math.h>

#include "../../config.h"
#include "../system/state.h"
#include "wifi_manager.h"
#include "mqtt_handlers.h"
#include "../sensors/sensors.h"
#include "../calibration/moisture_calibration.h"

// ==================== MQTT CLIENT ====================
WiFiClient espClient;
PubSubClient mqttClient(espClient);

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

// ==================== TOPIC SETUP ====================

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
