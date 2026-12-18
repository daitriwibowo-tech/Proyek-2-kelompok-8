#include <WiFi.h>
#include <Wire.h>
#include <time.h>

#include "config.h"
#include "src/system/state.h"
#include "src/system/cli_bluetooth.h"
#include "src/network/wifi_manager.h"
#include "src/network/mqtt_manager.h"
#include "src/sensors/sensors.h"
#include "src/calibration/moisture_calibration.h"
#include "src/output/display_actuator.h"

// ==================== SETUP ====================
void setup() {
  Serial.begin(115200);
  initBluetooth();

  delay(1000);

  Serial.println("\n==========================================");
  Serial.println("ESP32 SPR2 - DHT22 SENSOR + BLUETOOTH + MQTT");
  Serial.printf("📡 Bluetooth Name: %s\n", device_name);
  Serial.println("==========================================\n");

  Serial.printf("📱 Device Name: %s\n", device_name);
  Serial.printf("🔧 Device ID: %s\n", device_id);
  Serial.printf("🏷️  IoT Type: %s\n", iot_type);

  // Inisialisasi Output (LED WiFi, Relay, Seven Segment)
  initOutputs();

  // Inisialisasi Sensor (I2C, ADC, DHT22, NTC, Soil Moisture)
  initSensors();

  // Inisialisasi Preferences & Load State
  initStorage();
  loadClaimState();
  loadPairingState();
  loadCalibrationState();
  loadTargetState();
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
  printAvailableCommands();
}

// ==================== MAIN LOOP ====================
void loop() {
  unsigned long now = millis();

  updateLEDStatus();

  processSerialCommands();
  processBluetoothCommands();

  maintainWiFiConnection();

  if (now - lastHardwareSampleTime >= HARDWARE_SAMPLE_INTERVAL_MS) {
    lastHardwareSampleTime = now;
    sampleHardwareSensors100ms();
  }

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
