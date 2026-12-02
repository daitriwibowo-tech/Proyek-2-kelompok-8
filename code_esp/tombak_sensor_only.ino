// Kode untuk 5 Sensor/Parameter dengan 5 Seven Segment (Cascading/Daisy Chain)
// 1. Kadar Air (Soil Moisture)
// 2. Suhu Gabah (Termistor/NTC)
// 3. Suhu Ruangan (DHT22)
// 4. Kelembapan Udara (Humidity DHT22)
// 5. Target Moisture (Variabel yang bisa diatur)

#include <DHT.h>

// ====== KONFIGURASI PIN SEVEN SEGMENT ======
#define SDI_PIN 13      // Data pin (MOSI) ke seven segment pertama
#define SCLK_PIN 14     // Clock pin (shared ke semua seven segment)
#define LOAD_PIN 25     // Load/CS pin (shared ke semua seven segment)

// ====== KONFIGURASI PIN SENSOR ======
#define ANALOG_PIN_MOIS 39          // Pin analog untuk sensor moisture
#define ANALOG_PIN_GRAIN_TEMP 36    // Pin analog untuk termistor (Suhu Gabah)
#define DHTPIN 2                    // GPIO untuk DHT22
#define DHTTYPE DHT22               // Tipe sensor DHT

// ====== KALIBRASI SOIL MOISTURE ======
const int dryValue = 2910;    // Nilai saat tanah kering
const int wetValue = 1465;    // Nilai saat tanah basah

// ====== KONSTANTA TERMISTOR (Suhu Gabah) ======
// Rangkaian: 3.3V -- R1 (10k) -- ADC -- Termistor -- GND
const float R1 = 10000.0;      // Resistor referensi (10k ohm)
const float Beta = 3950.0;     // Nilai Beta termistor
const float To = 298.15;       // Suhu referensi dalam Kelvin (25°C = 298.15K)
const float Ro = 10000.0;      // Resistansi termistor pada suhu 25°C (10k ohm)
const float Vs = 3.3;          // Tegangan referensi ESP32 (3.3V)
const float adcMax = 4095.0;   // Resolusi ADC ESP32 (12-bit)

// ====== TARGET MOISTURE (Variabel yang bisa diatur) ======
float targetMoisture = 14.0;    // Target kelembaban yang diinginkan (dalam %)
// Nilai default 14.0%, bisa diubah melalui Serial Monitor atau tombol

// ====== SEVEN SEGMENT PATTERNS (Common Anode) ======
const byte digitPatterns[11] = {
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
  B1111111   // 10 = all off
};

// ====== INISIALISASI ======
DHT dht(DHTPIN, DHTTYPE);

// Variabel untuk soil moisture (Kadar Air)
bool soilSensorTerbaca = false;
float soilKelembaban = 0;
float soilKelembabanDisplay = 0;
int soilAnalogValue = 0;

// Variabel untuk termistor (Suhu Gabah)
bool termistorTerbaca = false;
float suhuGabah = 0;
float suhuGabahDisplay = 0;
int termistorAnalogValue = 0;
float resistansiTermistor = 0;

// Variabel untuk DHT22 (Suhu Ruangan & Kelembapan)
bool dhtSensorTerbaca = false;
float suhuUdara = 0;
float suhuUdaraDisplay = 0;
float kelembapanUdara = 0;
float kelembapanUdaraDisplay = 0;

// Variabel untuk Target Moisture
float targetMoistureDisplay = 0;

void setup() {
  Serial.begin(115200);
  delay(1000);
  
  Serial.println("========================================");
  Serial.println("SISTEM MONITORING 5 PARAMETER");
  Serial.println("DENGAN 5 SEVEN SEGMENT CASCADE");
  Serial.println("========================================");
  Serial.println("Sensor: Soil Moisture + Termistor + DHT22");
  Serial.println("Parameter: Kadar Air | Suhu Gabah | Suhu Ruang | Humidity | Target");
  Serial.println("========================================");
  Serial.println();
  Serial.println("Cara mengubah Target Moisture:");
  Serial.println("  Ketik 'T=14.5' lalu ENTER untuk mengubah target menjadi 14.5%");
  Serial.println("  Contoh: T=13.0 , T=15.5 , T=12.0");
  Serial.println("========================================");
  Serial.println();
  
  // Inisialisasi pin analog
  pinMode(ANALOG_PIN_MOIS, INPUT);
  pinMode(ANALOG_PIN_GRAIN_TEMP, INPUT);
  
  // Inisialisasi pin seven segment
  pinMode(SDI_PIN, OUTPUT);
  pinMode(SCLK_PIN, OUTPUT);
  pinMode(LOAD_PIN, OUTPUT);
  digitalWrite(LOAD_PIN, LOW);
  
  // Inisialisasi DHT22
  dht.begin();
  
  delay(500);
  Serial.println("Sistem siap membaca semua sensor...");
  Serial.println();
  
  // Test seven segment
  testSevenSegment();
}

void loop() {
  // Baca semua sensor
  bacaSoilMoisture();
  bacaTermistor();
  bacaDHT22();
  
  // Baca input dari Serial Monitor untuk mengubah target moisture
  bacaSerialCommand();
  
  // Siapkan nilai untuk ditampilkan
  soilKelembabanDisplay = soilKelembaban;
  suhuGabahDisplay = suhuGabah;
  suhuUdaraDisplay = suhuUdara;
  kelembapanUdaraDisplay = kelembapanUdara;
  targetMoistureDisplay = targetMoisture;
  
  // Tampilkan hasil di Serial Monitor
  tampilkanSemuaHasil();
  
  // Tampilkan kelima parameter ke seven segment (cascade)
  tampilkanKeSevenSegmentCascade();
  
  delay(2000); // Update setiap 2 detik
}

void bacaSoilMoisture() {
  soilAnalogValue = analogRead(ANALOG_PIN_MOIS);
  
  if (soilAnalogValue > 0 && soilAnalogValue <= 4095) {
    soilSensorTerbaca = true;
    soilKelembaban = (soilAnalogValue - dryValue) * 100.0 / (wetValue - dryValue);
    
    if (soilKelembaban < 0) soilKelembaban = 0;
    if (soilKelembaban > 100) soilKelembaban = 100;
    
    // Bulatkan untuk tampilan
    soilKelembaban = round(soilKelembaban * 10) / 10.0;
    if (soilKelembaban > 99.9) soilKelembaban = 99.9;
  } else {
    soilSensorTerbaca = false;
    soilKelembaban = 0;
  }
}

void bacaTermistor() {
  termistorAnalogValue = analogRead(ANALOG_PIN_GRAIN_TEMP);
  
  if (termistorAnalogValue > 0 && termistorAnalogValue <= adcMax) {
    termistorTerbaca = true;
    
    float Vout = termistorAnalogValue * Vs / adcMax;
    // Rumus BENAR: Rt = R1 * (Vs - Vout) / Vout
    resistansiTermistor = R1 * (Vs - Vout) / Vout;
    
    float T_kelvin = 1.0 / (1.0/To + log(resistansiTermistor/Ro) / Beta);
    suhuGabah = T_kelvin - 273.15;
    
    if (suhuGabah < -20 || suhuGabah > 100 || isnan(suhuGabah)) {
      termistorTerbaca = false;
      suhuGabah = 0;
    }
    
    // Bulatkan untuk tampilan
    suhuGabah = round(suhuGabah * 10) / 10.0;
    if (suhuGabah > 99.9) suhuGabah = 99.9;
    if (suhuGabah < 0) suhuGabah = 0;
    
  } else {
    termistorTerbaca = false;
    suhuGabah = 0;
    resistansiTermistor = 0;
  }
}

void bacaDHT22() {
  kelembapanUdara = dht.readHumidity();
  suhuUdara = dht.readTemperature();
  
  if (isnan(kelembapanUdara) || isnan(suhuUdara)) {
    dhtSensorTerbaca = false;
    suhuUdara = 0;
    kelembapanUdara = 0;
  } else {
    dhtSensorTerbaca = true;
  }
  
  // Bulatkan untuk tampilan
  suhuUdara = round(suhuUdara * 10) / 10.0;
  if (suhuUdara > 99.9) suhuUdara = 99.9;
  if (suhuUdara < 0) suhuUdara = 0;
  
  kelembapanUdara = round(kelembapanUdara * 10) / 10.0;
  if (kelembapanUdara > 99.9) kelembapanUdara = 99.9;
  if (kelembapanUdara < 0) kelembapanUdara = 0;
}

void bacaSerialCommand() {
  if (Serial.available()) {
    String input = Serial.readStringUntil('\n');
    input.trim();
    
    // Format: T=14.5
    if (input.startsWith("T=") || input.startsWith("t=")) {
      String valueStr = input.substring(2);
      float newTarget = valueStr.toFloat();
      
      if (newTarget >= 0 && newTarget <= 100) {
        targetMoisture = newTarget;
        // Bulatkan ke 1 desimal
        targetMoisture = round(targetMoisture * 10) / 10.0;
        if (targetMoisture > 99.9) targetMoisture = 99.9;
        
        Serial.print("✓ Target Moisture berhasil diubah menjadi: ");
        Serial.print(targetMoisture, 1);
        Serial.println(" %");
      } else {
        Serial.println("✗ Nilai target harus antara 0 - 100");
      }
    } else {
      Serial.println("Format salah! Gunakan: T=nilai");
      Serial.println("Contoh: T=14.5");
    }
  }
}

void tampilkanKeSevenSegmentCascade() {
  // Total 5 seven segment x 3 digit = 15 digit
  byte displayData[15];
  
  // Segment 1 (Paling Kiri) - Kadar Air
  byte digitsAir[3];
  ekstrakDigit(soilKelembaban, digitsAir);
  displayData[0] = digitPatterns[digitsAir[0]];
  displayData[1] = digitPatterns[digitsAir[1]];
  displayData[2] = digitPatterns[digitsAir[2]];
  
  // Segment 2 - Suhu Gabah
  byte digitsGabah[3];
  ekstrakDigit(suhuGabah, digitsGabah);
  displayData[3] = digitPatterns[digitsGabah[0]];
  displayData[4] = digitPatterns[digitsGabah[1]];
  displayData[5] = digitPatterns[digitsGabah[2]];
  
  // Segment 3 - Suhu Ruangan
  byte digitsRuangan[3];
  ekstrakDigit(suhuUdara, digitsRuangan);
  displayData[6] = digitPatterns[digitsRuangan[0]];
  displayData[7] = digitPatterns[digitsRuangan[1]];
  displayData[8] = digitPatterns[digitsRuangan[2]];
  
  // Segment 4 - Kelembapan Udara (Humidity)
  byte digitsHumidity[3];
  ekstrakDigit(kelembapanUdara, digitsHumidity);
  displayData[9] = digitPatterns[digitsHumidity[0]];
  displayData[10] = digitPatterns[digitsHumidity[1]];
  displayData[11] = digitPatterns[digitsHumidity[2]];
  
  // Segment 5 (Paling Kanan) - Target Moisture
  byte digitsTarget[3];
  ekstrakDigit(targetMoisture, digitsTarget);
  displayData[12] = digitPatterns[digitsTarget[0]];
  displayData[13] = digitPatterns[digitsTarget[1]];
  displayData[14] = digitPatterns[digitsTarget[2]];
  
  // Kirim semua data secara cascade (dari digit terakhir ke pertama)
  digitalWrite(LOAD_PIN, LOW);
  
  for (int i = 14; i >= 0; i--) {
    byte dataToSend = displayData[i];
    
    // Atur titik desimal: nyalakan di digit tengah setiap segment
    // Posisi digit tengah: 1,4,7,10,13
    if (i == 1 || i == 4 || i == 7 || i == 10 || i == 13) {
      dataToSend &= B01111111;  // Nyalakan DP (0 = ON untuk common anode)
    } else {
      dataToSend |= B10000000;  // Matikan DP (1 = OFF untuk common anode)
    }
    
    shiftOut(SDI_PIN, SCLK_PIN, MSBFIRST, dataToSend);
  }
  
  digitalWrite(LOAD_PIN, HIGH);
  delayMicroseconds(10);
  digitalWrite(LOAD_PIN, LOW);
}

void ekstrakDigit(float nilai, byte* digits) {
  // Batasi nilai antara 0-99.9
  if (nilai < 0) nilai = 0;
  if (nilai > 99.9) nilai = 99.9;
  
  int intPart = (int)nilai;
  int decPart = (int)((nilai - intPart) * 10 + 0.5);
  if (decPart > 9) decPart = 9;
  
  digits[0] = (intPart / 10) % 10;  // Puluhan
  digits[1] = intPart % 10;          // Satuan
  digits[2] = decPart;               // Desimal
}

void tampilkanSemuaHasil() {
  Serial.println("========================================");
  Serial.println("HASIL PEMBACAAN SENSOR");
  Serial.println("========================================");
  
  // 1. Kadar Air
  Serial.println("\n[1. KADAR AIR - Soil Moisture]");
  Serial.print("  Status      : ");
  Serial.println(soilSensorTerbaca ? "✓ TERBACA" : "✗ TIDAK TERBACA");
  Serial.print("  Kadar Air   : ");
  Serial.print(soilKelembaban, 1);
  Serial.println(" %");
  
  // 2. Suhu Gabah
  Serial.println("\n[2. SUHU GABAH - Termistor]");
  Serial.print("  Status      : ");
  Serial.println(termistorTerbaca ? "✓ TERBACA" : "✗ TIDAK TERBACA");
  Serial.print("  Suhu Gabah  : ");
  Serial.print(suhuGabah, 1);
  Serial.println(" °C");
  
  // 3. Suhu Ruangan
  Serial.println("\n[3. SUHU RUANGAN - DHT22]");
  Serial.print("  Status      : ");
  Serial.println(dhtSensorTerbaca ? "✓ TERBACA" : "✗ TIDAK TERBACA");
  Serial.print("  Suhu Ruangan: ");
  Serial.print(suhuUdara, 1);
  Serial.println(" °C");
  
  // 4. Kelembapan Udara
  Serial.println("\n[4. KELEMBAPAN UDARA - DHT22]");
  Serial.print("  Status      : ");
  Serial.println(dhtSensorTerbaca ? "✓ TERBACA" : "✗ TIDAK TERBACA");
  Serial.print("  Kelembapan  : ");
  Serial.print(kelembapanUdara, 1);
  Serial.println(" %");
  
  // 5. Target Moisture
  Serial.println("\n[5. TARGET MOISTURE]");
  Serial.print("  Target      : ");
  Serial.print(targetMoisture, 1);
  Serial.println(" %");
  
  // Status perbandingan Kadar Air vs Target
  Serial.println("\n[STATUS KADAR AIR vs TARGET]");
  if (soilSensorTerbaca) {
    if (soilKelembaban < targetMoisture) {
      Serial.print("  ⚠️ Kadar Air (");
      Serial.print(soilKelembaban, 1);
      Serial.print("%) < Target (");
      Serial.print(targetMoisture, 1);
      Serial.println("%) → MASIH KERING");
    } else if (soilKelembaban > targetMoisture) {
      Serial.print("  ✓ Kadar Air (");
      Serial.print(soilKelembaban, 1);
      Serial.print("%) > Target (");
      Serial.print(targetMoisture, 1);
      Serial.println("%) → SUDAH BASAH");
    } else {
      Serial.print("  ✓ Kadar Air (");
      Serial.print(soilKelembaban, 1);
      Serial.print("%) = Target (");
      Serial.print(targetMoisture, 1);
      Serial.println("%) → TERCAPAI!");
    }
  } else {
    Serial.println("  ? Sensor kadar air tidak terbaca");
  }
  
  Serial.println("\n========================================");
  Serial.println("TAMPILAN SEVEN SEGMENT CASCADE (5 segment):");
  Serial.println("  [SEG-1] Kadar Air       : XX.X%");
  Serial.println("  [SEG-2] Suhu Gabah      : XX.X°C");
  Serial.println("  [SEG-3] Suhu Ruangan    : XX.X°C");
  Serial.println("  [SEG-4] Kelembapan Udara: XX.X%");
  Serial.println("  [SEG-5] Target Moisture : XX.X%");
  Serial.println("========================================\n");
}

void testSevenSegment() {
  Serial.println("\n=== TEST SEVEN SEGMENT CASCADE (5 Segment) ===");
  
  // Test semua angka 0-9 di semua segment
  for (int angka = 0; angka <= 9; angka++) {
    digitalWrite(LOAD_PIN, LOW);
    for (int seg = 0; seg < 15; seg++) {
      shiftOut(SDI_PIN, SCLK_PIN, MSBFIRST, digitPatterns[angka]);
    }
    digitalWrite(LOAD_PIN, HIGH);
    delay(200);
  }
  
  // Matikan semua segment
  digitalWrite(LOAD_PIN, LOW);
  for (int seg = 0; seg < 15; seg++) {
    shiftOut(SDI_PIN, SCLK_PIN, MSBFIRST, digitPatterns[10]);
  }
  digitalWrite(LOAD_PIN, HIGH);
  
  Serial.println("Test selesai!");
  Serial.println("========================\n");
}

// ====== FUNGSI KALIBRASI ======

void kalibrasiSoilMoisture() {
  Serial.println("\n=== KALIBRASI SOIL MOISTURE ===");
  Serial.println("Masukkan sensor ke AIR BERSIH, tunggu 3 detik...");
  delay(3000);
  
  int bacaBasah = 0;
  for(int i = 0; i < 10; i++) {
    bacaBasah += analogRead(ANALOG_PIN_MOIS);
    delay(100);
  }
  bacaBasah = bacaBasah / 10;
  Serial.print("wetValue = ");
  Serial.println(bacaBasah);
  
  Serial.println("\nKeringkan sensor, tunggu 3 detik...");
  delay(3000);
  
  int bacaKering = 0;
  for(int i = 0; i < 10; i++) {
    bacaKering += analogRead(ANALOG_PIN_MOIS);
    delay(100);
  }
  bacaKering = bacaKering / 10;
  Serial.print("dryValue = ");
  Serial.println(bacaKering);
  
  Serial.println("\n=== UPDATE NILAI ===");
  Serial.print("const int dryValue = ");
  Serial.println(bacaKering);
  Serial.print("const int wetValue = ");
  Serial.println(bacaBasah);
}

void kalibrasiTermistor() {
  Serial.println("\n=== KALIBRASI TERMISTOR ===");
  Serial.println("Masukkan termistor ke AIR ES (0°C), tunggu 10 detik...");
  delay(10000);
  
  int analog0C = 0;
  for(int i = 0; i < 10; i++) {
    analog0C += analogRead(ANALOG_PIN_GRAIN_TEMP);
    delay(100);
  }
  analog0C = analog0C / 10;
  float Vout0C = analog0C * Vs / adcMax;
  float R0C = R1 * (Vs - Vout0C) / Vout0C;
  
  Serial.print("Resistansi 0°C: ");
  Serial.print(R0C);
  Serial.println(" ohm");
  
  Serial.println("\nMasukkan termistor ke AIR MENDIDIH (100°C), tunggu 10 detik...");
  delay(10000);
  
  int analog100C = 0;
  for(int i = 0; i < 10; i++) {
    analog100C += analogRead(ANALOG_PIN_GRAIN_TEMP);
    delay(100);
  }
  analog100C = analog100C / 10;
  float Vout100C = analog100C * Vs / adcMax;
  float R100C = R1 * (Vs - Vout100C) / Vout100C;
  
  Serial.print("Resistansi 100°C: ");
  Serial.print(R100C);
  Serial.println(" ohm");
  
  float T0_kelvin = 273.15;
  float T100_kelvin = 373.15;
  float betaTerhitung = log(R0C/R100C) / ((1.0/T0_kelvin) - (1.0/T100_kelvin));
  
  Serial.println("\n=== NILAI KALIBRASI ===");
  Serial.print("const float Beta = ");
  Serial.print(betaTerhitung, 1);
  Serial.println(";");
  Serial.print("const float Ro = ");
  Serial.print(R0C, 1);
  Serial.println(";");
}