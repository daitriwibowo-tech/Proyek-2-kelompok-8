#pragma once

#include <Arduino.h>

// ==================== KONFIGURASI DEVICE (SPR2) ====================
static const char* const mqtt_broker = "broker.hivemq.com";
constexpr int mqtt_port = 1883;
static const char* const iot_type = "spr";
static const char* const device_id = "6";
static const char* const device_name = "test_spr_15_12_2026_02";

// ==================== KONFIGURASI DHT22 (SENSOR UDARA RUANG) ====================
#define DHTPIN1 4    // Pin Data Sensor DHT22 Pertama
#define DHTPIN2 5    // Pin Data Sensor DHT22 Kedua
#define DHTTYPE DHT22

// ==================== KONFIGURASI NTC (PIN 36) ====================
constexpr int ANALOG_PIN_NTC = 36;
constexpr float R1 = 10000.0f;
constexpr float Vs = 3.3f;
constexpr float ADC_MAX = 4095.0f;
constexpr float Ro = 10000.0f;
constexpr float To = 298.15f;
constexpr float Beta = 3950.0f;
constexpr float OFFSET_SUHU_NTC = 0.0f;

// ==================== KONFIGURASI SOIL MOISTURE (PIN 39) ====================
constexpr int ANALOG_PIN_MOIS = 39;
// Baseline 5-Titik Model Eksponensial (PDF SPR2 — ukuran ketinggian bersifat dinamis via variabel)
#define DRY_VALUE 2953     // Nilai ADC udara bebas (zero check SPR2)
constexpr double DEFAULT_HEIGHT_LOW_CM  = 30.0;
constexpr double DEFAULT_HEIGHT_HIGH_CM = 47.0;
constexpr double DEFAULT_A_LOW          = 327.0;
constexpr double DEFAULT_B_LOW          = -0.001241;
constexpr double DEFAULT_OFFSET_LOW     = -0.55;
constexpr double DEFAULT_A_HIGH         = 311.4;
constexpr double DEFAULT_B_HIGH         = -0.001317;
constexpr double DEFAULT_OFFSET_HIGH    = -0.55;
constexpr float  DEFAULT_GRAIN_HEIGHT_CM = 47.0f;

// ==================== KONFIGURASI RELAY ====================
#define RELAY1 26   // KUNING
#define RELAY2 27   // HIJAU
#define RELAY3 14   // MERAH

// ==================== KONFIGURASI LED WIFI ====================
#define LED_WIFI 12   // LED indikator WiFi

// ==================== KONFIGURASI SEVEN SEGMENT ====================
#define SDI_PIN   33
#define SCLK_PIN  32
#define LOAD_PIN  25

#define NUM_MODULES    5
#define DIGITS_PER_MOD 3
#define TOTAL_DIGITS   (NUM_MODULES * DIGITS_PER_MOD)

// ==================== TIMING & SAMPLING ====================
constexpr unsigned long WIFI_RECONNECT_INTERVAL     = 10000;
constexpr int           MAX_VERIFICATION_FAIL       = 3;

constexpr unsigned long HARDWARE_SAMPLE_INTERVAL_MS = 100;
constexpr int           SAMPLES_PER_INTERVAL        = 50;
constexpr int           SAMPLES_PER_SECOND          = 10;   // 100 ms per sampel -> 10 sampel per 1 detik
constexpr int           SECONDS_PER_INTERVAL        = 5;    // Penumpukan selama 5 detik

constexpr unsigned long CLAIM_PING_INTERVAL_MS      = 1000;
constexpr unsigned long DEVICE_STATUS_INTERVAL_MS   = 1000;
constexpr unsigned long SENSOR_INTERVAL_MS          = 5000;
constexpr unsigned long DEBUG_INTERVAL_MS           = 60000;
constexpr unsigned long RECONNECT_INTERVAL_MS       = 5000;
