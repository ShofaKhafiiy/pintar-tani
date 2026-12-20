#include <Arduino.h>
#include <WiFi.h>
#include <HTTPClient.h>
#include "secrets.h"

// ============================================================================
// 0. MODE DEMO (PILIH SATU) + KONFIGURASI JARINGAN
//    Ganti mode = ubah #define di bawah, lalu compile + upload ulang.
//    Mode A (SEKARANG): USB kabel data ke laptop -> bridge --mode serial
//    Mode B (NIRKABEL): WiFi+MQTT (butuh antena/board WiFi normal) -> bridge --mode mqtt
// ============================================================================
#define DEMO_MODE_SERIAL 1  // <-- AKTIF: Mode A (USB Serial)
// #define DEMO_MODE_MQTT 1 // <-- aktifkan ini (dan komentar SERIAL) untuk Mode B

#if defined(DEMO_MODE_MQTT)
#define ENABLE_WIFI true
#define ENABLE_MQTT true
#else
#define ENABLE_WIFI false
#define ENABLE_MQTT false
#endif

const int MQTT_PORT = 1883;
const char *TOPIK_SENSOR = "pintartani/shofa/sensor";
const char *TOPIK_AKTUATOR = "pintartani/shofa/aktuator";

// ============================================================================
// 1. SAKELAR MODULAR (Semua aktif)
// ============================================================================
#define ENABLE_LDR true      // Sensor Cahaya LDR (GPIO 34) & LED (GPIO 26)
#define ENABLE_DHT true      // Sensor DHT22 Dalam (GPIO 4) & Luar (GPIO 16)
#define ENABLE_SERVO true    // Micro Servo SG90 Katup Ventilasi (GPIO 13)
#define ENABLE_FAN true      // Kipas DC + MOSFET IRF520 (GPIO 25)
#define ENABLE_LOADCELL true // Load Cell 1kg + HX711 (GPIO 32 & 33)

// ============================================================================
// 2. PEMETAAN PIN GPIO ESP32 DEVKIT V1
// ============================================================================
#define PIN_DHT_IN 4
#define PIN_DHT_OUT 16
#define PIN_LDR 34
#define PIN_LED_GELAP 26
#define PIN_SERVO 13
#define PIN_FAN_MOSFET 25
#define PIN_HX711_DOUT 32
#define PIN_HX711_SCK 33

#define AMBANG_CAHAYA 1200  // < 1200 = GELAP/Malam, >= 1200 = TERANG/Siang
#define INTERVAL_KIRIM 5000 // Kirim data setiap 5 detik (5000 ms)

// Sudut Servo SG90 (Invert: 90° menutup rapat, 0° membuka penuh)
const int SERVO_TERTUTUP = 90;
const int SERVO_TERBUKA = 0;

// Logika MOSFET/relay kipas. Modul IRF520 aktif-high (default).
// Bila memakai relay modul aktif-low, ganti FAN_ON_LEVEL menjadi LOW.
const int FAN_ON_LEVEL = HIGH;
const int FAN_OFF_LEVEL = LOW;

// ============================================================================
// 3. INKLUSI LIBRARY SESUAI SAKELAR AKTIF
// ============================================================================
#if ENABLE_DHT
#include <DHT.h>
#define DHTTYPE DHT22
DHT dhtIn(PIN_DHT_IN, DHTTYPE);
DHT dhtOut(PIN_DHT_OUT, DHTTYPE);
#endif

#if ENABLE_SERVO
#include <ESP32Servo.h>
Servo katupVentilasi;
#endif

#if ENABLE_LOADCELL
#include "HX711.h"
HX711 scale;
float CALIBRATION_FACTOR = -420.0; // Polaritas negatif sesuai hasil kalibrasi
#endif

#if ENABLE_MQTT
#include <PubSubClient.h>
#include <ArduinoJson.h>
WiFiClient klienWifi;
PubSubClient mqttKlien(klienWifi);
#endif

// ============================================================================
// 4. VARIABEL GLOBAL & FUNGSI BANTU
// ============================================================================
unsigned long lastSendTime = 0;
unsigned long lastMqttReconnectAttempt = 0;
String activeMode = "HOLD"; // Mode default aman saat booting

// Terima hanya token eksplisit: "EXHAUST", "RECIRCULATE", "HOLD".
// Bisa juga berupa JSON {"active_mode":"EXHAUST", ...} dari HTTP/MQTT.
// Tidak mencocokkan substring bebas di seluruh payload.
String parseMode(String payload)
{
    payload.trim();
    payload.toUpperCase();

    if (!payload.startsWith("{"))
    {
        if (payload == "EXHAUST" || payload == "RECIRCULATE" || payload == "HOLD")
            return payload;
        return "";
    }

    String kunci = "\"ACTIVE_MODE\"";
    int posisiKunci = payload.indexOf(kunci);
    if (posisiKunci < 0)
        return "";

    int posisiTitik = payload.indexOf(':', posisiKunci + kunci.length());
    if (posisiTitik < 0)
        return "";

    String nilai = payload.substring(posisiTitik + 1);
    nilai.trim();

    if (nilai.startsWith("\""))
    {
        int akhir = nilai.indexOf('"', 1);
        if (akhir < 0)
            return "";
        nilai = nilai.substring(1, akhir);
    }
    else
    {
        int akhir = nilai.indexOf(',');
        if (akhir >= 0)
            nilai = nilai.substring(0, akhir);
        nilai.trim();
    }

    nilai.toUpperCase();
    if (nilai == "EXHAUST" || nilai == "RECIRCULATE" || nilai == "HOLD")
        return nilai;

    return "";
}

void terapkanAktuator(String mode)
{
    String aksi = parseMode(mode);
    if (aksi.length() == 0)
    {
        Serial.println("[Perintah] Mode tidak dikenal, diabaikan: " + mode);
        return;
    }

    if (aksi == "EXHAUST")
    {
// Siang terang & luar kering: Buka katup penuh (0°), nyalakan kipas
#if ENABLE_SERVO
        katupVentilasi.write(SERVO_TERBUKA);
#endif
#if ENABLE_FAN
        digitalWrite(PIN_FAN_MOSFET, FAN_ON_LEVEL);
#endif
        activeMode = "EXHAUST";
    }
    else if (aksi == "RECIRCULATE")
    {
// Siang/sore tapi luar mulai lembap: Tutup katup (90°), kipas tetap aduk panas
#if ENABLE_SERVO
        katupVentilasi.write(SERVO_TERTUTUP);
#endif
#if ENABLE_FAN
        digitalWrite(PIN_FAN_MOSFET, FAN_ON_LEVEL);
#endif
        activeMode = "RECIRCULATE";
    }
    else if (aksi == "HOLD")
    {
// Malam/gelap/hujan: Tutup katup (90°), matikan kipas
#if ENABLE_SERVO
        katupVentilasi.write(SERVO_TERTUTUP);
#endif
#if ENABLE_FAN
        digitalWrite(PIN_FAN_MOSFET, FAN_OFF_LEVEL);
#endif
        activeMode = "HOLD";
    }
    Serial.println("[Aktuator] " + activeMode + " | Servo " + String(activeMode == "EXHAUST" ? SERVO_TERBUKA : SERVO_TERTUTUP) + "°");
}

void konekWiFi(bool tunggu = true)
{
#if ENABLE_WIFI
    if (WiFi.status() == WL_CONNECTED)
        return;

    Serial.print("[WiFi] Menyambung ke ");
    Serial.println(WIFI_SSID);
    WiFi.mode(WIFI_STA);
    WiFi.disconnect(true);
    delay(1000);

#if defined(WIFI_USE_BSSID) && WIFI_USE_BSSID
    // Terbukti berhasil pada modul ini (scan sering 0 AP, tapi connect BSSID+channel tembus).
    Serial.printf("[WiFi] Connect via BSSID %02X:%02X:%02X:%02X:%02X:%02X ch%d\n",
                  WIFI_BSSID[0], WIFI_BSSID[1], WIFI_BSSID[2],
                  WIFI_BSSID[3], WIFI_BSSID[4], WIFI_BSSID[5], WIFI_CHANNEL);
    WiFi.begin(WIFI_SSID, WIFI_PASSWORD, WIFI_CHANNEL, WIFI_BSSID);
#else
    WiFi.begin(WIFI_SSID, WIFI_PASSWORD);
#endif

    if (!tunggu)
        return;

    int percobaan = 0;
    while (WiFi.status() != WL_CONNECTED && percobaan < 30)
    {
        if (percobaan % 5 == 0)
            Serial.printf("  status=%d detik=%d\n", (int) WiFi.status(), percobaan);
        delay(1000);
        percobaan++;
    }

    if (WiFi.status() == WL_CONNECTED)
    {
        Serial.println("[WiFi] Terhubung! IP: " + WiFi.localIP().toString() +
                       " RSSI=" + String(WiFi.RSSI()) + " dBm");
        return;
    }

    // Fallback: SSID saja
    Serial.printf("[WiFi] Gagal BSSID, status=%d. Coba SSID saja...\n", (int) WiFi.status());
    WiFi.disconnect(true);
    delay(1000);
    WiFi.begin(WIFI_SSID, WIFI_PASSWORD);
    percobaan = 0;
    while (WiFi.status() != WL_CONNECTED && percobaan < 20)
    {
        delay(1000);
        Serial.print(".");
        percobaan++;
    }
    if (WiFi.status() == WL_CONNECTED)
        Serial.println("\n[WiFi] Terhubung (SSID saja)! IP: " + WiFi.localIP().toString());
    else
        Serial.printf("\n[WiFi] Belum terhubung, status=%d (retry otomatis di loop)\n", (int) WiFi.status());
#endif
}

void kirimKeServer(float suhuIn, float rhIn, float suhuOut, float rhOut, int ldrVal, float beratGr)
{
#if ENABLE_WIFI
    if (WiFi.status() != WL_CONNECTED)
    {
        konekWiFi();
        if (WiFi.status() != WL_CONNECTED)
            return;
    }

    HTTPClient http;
    http.begin(SERVER_URL);
    http.addHeader("Content-Type", "application/json");
    http.setTimeout(4000);

    // Format JSON sesuai field database Laravel
    String jsonPayload = "{";
    jsonPayload += "\"suhu_in\":" + String(suhuIn, 2) + ",";
    jsonPayload += "\"rh_in\":" + String(rhIn, 2) + ",";
    jsonPayload += "\"suhu_out\":" + String(suhuOut, 2) + ",";
    jsonPayload += "\"rh_out\":" + String(rhOut, 2) + ",";
    jsonPayload += "\"ldr_value\":" + String(ldrVal) + ",";
    jsonPayload += "\"berat_gram\":" + String(beratGr, 2);
    jsonPayload += "}";

    int httpCode = http.POST(jsonPayload);
    if (httpCode > 0)
    {
        String response = http.getString();
        // Jika server mengembalikan mode keputusan AI (EXHAUST / RECIRCULATE / HOLD)
        terapkanAktuator(response);
    }
    else
    {
        Serial.println("[HTTP] Gagal kirim: " + http.errorToString(httpCode));
    }
    http.end();
#endif
}

#if ENABLE_MQTT
void terimaPerintahMqtt(char *topik, byte *payload, unsigned int panjang)
{
    String perintah = "";
    for (unsigned int i = 0; i < panjang; i++)
    {
        perintah += (char) payload[i];
    }
    terapkanAktuator(perintah);
}

bool pastikanMqttTerhubung()
{
    if (mqttKlien.connected())
        return true;

    if (WiFi.status() != WL_CONNECTED)
        return false;

    unsigned long now = millis();
    if (now - lastMqttReconnectAttempt < 5000)
        return false;

    lastMqttReconnectAttempt = now;
    if (mqttKlien.connect("pintar-tani-shofa"))
    {
        mqttKlien.subscribe(TOPIK_AKTUATOR);
        Serial.println("[MQTT] Terhubung ke broker & subscribe: " + String(TOPIK_AKTUATOR));
        return true;
    }

    Serial.printf("[MQTT] Gagal connect, rc=%d\n", mqttKlien.state());
    return false;
}

void kirimKeMqtt(float suhuIn, float rhIn, float suhuOut, float rhOut, int ldrVal, float beratGr)
{
    if (!pastikanMqttTerhubung())
        return;

    DynamicJsonDocument doc(256);
    doc["suhu_in"] = suhuIn;
    doc["rh_in"] = rhIn;
    doc["suhu_out"] = suhuOut;
    doc["rh_out"] = rhOut;
    doc["ldr_value"] = ldrVal;
    doc["berat_gram"] = beratGr;

    char payload[256];
    serializeJson(doc, payload);
    mqttKlien.publish(TOPIK_SENSOR, payload);
}
#endif

void setup()
{
    Serial.begin(115200);
    delay(1000);

    // Hubungkan WiFi dulu sebelum inisialisasi periferal (radio ESP32 ini sensitif
    // terhadap urutan init; scan sering 0 AP tapi connect BSSID berhasil).
    konekWiFi();

#if ENABLE_LDR
    pinMode(PIN_LDR, INPUT);
    pinMode(PIN_LED_GELAP, OUTPUT);
    digitalWrite(PIN_LED_GELAP, LOW);
#endif

#if ENABLE_DHT
    dhtIn.begin();
    dhtOut.begin();
#endif

#if ENABLE_SERVO
    katupVentilasi.setPeriodHertz(50);
    katupVentilasi.attach(PIN_SERVO, 500, 2400);
    katupVentilasi.write(SERVO_TERTUTUP); // Posisi awal tertutup rapat (90°)
#endif

#if ENABLE_FAN
    pinMode(PIN_FAN_MOSFET, OUTPUT);
    digitalWrite(PIN_FAN_MOSFET, FAN_OFF_LEVEL); // Kipas awal mati
#endif

#if ENABLE_LOADCELL
    scale.begin(PIN_HX711_DOUT, PIN_HX711_SCK);
    scale.set_scale(CALIBRATION_FACTOR);
    if (scale.wait_ready_timeout(1500))
    {
        scale.tare(20); // Nol-kan berat wadah kosong
        Serial.println("[HX711] Siap & tare awal selesai.");
    }
    else
    {
        Serial.println("[HX711] Tidak terdeteksi saat boot! Cek kabel DOUT(32)/SCK(33)/VCC.");
    }
#endif

#if ENABLE_MQTT
    mqttKlien.setServer(MQTT_BROKER, MQTT_PORT);
    mqttKlien.setCallback(terimaPerintahMqtt);
#endif
}

void loop()
{
#if ENABLE_WIFI
    static unsigned long wifiRetryTerakhir = 0;
    if (WiFi.status() != WL_CONNECTED && (millis() - wifiRetryTerakhir > 15000))
    {
        wifiRetryTerakhir = millis();
        konekWiFi();
    }
#endif

#if ENABLE_MQTT
    // Proses pesan MQTT masuk secara langsung tanpa menunggu interval 5 detik
    if (pastikanMqttTerhubung())
    {
        mqttKlien.loop();
    }
#endif

    // 1. Terima perintah manual / AI lewat kabel USB Serial (cadangan)
    if (Serial.available() > 0)
    {
        String cmd = Serial.readStringUntil('\n');
        cmd.trim();
        if (cmd == "t" || cmd == "T")
        {
#if ENABLE_LOADCELL
            if (scale.wait_ready_timeout(1000))
            {
                scale.tare(20);
                Serial.println("[HX711] Tare ulang selesai (titik nol diperbarui).");
            }
            else
            {
                Serial.println("[HX711] Gagal tare: sensor tidak merespons.");
            }
#endif
        }
        else
        {
            terapkanAktuator(cmd);
        }
    }

    // 2. Baca & kirim telemetri sensor secara berkala (non-blocking)
    unsigned long now = millis();
    if (now - lastSendTime >= INTERVAL_KIRIM)
    {
        lastSendTime = now;

        // Default fallback jika sensor gagal baca sementara
        float suhuIn = 30.0;
        float rhIn = 60.0;
        float suhuOut = 29.0;
        float rhOut = 58.0;
        int ldrVal = 2000;
        float beratGr = 0.0;

// Baca LDR + kontrol otomatis LED indikator gelap
#if ENABLE_LDR
        ldrVal = analogRead(PIN_LDR);
        if (ldrVal < AMBANG_CAHAYA)
        {
            digitalWrite(PIN_LED_GELAP, HIGH);
        }
        else
        {
            digitalWrite(PIN_LED_GELAP, LOW);
        }
#endif

// Baca DHT22 Dalam & Luar (dengan proteksi NaN jika kabel longgar)
#if ENABLE_DHT
        float tInRead = dhtIn.readTemperature();
        float hInRead = dhtIn.readHumidity();
        float tOutRead = dhtOut.readTemperature();
        float hOutRead = dhtOut.readHumidity();

        if (!isnan(tInRead))
            suhuIn = tInRead;
        if (!isnan(hInRead))
            rhIn = hInRead;
        if (!isnan(tOutRead))
            suhuOut = tOutRead;
        if (!isnan(hOutRead))
            rhOut = hOutRead;
#endif

// Baca Load Cell HX711 + filter noise < 0.5 gram (koreksi polaritas)
#if ENABLE_LOADCELL
        if (scale.is_ready())
        {
            beratGr = scale.get_units(5);
            if (beratGr < 0)
            {
                beratGr = -beratGr;
            }
            if (beratGr < 0.5)
            {
                beratGr = 0.0;
            }
        }
#endif

        // Tetap cetak CSV 6 kolom ke Serial (bisa dipakai run_ai_realtime.py mode serial)
        Serial.print(suhuIn, 2);
        Serial.print(",");
        Serial.print(rhIn, 2);
        Serial.print(",");
        Serial.print(suhuOut, 2);
        Serial.print(",");
        Serial.print(rhOut, 2);
        Serial.print(",");
        Serial.print(ldrVal);
        Serial.print(",");
        Serial.println(beratGr, 2);

#if ENABLE_WIFI && !ENABLE_MQTT
        // Opsional: POST langsung ke Laravel (dinonaktifkan agar RF tidak di-bypass)
        kirimKeServer(suhuIn, rhIn, suhuOut, rhOut, ldrVal, beratGr);
#endif

#if ENABLE_MQTT
        // Scaffold: aktifkan setelah broker Mosquitto lokal siap
        kirimKeMqtt(suhuIn, rhIn, suhuOut, rhOut, ldrVal, beratGr);
#endif
    }
}