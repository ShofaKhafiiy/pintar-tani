# Notifikasi Telegram Gratis — Pintar Tani v2

Telegram Bot API gratis, tanpa paket berbayar. Notifikasi aktif saat batch aktif dan/atau saat ada event kritis.

## 1. Buat Bot (gratis)
1. Buka Telegram → cari **@BotFather** → kirim `/newbot`.
2. Ikuti instruksi (nama bot + username unik, harus diakhiri `bot`).
3. Salin **token** yang diberikan BotFather (format `123456789:ABCdef...`). Token ini rahasia, jangan dipublikasikan.

## 2. Dapatkan Chat ID
Cara paling cepat:
1. Cari bot Anda di Telegram, kirim pesan `/start`.
2. Di terminal:
   ```bash
   cd /data/IOT/pintar-tani/backend
   php artisan telegram:chat-id
   ```
   Atau buka `https://api.telegram.org/bot<TOKEN>/getUpdates` di browser dan lihat `"chat":{"id":...}`.

## 3. Simpan konfigurasi
```bash
cd /data/IOT/pintar-tani/backend
php artisan telegram:setup <TOKEN> <CHAT_ID>
php artisan config:clear
php artisan telegram:test
```
Alternatif manual: edit `backend/.env`:
```
TELEGRAM_ENABLED=true
TELEGRAM_BOT_TOKEN=123456789:ABCdef...
TELEGRAM_CHAT_ID=123456789
```
lalu `php artisan config:clear`.

## 4. Uji
```bash
cd /data/IOT/pintar-tani/backend
php artisan telegram:test
# atau kirim ke chat lain tanpa menyimpan:
php artisan telegram:test --chat=123456789
```

## Notifikasi yang dikirim otomatis
- **Batch start / selesai / dibatalkan** (dari halaman Batch Pengeringan).
- **Overheat** (`suhu_in > max_temp`) → paksa EXHAUST.
- **Target kering tercapai** (`berat_gram <= target_weight`) → paksa HOLD.
- **Risiko jamur / RH dalam tinggi** (`RH_in > 85%`) + guardrail anti-kondensasi (RH >70% bertahan ≥30 menit saat HOLD → pulse EXHAUST).
- **RH luar ≥90%** (indikasi hujan — jangan masukkan udara luar).
- **Stagnasi pengeringan** (berat hampir tidak turun ≥2 jam, target belum tercapai).
- Suhu mendekati batas maksimal.

Semua notifikasi di-**throttle** per batch + event (30 menit / 1 jam / 2 jam) supaya tidak spam walau telemetri masuk tiap 5 detik. Jika Telegram gagal/diblokir, alur telemetri tetap berjalan.

## Token berganti / pindah chat
```bash
php artisan telegram:setup <TOKEN_BARU> <CHAT_ID_BARU>
php artisan config:clear
php artisan telegram:test
```
