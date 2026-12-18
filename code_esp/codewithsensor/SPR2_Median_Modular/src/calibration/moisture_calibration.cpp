#include "moisture_calibration.h"
#include <ArduinoJson.h>
#include <WiFi.h>
#include <math.h>

#include "../../config.h"
#include "../system/state.h"
#include "../system/cli_bluetooth.h"
#include "../network/wifi_manager.h"
#include "../network/mqtt_manager.h"

// ==================== CALIBRATION STATE ====================
float  moistureCalibrationOffset = (float)DEFAULT_OFFSET_HIGH;
double calHeightLowCm            = DEFAULT_HEIGHT_LOW_CM;
double calHeightHighCm           = DEFAULT_HEIGHT_HIGH_CM;
double calALow                   = DEFAULT_A_LOW;
double calBLow                   = DEFAULT_B_LOW;
double calOffsetLow              = DEFAULT_OFFSET_LOW;
double calAHigh                  = DEFAULT_A_HIGH;
double calBHigh                  = DEFAULT_B_HIGH;
double calOffsetHigh             = DEFAULT_OFFSET_HIGH;
float  currentGrainHeightCm      = DEFAULT_GRAIN_HEIGHT_CM;
String lastReceivedCalibrationRequestId = "";

// ==================== MODEL EKSPONENSIAL & INTERPOLASI ====================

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

// ==================== KALIBRASI MANUAL SOIL MOISTURE (SPR2) ====================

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

// ==================== PREFERENCES STORAGE ====================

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

// ==================== MQTT CALIBRATION HANDLER ====================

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
