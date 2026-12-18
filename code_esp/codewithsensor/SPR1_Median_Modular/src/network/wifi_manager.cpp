#include "wifi_manager.h"
#include <WiFi.h>
#include <time.h>

#include "../../config.h"
#include "../system/state.h"
#include "mqtt_manager.h"

// ==================== WIFI CONFIGURATION ====================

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
    digitalWrite(LED_WIFI, HIGH);  // LED menyala saat WiFi terhubung
    wifi_connecting = false;
  } else {
    Serial.println("\n✗ WiFi connection failed!");
    digitalWrite(LED_WIFI, LOW);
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

// ==================== NTP TIME HELPERS ====================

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

// Helper untuk mengecek waktu pengiriman telemetry pas pada angka jam kelipatan 5 detik (00, 05, 10, 15, dst)
static int lastSentSecondSPR1New = -1;
static unsigned long lastFallbackSendMillisSPR1New = 0;

bool isTimeToSendSensorData() {
  struct tm timeinfo;
  if (getLocalTime(&timeinfo, 0)) {
    int currentSec = timeinfo.tm_sec;
    if (currentSec % 5 == 0 && currentSec != lastSentSecondSPR1New) {
      lastSentSecondSPR1New = currentSec;
      lastFallbackSendMillisSPR1New = millis();
      return true;
    }
    return false;
  } else {
    // Fallback jika NTP belum tersinkronisasi
    unsigned long now = millis();
    if (now - lastFallbackSendMillisSPR1New >= SENSOR_INTERVAL_MS) {
      lastFallbackSendMillisSPR1New = now;
      return true;
    }
    return false;
  }
}
