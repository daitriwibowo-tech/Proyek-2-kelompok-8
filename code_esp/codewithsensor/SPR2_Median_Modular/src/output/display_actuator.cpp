#include "display_actuator.h"
#include <WiFi.h>

#include "../../config.h"
#include "../network/mqtt_manager.h"

static const byte digitPatterns[11] = {
  B1000000,  // 0
  B1111001,  // 1
  B0100100,  // 2
  B0110000,  // 3
  B0011001,  // 4
  B0010010,  // 5
  B0000010,  // 6
  B1111000,  // 7
  B0000000,  // 8
  B0010000,  // 9
  B1111111   // 10 = semua mati
};

void initOutputs() {
  // Konfigurasi LED WiFi
  pinMode(LED_WIFI, OUTPUT);
  digitalWrite(LED_WIFI, LOW);

  // Inisialisasi Relay
  pinMode(RELAY1, OUTPUT);  // KUNING
  pinMode(RELAY2, OUTPUT);  // HIJAU
  pinMode(RELAY3, OUTPUT);  // MERAH
  digitalWrite(RELAY1, LOW);
  digitalWrite(RELAY2, LOW);
  digitalWrite(RELAY3, LOW);

  // Inisialisasi Seven Segment
  pinMode(SDI_PIN, OUTPUT);
  pinMode(SCLK_PIN, OUTPUT);
  pinMode(LOAD_PIN, OUTPUT);
  digitalWrite(LOAD_PIN, LOW);
}

void updateLEDStatus() {
  static unsigned long lastBlinkTime = 0;
  static bool ledState = LOW;

  if (WiFi.status() != WL_CONNECTED) {
    // 1. Tidak terkoneksi WiFi: LED MATI
    digitalWrite(LED_WIFI, LOW);
  } else if (mqttClient.connected()) {
    // 2. Terkoneksi WiFi DAN MQTT Broker: LED NYALA TERUS
    digitalWrite(LED_WIFI, HIGH);
  } else {
    // 3. Terkoneksi WiFi TAPI TIDAK terhubung ke MQTT Broker: KEDAP-KEDIP (500ms)
    if (millis() - lastBlinkTime >= 500) {
      lastBlinkTime = millis();
      ledState = !ledState;
      digitalWrite(LED_WIFI, ledState);
    }
  }
}

void setRelayIndicator(float moisture, float target) {
  float lower = target - 0.5;
  float upper = target + 0.5;

  // Matikan semua relay (LOW = OFF untuk aktif HIGH)
  digitalWrite(RELAY1, LOW);  // KUNING
  digitalWrite(RELAY2, LOW);  // HIJAU
  digitalWrite(RELAY3, LOW);  // MERAH

  if (moisture < lower) {
    digitalWrite(RELAY3, HIGH);  // MERAH NYALA
  } else if (moisture >= lower && moisture <= upper) {
    digitalWrite(RELAY2, HIGH);  // HIJAU NYALA
  } else {
    digitalWrite(RELAY1, HIGH);  // KUNING NYALA
  }
}

void ekstrakDigit(float nilai, byte *digits) {
  if (nilai < 0) nilai = 0;
  if (nilai > 99.9) nilai = 99.9;
  int intPart = (int)nilai;
  int decPart = (int)((nilai - intPart) * 10 + 0.5);
  if (decPart > 9) decPart = 9;
  digits[0] = (intPart / 10) % 10;
  digits[1] = intPart % 10;
  digits[2] = decPart;
}

void tampilkanSevenSegment(float soil, float suhuGabah, float suhuRuang, float humRuang, float target) {
  byte displayData[TOTAL_DIGITS];

  // Modul 1: Kelembaban Tanah
  byte digitsSoil[3];
  ekstrakDigit(soil, digitsSoil);
  displayData[0] = digitPatterns[digitsSoil[0]];
  displayData[1] = digitPatterns[digitsSoil[1]];
  displayData[2] = digitPatterns[digitsSoil[2]];

  // Modul 2: Suhu Gabah (NTC)
  byte digitsNTC[3];
  ekstrakDigit(suhuGabah, digitsNTC);
  displayData[3] = digitPatterns[digitsNTC[0]];
  displayData[4] = digitPatterns[digitsNTC[1]];
  displayData[5] = digitPatterns[digitsNTC[2]];

  // Modul 3: KELEMBABAN RUANGAN (DHT22) - DITUKAR
  byte digitsHumRuang[3];
  ekstrakDigit(humRuang, digitsHumRuang);
  displayData[6] = digitPatterns[digitsHumRuang[0]];
  displayData[7] = digitPatterns[digitsHumRuang[1]];
  displayData[8] = digitPatterns[digitsHumRuang[2]];

  // Modul 4: SUHU RUANGAN (DHT22) - DITUKAR
  byte digitsSuhuRuang[3];
  ekstrakDigit(suhuRuang, digitsSuhuRuang);
  displayData[9]  = digitPatterns[digitsSuhuRuang[0]];
  displayData[10] = digitPatterns[digitsSuhuRuang[1]];
  displayData[11] = digitPatterns[digitsSuhuRuang[2]];

  // Modul 5: Target Kelembaban
  byte digitsTarget[3];
  ekstrakDigit(target, digitsTarget);
  displayData[12] = digitPatterns[digitsTarget[0]];
  displayData[13] = digitPatterns[digitsTarget[1]];
  displayData[14] = digitPatterns[digitsTarget[2]];

  for (int i = 0; i < TOTAL_DIGITS; i++) {
    if (i % 3 == 1) {
      displayData[i] &= B01111111;
    } else {
      displayData[i] |= B10000000;
    }
  }

  digitalWrite(LOAD_PIN, LOW);
  for (int i = TOTAL_DIGITS - 1; i >= 0; i--) {
    shiftOut(SDI_PIN, SCLK_PIN, MSBFIRST, displayData[i]);
  }
  digitalWrite(LOAD_PIN, HIGH);
  delayMicroseconds(10);
  digitalWrite(LOAD_PIN, LOW);
}

String getMoistureStatus(float percentage) {
  if (percentage >= 70) return "SANGAT BASAH";
  else if (percentage >= 50) return "BASAH";
  else if (percentage >= 30) return "LEMBAB";
  else if (percentage >= 15) return "KERING";
  else return "SANGAT KERING";
}

void displayIndicator(float percentage) {
  Serial.print("  Indikator: [");
  int bars = map((int)percentage, 0, 100, 0, 20);
  for (int i = 0; i < 20; i++) {
    Serial.print(i < bars ? "=" : " ");
  }
  Serial.print("] ");
  if (percentage >= 70) Serial.println("💧💧💧");
  else if (percentage >= 50) Serial.println("💧💧");
  else if (percentage >= 30) Serial.println("💧");
  else if (percentage >= 15) Serial.println("⚠️");
  else Serial.println("❗❗❗");
}
