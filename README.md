# 🌱 Pintar Tani

> Sistem monitoring dan kontrol pengeringan hasil pertanian berbasis **ESP32**, inferensi **Random Forest**, dan dashboard **Laravel**.

Pintar Tani membaca suhu, kelembapan, cahaya, dan berat secara real-time, memprediksi mode aktuator melalui model Random Forest, lalu mengirim keputusan kembali ke perangkat. Tersedia dua mode konektivitas: **Serial/USB** untuk demonstrasi lokal dan **MQTT/WiFi** untuk operasi nirkabel.

## ✨ Fitur

- **Inferensi Random Forest (RF)** dengan urutan fitur tetap: `suhu_in`, `rh_in`, `suhu_out`, `rh_out`, `delta_rh`, `ldr_value`, `berat_gram`. Jalur AUTO wajib menyertakan `mode_aktuator` + `sumber_keputusan` (`AI_RF`/`SIMULATOR`); jika tidak, API menolak dengan HTTP 422.
- **Kalibrasi aktuator** (tidak diubah): `EXHAUST` = servo 0° (terbuka) + kipas ON · `RECIRCULATE` = servo 90° (tertutup) + kipas ON · `HOLD` = servo 90° (tertutup) + kipas OFF.
- **Guardrail AUTO** di backend, di atas prediksi AI: proteksi overheat, target kering tercapai, anti-kondensasi (pulse `EXHAUST` saat RH dalam tinggi bertahan), dan deteksi stagnasi.
- **Manajemen komoditas & batch**: maksimal satu batch aktif per perangkat, telemetri tanpa batch aktif disimpan dengan `batch_id = NULL` (data uji tidak mencemari laporan).
- **ETA & laju pengeringan** (moving average) beserta kurva berat, distribusi mode, dan ringkasan batch.
- **Laporan batch**: ekspor CSV dan halaman HTML yang dapat dicetak/disimpan sebagai PDF.
- **Kontrol manual lewat web**: `Tutup 90°`/`Buka 0°` dan kipas `OFF`/`ON`, dengan pengaman agar `Buka 0° + Kipas OFF` tidak terjadi; tombol `Otomatis` kembali ke AUTO.
- **Notifikasi Telegram gratis** (Bot API) untuk awal/akhir batch, overheat, target tercapai, risiko jamur/RH tinggi, hujan, stagnasi, dengan throttle agar tidak spam.

## 🏗️ Arsitektur

```
ESP32 (sensor + aktuator)
   │  Mode A: USB Serial   │  Mode B: MQTT / WiFi
   ▼                       ▼
Python bridge + Random Forest  ──HTTP POST /api/telemetry──▶  Laravel API + MariaDB
                                                                 │
                                                                 ├─ Dashboard Blade (monitoring, batch, alert, kurva)
                                                                 ├─ Laporan batch (CSV / cetak PDF)
                                                                 └─ Telegram Bot API (notifikasi opsional)
```

Keputusan akhir selalu dikembalikan ke perangkat sebagai `active_mode` melalui bridge, sehingga firmware tidak perlu mengetahui logika guardrail.

## 📁 Struktur direktori

| Path | Isi |
| --- | --- |
| `firmware/main_pintar_tani/` | Sketch ESP32, sakelar mode, `secrets.h.example` |
| `ai_engine/` | Bridge Python (serial/MQTT/sim), model RF, dataset latih, notebook |
| `backend/` | Aplikasi Laravel: API, controller, model, migrasi, dashboard, laporan |
| `backend/TELEGRAM_SETUP.md` | Panduan menyiapkan notifikasi Telegram gratis |

## 🚀 Persyaratan

- **ESP32** + sensor (suhu/RH, LDR, load cell HX711) dan aktuator (servo + kipas)
- **Arduino CLI** dengan core `esp32:esp32:esp32`
- **Python 3.10+** (`numpy`, `pandas`, `scikit-learn`, `joblib`, `pyserial`, `requests`; opsional `paho-mqtt`)
- **PHP 8.3+**, **Composer**, **MariaDB/MySQL** (SQLite juga didukung untuk lokal)
- **Broker MQTT** (mis. Mosquitto) — hanya untuk Mode B

## ⚙️ Instalasi

### 1. Backend

```bash
cd backend
composer install
cp .env.example .env
php artisan key:generate
# Isi DB_CONNECTION / DB_HOST / DB_DATABASE / DB_USERNAME / DB_PASSWORD di .env
php artisan migrate --seed
php artisan serve --host=0.0.0.0 --port=8000
```

Dashboard: `http://<IP-LAPTOP>:8000/`

### 2. AI Engine

```bash
cd ai_engine
python3 -m venv venv
source venv/bin/activate
pip install -r requirements.txt
# Mode B saja: pip install -r requirements-mqtt.txt
```

### 3. Firmware

```bash
cp firmware/main_pintar_tani/secrets.h.example firmware/main_pintar_tani/secrets.h
# Edit secrets.h sesuai jaringan Anda (SSID, password, broker, endpoint)
```

Pilih **satu** mode di `firmware/main_pintar_tani/main_pintar_tani.ino`:

```cpp
#define DEMO_MODE_SERIAL 1  // Mode A: USB Serial (default)
// #define DEMO_MODE_MQTT 1 // Mode B: WiFi + MQTT
```

Lalu compile dan upload:

```bash
arduino-cli compile --fqbn esp32:esp32:esp32 firmware/main_pintar_tani
arduino-cli upload -p /dev/ttyUSB0 --fqbn esp32:esp32:esp32 firmware/main_pintar_tani
```

> Hentikan bridge serial terlebih dahulu saat upload agar port tidak bentrok.

## ▶️ Menjalankan

**Mode A — Serial (dipakai untuk demo kabel):**

```bash
cd ai_engine
./venv/bin/python run_ai_realtime.py --mode serial --port /dev/ttyUSB0
```

**Mode B — MQTT (nirkabel):**

```bash
mosquitto -c /path/ke/mosquitto.conf -v      # broker lokal
cd ai_engine
./venv/bin/python run_ai_realtime.py --mode mqtt --broker <IP-BROKER> --mqtt-port 1883
```

Topik bawaan: `pintartani/shofa/sensor` (pembacaan) dan `pintartani/shofa/aktuator` (perintah).

**Mode simulasi** (tanpa hardware):

```bash
./venv/bin/python run_ai_realtime.py --mode sim --limit 20
```

## 🔌 Endpoint API

| Method | Endpoint | Fungsi |
| --- | --- | --- |
| `POST` | `/api/telemetry` | Terima telemetri + prediksi RF, kembalikan `active_mode` & alert |
| `GET` | `/api/latest` | Data terbaru, batch aktif, daftar alert |
| `POST` | `/api/control` | Toggle manual / kembali ke AUTO |
| `GET` | `/api/export-csv` | Ekspor log telemetri |
| `GET` | `/api/commodities` | Daftar profil komoditas |
| `GET/POST` | `/api/batches` | Daftar / buat batch |
| `GET` | `/api/batches/active` | Batch aktif saat ini |
| `POST` | `/api/batches/start` | Mulai batch (ditolak 409 jika ada batch aktif) |
| `GET` | `/api/batches/{id}` | Detail + laju pengeringan, ETA, kurva, distribusi mode |
| `POST` | `/api/batches/{id}/finish` | Selesaikan batch (rating + catatan kualitas) |
| `POST` | `/api/batches/{id}/abort` | Batalkan batch |
| `GET` | `/api/batches/{id}/export-csv` | Ekspor CSV batch |

Halaman laporan: `/batch/{id}/report` (print / save as PDF).

## 🤖 Notifikasi Telegram

Notifikasi memakai **Telegram Bot API (gratis)** — tidak memerlukan paket berbayar. Lihat [`backend/TELEGRAM_SETUP.md`](backend/TELEGRAM_SETUP.md) untuk membuat bot, mendapatkan chat ID, dan menguji:

```bash
php artisan telegram:chat-id       # setelah mengirim /start ke bot
php artisan telegram:setup <TOKEN> <CHAT_ID>
php artisan telegram:test
```

Kredensial hanya disimpan di `backend/.env` (diabaikan Git). Jangan pernah commit `.env` atau `secrets.h`.

## 🔐 Keamanan

`.env`, `firmware/main_pintar_tani/secrets.h`, log, dan file rekaman uji sengaja tidak disertakan dalam repositori. Gunakan `secrets.h.example` sebagai template.

## 📄 Lisensi

Dirilis di bawah lisensi **MIT** — lihat [`LICENSE`](LICENSE).
