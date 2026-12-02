#define ANALOG_PIN_MOIS 39  // Pin ADC untuk sensor soil moisture

// Parameter kalibrasi berdasarkan log Serial Anda
#define DRY_VALUE 2860     // Nilai rata-rata ADC saat seharusnya 0%
#define WET_VALUE -900    // Nilai ekstrapolasi agar ADC 2350 bernilai 11.5%

// Interval sampling sensor (ms) dan total sampel per 5 detik
#define SAMPLE_INTERVAL 100
#define TOTAL_SAMPLES 50  // 100ms x 50 = 5000ms (5 detik)

unsigned long lastSampleTime = 0;
long rawSum = 0;
int sampleCount = 0;

void setup() {
  Serial.begin(115200);
  
  // Konfigurasi pin ADC
  analogReadResolution(12);        // ESP32 ADC 12-bit (0-4095)
  analogSetAttenuation(ADC_11db);  // Range 0-3.6V
  
  pinMode(ANALOG_PIN_MOIS, INPUT);
  
  Serial.println("Soil Moisture Sensor Monitor (Calibrated - 5s Average)");
  Serial.println("=====================================================");
  delay(1000);
}

void loop() {
  // Ambil sampel setiap 100ms
  if (millis() - lastSampleTime >= SAMPLE_INTERVAL) {
    lastSampleTime = millis();
    
    // Tambahkan nilai analog ke akumulator
    rawSum += analogRead(ANALOG_PIN_MOIS);
    sampleCount++;
    
    // Jika sudah terkumpul 50 sampel (5 detik), hitung rata-rata dan tampilkan
    if (sampleCount >= TOTAL_SAMPLES) {
      int avgRawValue = rawSum / sampleCount;
      
      // Hitung persentase kelembaban berdasarkan rata-rata rawValue
      float percentage = (float)(avgRawValue - DRY_VALUE) / (WET_VALUE - DRY_VALUE) * 100.0;
      
      // Batasi antara 0.0 - 100.0%
      if (percentage < 0.0) percentage = 0.0;
      if (percentage > 100.0) percentage = 100.0;
      
      // Tampilkan hasil di Serial Monitor
      displayResults(avgRawValue, percentage);
      
      // Tampilkan indikator visual
      displayIndicator(percentage);
      
      // Reset akumulator untuk siklus detik berikutnya
      rawSum = 0;
      sampleCount = 0;
    }
  }
}

void displayResults(int rawValue, float percentage) {
  Serial.println("------------------------");
  Serial.print("Raw Value: ");
  Serial.println(rawValue);
  Serial.print("Kelembaban: ");
  Serial.print(percentage, 1); // Menampilkan 1 angka di belakang koma (misal: 11.5)
  Serial.println("%");
  Serial.print("Status: ");
  Serial.println(getMoistureStatus(percentage));
}

String getMoistureStatus(float percentage) {
  if (percentage >= 70.0) return "SANGAT BASAH";
  else if (percentage >= 50.0) return "BASAH";
  else if (percentage >= 30.0) return "LEMBAB"; // Memperbaiki typo LUMBAB
  else if (percentage >= 15.0) return "KERING";
  else return "SANGAT KERING";
}

void displayIndicator(float percentage) {
  Serial.print("Indikator: [");
  
  // Hitung jumlah bar (20 bar = 100%)
  int bars = (int)(percentage / 5.0); 
  for (int i = 0; i < 20; i++) {
    if (i < bars) {
      Serial.print("=");
    } else {
      Serial.print(" ");
    }
  }
  
  Serial.print("] ");
  
  // Tambahkan emoji indikator
  if (percentage >= 70.0) Serial.println("💧💧💧");
  else if (percentage >= 50.0) Serial.println("💧💧");
  else if (percentage >= 30.0) Serial.println("💧");
  else if (percentage >= 15.0) Serial.println("⚠️");
  else Serial.println("❗❗❗");
}