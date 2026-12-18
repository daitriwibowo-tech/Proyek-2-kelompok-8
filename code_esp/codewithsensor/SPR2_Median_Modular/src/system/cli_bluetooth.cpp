#include "cli_bluetooth.h"
#include <WiFi.h>

#include "../../config.h"
#include "state.h"
#include "../network/wifi_manager.h"
#include "../network/mqtt_manager.h"
#include "../sensors/sensors.h"
#include "../calibration/moisture_calibration.h"

#if !defined(CONFIG_BT_ENABLED) || !defined(CONFIG_BLUEDROID_ENABLED)
#error Bluetooth is not enabled! Please run `make menuconfig` to and enable it
#endif

BluetoothSerial SerialBT;

void initBluetooth() {
  String btName = String(device_name);
  SerialBT.begin(btName);
}

void printAvailableCommands() {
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
