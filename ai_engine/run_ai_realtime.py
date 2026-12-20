#!/usr/bin/env python3
"""AI Engine Pintar Tani — inferensi Random Forest + pengiriman telemetri.

Mengikuti Master Context §5 Step 2 (jalankan dari folder ai_engine/):
    venv/bin/python run_ai_realtime.py --mode sim      # sensor virtual -> Laravel
    venv/bin/python run_ai_realtime.py --mode serial   # USB Serial ESP32 -> Laravel -> perintah balik
    venv/bin/python run_ai_realtime.py --mode mqtt     # scaffold MQTT (butuh paho-mqtt)

Wajib memakai interpreter venv proyek, bukan python3 sistem.

Alur data (semua mode tetap melewati Random Forest, tidak ada bypass):
    sensor -> RF predict -> POST /api/telemetry
    -> Laravel menentukan mode final (AUTO/MANUAL) -> aktuator

Contoh uji cepat (berhenti otomatis setelah 6 data):
    venv/bin/python run_ai_realtime.py --mode sim --limit 6 --interval 0.5

Topik MQTT gratis (default, bisa diganti lewat argumen):
    broker lokal : 127.0.0.1:1883 (Mosquitto di Fedora, tanpa internet)
    alternatif   : broker.emqx.io:1883 dengan prefix pintartani/shofa/
    sensor       : pintartani/shofa/sensor
    aktuator     : pintartani/shofa/aktuator

Serial ESP32 mengirim satu baris per pembacaan, salah satu format ini:
    CSV  : 31.5,68.2,28.0,72.4,1700,249.8
           (suhu_in, rh_in, suhu_out, rh_out, ldr_value, berat_gram)
    JSON : {"suhu_in": 31.5, "rh_in": 68.2, "suhu_out": 28.0,
            "rh_out": 72.4, "ldr_value": 1700, "berat_gram": 249.8}
Perintah balik dikirim ke ESP32 sebagai satu baris teks: EXHAUST / RECIRCULATE / HOLD.
"""

from __future__ import annotations

import argparse
import json
import random
import sys
import time
from pathlib import Path

try:
    import joblib
    import pandas as pd
    import requests
except ModuleNotFoundError as galat:  # pragma: no cover - jalur salah interpreter
    sys.exit(
        f"Modul '{galat.name}' tidak ditemukan.\n"
        "Skrip ini harus dijalankan dengan interpreter venv proyek:\n"
        "    cd ai_engine && venv/bin/python run_ai_realtime.py --mode sim"
    )

try:
    import serial  # pyserial, hanya dipakai pada --mode serial
except ModuleNotFoundError:  # pragma: no cover
    serial = None

BASE_DIR = Path(__file__).resolve().parent
DEFAULT_MODEL = BASE_DIR / "models" / "rf_pintar_tani.joblib"
DEFAULT_API_URL = "http://127.0.0.1:8000/api/telemetry"
# Ditulis Laravel saat tombol MANUAL ditekan di dashboard.
SERIAL_COMMAND_FILE = BASE_DIR.parent / "backend" / "storage" / "app" / "serial_command.json"
MODE_VALID = {"EXHAUST", "RECIRCULATE", "HOLD"}
UMUR_PERINTAH_MAX = 15  # detik; antrean basi tidak boleh menggerakkan servo

# Urutan fitur cadangan bila metadata model tidak tersedia.
FALLBACK_FEATURES = [
    "suhu_in",
    "rh_in",
    "suhu_out",
    "rh_out",
    "delta_rh",
    "ldr_value",
    "berat_gram",
]

# Kolom yang dikirim ESP32 / simulator (delta_rh dihitung sendiri di sini).
SENSOR_COLUMNS = ["suhu_in", "rh_in", "suhu_out", "rh_out", "ldr_value", "berat_gram"]

AMBANG_CAHAYA = 1200
SUMBER_KEPUTUSAN = "AI_RF"


# ---------------------------------------------------------------- model


def muat_model(path: Path):
    """Muat model dan pastikan urutan fitur sesuai metadata kontraknya."""
    if not path.exists():
        sys.exit(
            f"Model tidak ditemukan: {path}\n"
            "Latih dulu lewat notebook:\n"
            "    venv/bin/jupyter nbconvert --to notebook --execute --inplace "
            "Model_Training_Pintar_Tani.ipynb"
        )

    model = joblib.load(path)
    fitur = list(getattr(model, "feature_names_in_", FALLBACK_FEATURES))

    metadata_path = path.with_name(path.stem + "_metadata.json")
    if metadata_path.exists():
        metadata = json.loads(metadata_path.read_text(encoding="utf-8"))
        tersimpan = metadata.get("urutan_fitur") or []
        if tersimpan and tersimpan != fitur:
            sys.exit(
                "Kontrak fitur tidak cocok antara model dan metadata.\n"
                f"  metadata : {tersimpan}\n"
                f"  model    : {fitur}\n"
                "Latih ulang model agar keduanya sinkron."
            )

    return model, fitur


def prediksi(model, fitur, sensor: dict):
    """Kembalikan (aksi, keyakinan) dari pembacaan sensor mentah."""
    delta_rh = round(float(sensor["rh_in"]) - float(sensor["rh_out"]), 2)
    nilai = {**{k: float(sensor[k]) for k in SENSOR_COLUMNS}, "delta_rh": delta_rh}

    baris = pd.DataFrame([[nilai[k] for k in fitur]], columns=fitur)
    probabilitas = model.predict_proba(baris)[0]
    indeks = int(probabilitas.argmax())
    return str(model.classes_[indeks]), round(float(probabilitas[indeks]), 4)


# ---------------------------------------------------------------- HTTP


def kirim_telemetri(url: str, payload: dict, timeout: float = 3.0):
    """POST ke Laravel. Gagal koneksi = peringatan, bukan crash (mode OFFLINE)."""
    try:
        respons = requests.post(
            url, json=payload, headers={"Accept": "application/json"}, timeout=timeout
        )
    except requests.RequestException as galat:
        print(f"   ! gagal koneksi ke {url} ({type(galat).__name__}) - lanjut mode OFFLINE")
        return None

    if respons.status_code in (200, 201):
        try:
            return respons.json()
        except ValueError:
            print("   ! balasan Laravel bukan JSON")
            return None

    print(f"   ! HTTP {respons.status_code}: {respons.text[:200]}")
    return None


def susun_payload(sensor: dict, aksi: str) -> dict:
    return {
        "suhu_in": sensor["suhu_in"],
        "rh_in": sensor["rh_in"],
        "suhu_out": sensor["suhu_out"],
        "rh_out": sensor["rh_out"],
        "ldr_value": int(sensor["ldr_value"]),
        "berat_gram": sensor["berat_gram"],
        "mode_aktuator": aksi,
        "sumber_keputusan": SUMBER_KEPUTUSAN,
    }


class Statistik:
    """Penghitung untuk ringkasan akhir (termasuk saat Ctrl+C)."""

    def __init__(self):
        self.total = 0
        self.terkirim = 0
        self.gagal = 0
        self.per_aksi = {}
        self.manual = 0

    def catat(self, aksi: str, respons):
        self.total += 1
        self.per_aksi[aksi] = self.per_aksi.get(aksi, 0) + 1
        if respons is None:
            self.gagal += 1
            return
        self.terkirim += 1
        if respons.get("control_type") == "MANUAL":
            self.manual += 1

    def tampilkan(self):
        distribusi = ", ".join(f"{k}={v}" for k, v in sorted(self.per_aksi.items())) or "-"
        print("\n=== RINGKASAN ===")
        print(f"total pembacaan      : {self.total}")
        print(f"terkirim ke Laravel  : {self.terkirim}")
        print(f"gagal / OFFLINE      : {self.gagal}")
        print(f"diputuskan AI_RF     : {self.terkirim - self.manual}")
        print(f"dioverride MANUAL    : {self.manual}")
        print(f"distribusi aksi AI   : {distribusi}")


# ---------------------------------------------------------------- mode sim


def run_simulator(model, fitur, url: str, interval: float, limit: int | None):
    print("=== MODE SIMULATOR SENSOR VIRTUAL + AI RANDOM FOREST ===")
    print(f"Endpoint : {url}")
    print(f"Interval : {interval}s | Batas: {limit or 'tanpa batas'} (Ctrl+C untuk berhenti)\n")

    stat = Statistik()
    step = 0
    berat_benih = 250.00

    fase_definisi = [
        # (panjang fase, keterangan, fungsi pembangkit sensor, rentang penyusutan gram)
        (12, "SIANG TERANG -> EXHAUST", "siang", (0.15, 0.35)),
        (9, "SORE LEMBAP   -> RECIRCULATE", "sore", (0.05, 0.15)),
        (9, "MALAM / HUJAN -> HOLD", "malam", (0.02, 0.08)),
    ]
    pola = []
    for panjang, _, jenis, susut in fase_definisi:
        pola.extend([(jenis, susut)] * panjang)

    try:
        while limit is None or step < limit:
            jenis, susut = pola[step % len(pola)]

            if jenis == "siang":
                suhu_out = round(31.5 + random.uniform(-0.8, 1.5), 2)
                suhu_in = round(suhu_out + random.uniform(3.5, 6.0), 2)
                rh_out = round(48.0 + random.uniform(-3.0, 4.0), 2)
                rh_in = round(rh_out + random.uniform(10.0, 18.0), 2)
                ldr_value = random.randint(2100, 3300)
            elif jenis == "sore":
                suhu_out = round(28.0 + random.uniform(-0.7, 0.9), 2)
                suhu_in = round(suhu_out + random.uniform(2.0, 4.0), 2)
                rh_out = round(72.0 + random.uniform(-2.0, 4.0), 2)
                rh_in = round(rh_out - random.uniform(0.0, 4.0), 2)
                ldr_value = random.randint(1350, 1950)
            else:
                suhu_out = round(24.0 + random.uniform(-0.6, 0.8), 2)
                suhu_in = round(suhu_out + random.uniform(0.5, 1.5), 2)
                rh_out = round(85.0 + random.uniform(-2.0, 5.0), 2)
                rh_in = round(66.5 + random.uniform(-1.5, 2.0), 2)
                ldr_value = random.randint(250, 950)

            # Penyusutan berat berlangsung di semua fase (HOLD paling lambat).
            berat_benih = max(140.0, round(berat_benih - random.uniform(*susut), 2))

            sensor = {
                "suhu_in": suhu_in,
                "rh_in": rh_in,
                "suhu_out": suhu_out,
                "rh_out": rh_out,
                "ldr_value": ldr_value,
                "berat_gram": berat_benih,
            }

            aksi, keyakinan = prediksi(model, fitur, sensor)
            respons = kirim_telemetri(url, susun_payload(sensor, aksi))
            stat.catat(aksi, respons)

            mode_aktif = respons.get("active_mode", aksi) if respons else aksi
            tipe_kontrol = respons.get("control_type", "OFFLINE") if respons else "OFFLINE"
            cahaya = "GELAP" if ldr_value < AMBANG_CAHAYA else "TERANG"

            print(
                f"[#{step + 1:03d}] IN:{suhu_in}C/{rh_in}% | OUT:{suhu_out}C/{rh_out}% | "
                f"LDR:{ldr_value} ({cahaya}) | Berat:{berat_benih}g -> "
                f"AI:{aksi} ({keyakinan * 100:.1f}%) | Aktif:{mode_aktif} ({tipe_kontrol})"
            )
            sys.stdout.flush()

            step += 1
            if limit is None or step < limit:
                time.sleep(interval)
    except KeyboardInterrupt:
        pass

    stat.tampilkan()


# ---------------------------------------------------------------- mode serial


def parse_baris(baris: str) -> dict:
    """Terima JSON object atau CSV 6 kolom dari ESP32."""
    baris = baris.strip()
    if baris.startswith("{"):
        data = json.loads(baris)
        sensor = {kolom: float(data[kolom]) for kolom in SENSOR_COLUMNS}
    else:
        nilai = [float(x) for x in baris.replace(";", ",").split(",")]
        if len(nilai) < len(SENSOR_COLUMNS):
            raise ValueError(
                f"butuh {len(SENSOR_COLUMNS)} nilai, diterima {len(nilai)}"
            )
        sensor = dict(zip(SENSOR_COLUMNS, nilai))

    sensor["ldr_value"] = int(sensor["ldr_value"])
    return sensor


def ambil_perintah_manual():
    """Ambil perintah MANUAL sekali pakai dari Laravel (bila masih segar)."""
    try:
        isi = SERIAL_COMMAND_FILE.read_text(encoding="utf-8").strip()
    except OSError:
        return None
    if not isi:
        return None

    try:
        data = json.loads(isi)
        mode = str(data.get("mode", "")).upper()
        ts = float(data.get("ts", 0))
    except (ValueError, TypeError, AttributeError):
        SERIAL_COMMAND_FILE.write_text("", encoding="utf-8")
        return None

    SERIAL_COMMAND_FILE.write_text("", encoding="utf-8")
    if mode not in MODE_VALID or time.time() - ts > UMUR_PERINTAH_MAX:
        return None
    return mode


def run_serial_bridge(model, fitur, url: str, port: str, baud: int):
    if serial is None:
        sys.exit(
            "pyserial belum terpasang.\n"
            "Pasang dengan: venv/bin/pip install -r requirements.txt"
        )

    print("=== MODE SERIAL ESP32 + AI RANDOM FOREST ===")
    print(f"Port     : {port} @ {baud}")
    print(f"Endpoint : {url}\n")

    stat = Statistik()
    try:
        with serial.Serial(port, baud, timeout=0.2) as koneksi:
            time.sleep(2)  # beri waktu ESP32 reset setelah port dibuka
            while True:
                # Perintah MANUAL dari dashboard dikirim lebih dulu, tanpa
                # menunggu baris telemetri berikutnya dari sensor.
                manual = ambil_perintah_manual()
                if manual:
                    koneksi.write((manual + "\n").encode("utf-8"))
                    print(f"[MANUAL LANGSUNG] Perintah ke ESP32: {manual}")
                    sys.stdout.flush()

                mentah = koneksi.readline().decode("utf-8", errors="ignore").strip()
                if not mentah:
                    time.sleep(0.1)
                    continue

                # Abaikan log/debug ESP32 (mis. "[Aktuator] ...", "[HX711] ...")
                if mentah.startswith("[") or mentah.startswith("ets ") or mentah.startswith("rst:"):
                    continue

                try:
                    sensor = parse_baris(mentah)
                except (ValueError, KeyError, json.JSONDecodeError) as galat:
                    print(f"   ! baris diabaikan ({galat}): {mentah[:60]}")
                    continue

                aksi, keyakinan = prediksi(model, fitur, sensor)
                respons = kirim_telemetri(url, susun_payload(sensor, aksi))
                stat.catat(aksi, respons)

                mode_final = respons.get("active_mode", aksi) if respons else aksi
                koneksi.write((mode_final + "\n").encode("utf-8"))

                print(
                    f"[ESP32] IN:{sensor['suhu_in']}C/{sensor['rh_in']}% | "
                    f"OUT:{sensor['suhu_out']}C/{sensor['rh_out']}% | "
                    f"LDR:{sensor['ldr_value']} -> AI:{aksi} ({keyakinan * 100:.1f}%) | "
                    f"Perintah ke ESP32: {mode_final}"
                )
                sys.stdout.flush()
    except KeyboardInterrupt:
        pass
    except serial.SerialException as galat:
        sys.exit(f"Gagal membuka port serial {port}: {galat}")

    stat.tampilkan()


# ---------------------------------------------------------------- mode mqtt (scaffold)


def run_mqtt_bridge(
    model,
    fitur,
    url: str,
    broker: str,
    mqtt_port: int,
    topik_sensor: str,
    topik_aktuator: str,
):
    """Scaffold MQTT: sensor -> RF -> Laravel -> publish mode final ke ESP32."""
    try:
        import paho.mqtt.client as mqtt
    except ModuleNotFoundError:
        sys.exit(
            "paho-mqtt belum terpasang.\n"
            "Pasang dengan: venv/bin/pip install -r requirements-mqtt.txt"
        )

    print("=== MODE MQTT + AI RANDOM FOREST (SCAFFOLD) ===")
    print(f"Broker   : {broker}:{mqtt_port}")
    print(f"Topik    : {topik_sensor} -> {topik_aktuator}")
    print(f"Endpoint : {url}\n")

    stat = Statistik()

    def saat_terhubung(client, userdata, flags, reason_code, properties=None):
        client.subscribe(topik_sensor, qos=1)

    def saat_pesan(client, userdata, pesan):
        try:
            sensor = parse_baris(pesan.payload.decode("utf-8", errors="ignore"))
        except (ValueError, KeyError, json.JSONDecodeError) as galat:
            print(f"   ! payload MQTT diabaikan ({galat})")
            return

        aksi, keyakinan = prediksi(model, fitur, sensor)
        respons = kirim_telemetri(url, susun_payload(sensor, aksi))
        stat.catat(aksi, respons)

        mode_final = respons.get("active_mode", aksi) if respons else aksi
        client.publish(topik_aktuator, mode_final, qos=1, retain=False)

        sumber = respons.get("sumber_keputusan", "-") if respons else "-"
        print(
            f"[MQTT] AI:{aksi} ({keyakinan * 100:.1f}%) | "
            f"Perintah ke ESP32: {mode_final} | Sumber: {sumber}"
        )
        sys.stdout.flush()

    try:
        klien = mqtt.Client(mqtt.CallbackAPIVersion.VERSION2)
    except AttributeError:
        sys.exit(
            "paho-mqtt versi 2.x diperlukan. Pasang: "
            "venv/bin/pip install -r requirements-mqtt.txt"
        )

    klien.on_connect = saat_terhubung
    klien.on_message = saat_pesan

    try:
        klien.connect(broker, mqtt_port, 60)
        klien.loop_start()
        while True:
            # Sama seperti mode serial: perintah manual dari dashboard
            # dipublish segera, tidak menunggu telemetri berikutnya.
            manual = ambil_perintah_manual()
            if manual:
                klien.publish(topik_aktuator, manual, qos=1, retain=False)
                print(f"[MANUAL LANGSUNG MQTT] Perintah ke ESP32: {manual}")
                sys.stdout.flush()
            time.sleep(0.2)
    except KeyboardInterrupt:
        pass
    except OSError as galat:
        sys.exit(f"Gagal terhubung ke broker MQTT {broker}:{mqtt_port}: {galat}")
    finally:
        klien.loop_stop()
        klien.disconnect()

    stat.tampilkan()


# ---------------------------------------------------------------- CLI


def main() -> int:
    parser = argparse.ArgumentParser(description="AI Engine Pintar Tani (Random Forest)")
    parser.add_argument(
        "--mode", choices=["sim", "serial", "mqtt"], default="sim",
        help="'sim' = sensor virtual, 'serial' = USB ESP32, 'mqtt' = broker MQTT",
    )
    parser.add_argument("--port", default="/dev/ttyUSB0", help="Port serial ESP32 (mode serial)")
    parser.add_argument("--baud", type=int, default=115200, help="Baud rate serial")
    parser.add_argument("--broker", default="127.0.0.1", help="Broker MQTT (mode mqtt)")
    parser.add_argument("--mqtt-port", type=int, default=1883, help="Port broker MQTT")
    parser.add_argument("--topic-sensor", default="pintartani/shofa/sensor", help="Topik sensor MQTT")
    parser.add_argument("--topic-aktuator", default="pintartani/shofa/aktuator", help="Topik perintah MQTT")
    parser.add_argument("--url", default=DEFAULT_API_URL, help="Endpoint POST telemetri Laravel")
    parser.add_argument("--model", type=Path, default=DEFAULT_MODEL, help="File model .joblib")
    parser.add_argument("--interval", type=float, default=2.0, help="Jeda kirim mode sim (detik)")
    parser.add_argument("--limit", type=int, default=None, help="Berhenti setelah N data (mode sim)")
    args = parser.parse_args()

    model, fitur = muat_model(args.model)
    print(f"Model    : {args.model}")
    print(f"Fitur    : {fitur}")
    print(f"Kelas    : {list(model.classes_)}\n")

    if args.mode == "sim":
        run_simulator(model, fitur, args.url, args.interval, args.limit)
    elif args.mode == "serial":
        run_serial_bridge(model, fitur, args.url, args.port, args.baud)
    else:
        run_mqtt_bridge(
            model,
            fitur,
            args.url,
            args.broker,
            args.mqtt_port,
            args.topic_sensor,
            args.topic_aktuator,
        )

    return 0


if __name__ == "__main__":
    raise SystemExit(main())
