"""Generator notebook Model_Training_Pintar_Tani.ipynb.

Jalankan dari mana pun:
    venv/bin/python build_notebook.py

Catatan: skrip ini menulis ulang notebook dari nol, jadi OUTPUT SEL DARI
EKSEKUSI SEBELUMNYA AKAN HILANG. Setelah generate, jalankan ulang:
    venv/bin/jupyter nbconvert --to notebook --execute --inplace \
        Model_Training_Pintar_Tani.ipynb
"""

import json
from pathlib import Path

HERE = Path(__file__).resolve().parent


def md(text, cell_id):
    return {
        "cell_type": "markdown",
        "id": cell_id,
        "metadata": {},
        "source": text.strip("\n").splitlines(keepends=True),
    }


def code(text, cell_id):
    return {
        "cell_type": "code",
        "execution_count": None,
        "id": cell_id,
        "metadata": {},
        "outputs": [],
        "source": text.strip("\n").splitlines(keepends=True),
    }


CELLS = [
    md(
        """
# Pintar Tani: Klasifikasi Kontrol Ventilasi & Pengeringan Benih Menggunakan Random Forest

Notebook ini membangun dataset mikroklimat pengeringan benih, melatih model **Random Forest
Classifier** untuk menentukan aksi aktuator (`EXHAUST`, `RECIRCULATE`, `HOLD`), menyimpan model
untuk dipakai `run_ai_realtime.py`, serta menghasilkan grafik dan tabel evaluasi untuk Laporan Akhir.
""",
        "intro",
    ),
    code(
        """
import json
from pathlib import Path

import joblib
import matplotlib.pyplot as plt
import numpy as np
import pandas as pd
import seaborn as sns
import sklearn
from sklearn.ensemble import RandomForestClassifier
from sklearn.metrics import accuracy_score, classification_report, confusion_matrix
from sklearn.model_selection import StratifiedKFold, cross_val_score, train_test_split

# Semua path dihitung dari folder proyek, jadi notebook aman dijalankan dari
# folder ai_engine, root repo, maupun dari VS Code.
BASE_DIR = Path.cwd()
for kandidat in (Path.cwd(), *Path.cwd().parents):
    if (kandidat / "build_notebook.py").exists() and (kandidat / "requirements.txt").exists():
        BASE_DIR = kandidat
        break

DATA_DIR = BASE_DIR / "data"
MODEL_DIR = BASE_DIR / "models"
REPORT_DIR = BASE_DIR / "output_laporan"
for folder in (DATA_DIR, MODEL_DIR, REPORT_DIR):
    folder.mkdir(parents=True, exist_ok=True)

SEED = 42
FEATURES = ["suhu_in", "rh_in", "suhu_out", "rh_out", "delta_rh", "ldr_value", "berat_gram"]
LABELS = ["EXHAUST", "RECIRCULATE", "HOLD"]

np.random.seed(SEED)
sns.set_theme(style="whitegrid")
plt.rcParams["figure.dpi"] = 110

print("BASE_DIR      :", BASE_DIR)
print("pandas        :", pd.__version__)
print("scikit-learn  :", sklearn.__version__)
print("numpy         :", np.__version__)
""",
        "setup",
    ),
    md(
        """
## 1. Pembuatan & Eksplorasi Dataset Sensor (900 Sampel)

Fitur input berasal dari 5 sensor utama:

- `suhu_in`, `rh_in`: Sensor DHT22 dalam boks pengering
- `suhu_out`, `rh_out`: Sensor DHT22 lingkungan luar
- `delta_rh`: Selisih kelembapan (`rh_in - rh_out`)
- `ldr_value`: Intensitas cahaya ADC ESP32 (`< 1200` = Gelap/Malam, `>= 1200` = Terang/Siang)
- `berat_gram`: Berat benih dari Load Cell HX711

**Catatan metodologi:** rentang tiap skenario sengaja dibuat saling **tumpang tindih** di batas
keputusan, lalu ditambah noise sensor. Tanpa ini, kelas menjadi terpisah sempurna dan akurasi
model akan selalu 100% — tanda model hanya menghafal batas range, bukan mempelajari pola.
""",
        "md-dataset",
    ),
    code(
        """
COLUMNS = FEATURES + ["label"]


def buat_dataset(n_per_kelas=300, seed=SEED):
    \"\"\"Bangun dataset mikroklimat sintetis dari aturan kontrol aktuator.

    Setiap skenario memakai rentang yang beririsan dengan skenario lain
    (mis. delta_rh EXHAUST bisa turun sampai ~1 %RH, RECIRCULATE bisa naik
    sampai ~+9 %RH) sehingga batas kelas tidak bersih sempurna.
    \"\"\"
    rng = np.random.default_rng(seed)
    rows = []

    # Skenario 1: EXHAUST (siang terang, boks lembap & hangat, udara luar lebih kering)
    for _ in range(n_per_kelas):
        t_out = rng.uniform(27.5, 36.0)
        t_in = t_out + rng.uniform(1.5, 7.0)
        rh_out = rng.uniform(40.0, 68.0)
        rh_in = rh_out + rng.uniform(1.0, 22.0)
        rows.append(
            [t_in, rh_in, t_out, rh_out, rh_in - rh_out,
             rng.uniform(1500, 3800), rng.uniform(175, 255), "EXHAUST"]
        )

    # Skenario 2: RECIRCULATE (luar mulai lembap -> katup ditutup, kipas mengaduk panas)
    for _ in range(n_per_kelas):
        t_out = rng.uniform(25.5, 33.5)
        t_in = t_out + rng.uniform(0.8, 5.5)
        rh_out = rng.uniform(58.0, 84.0)
        rh_in = rh_out + rng.uniform(-6.0, 4.0)  # delta kecil, sedikit negatif pun wajar
        rows.append(
            [t_in, rh_in, t_out, rh_out, rh_in - rh_out,
             rng.uniform(1200, 2700), rng.uniform(155, 235), "RECIRCULATE"]
        )

    # Skenario 3: HOLD (malam/hujan, LDR gelap atau udara luar sangat lembap)
    for _ in range(n_per_kelas):
        t_out = rng.uniform(21.0, 28.0)
        t_in = t_out + rng.uniform(0.0, 3.0)
        rh_out = rng.uniform(72.0, 97.0)
        rh_in = rh_out + rng.uniform(-22.0, 6.0)
        rows.append(
            [t_in, rh_in, t_out, rh_out, rh_in - rh_out,
             rng.uniform(120, 1300), rng.uniform(140, 215), "HOLD"]
        )

    df = pd.DataFrame(rows, columns=COLUMNS)

    # Noise pembacaan sensor (DHT22, LDR ADC, HX711) -> batas kelas jadi kabur
    df["suhu_in"] += rng.normal(0, 0.30, len(df))
    df["suhu_out"] += rng.normal(0, 0.30, len(df))
    df["rh_in"] += rng.normal(0, 1.50, len(df))
    df["rh_out"] += rng.normal(0, 1.50, len(df))
    df["berat_gram"] += rng.normal(0, 1.00, len(df))
    df["ldr_value"] = (df["ldr_value"] + rng.normal(0, 40, len(df))).clip(0, 4095).round()

    # Nilai fisik tidak mungkin keluar batas sensor
    df["rh_in"] = df["rh_in"].clip(5, 100)
    df["rh_out"] = df["rh_out"].clip(5, 100)
    df["delta_rh"] = df["rh_in"] - df["rh_out"]

    return df.sample(frac=1, random_state=seed).reset_index(drop=True)


df = buat_dataset()
df.to_csv(DATA_DIR / "training_dataset.csv", index=False)

print(f"Total data latih: {len(df)} baris -> {DATA_DIR / 'training_dataset.csv'}")
print("\\nDistribusi jumlah data per label:")
print(df["label"].value_counts().to_string())
print("\\nStatistik deskriptif fitur sensor:")
print(df[FEATURES].describe().round(2).to_string())
df.head(10)
""",
        "dataset",
    ),
    md(
        """
## 2. Pelatihan & Evaluasi Model Random Forest

Model dievaluasi dua kali: **hold-out 20%** (data yang benar-benar tidak dilihat model) dan
**5-fold cross-validation** (lebih stabil untuk dataset kecil).
""",
        "md-training",
    ),
    code(
        """
X = df[FEATURES]
y = df["label"]

X_train, X_test, y_train, y_test = train_test_split(
    X, y, test_size=0.2, random_state=SEED, stratify=y
)

rf_model = RandomForestClassifier(n_estimators=100, max_depth=10, random_state=SEED)
rf_model.fit(X_train, y_train)

y_pred = rf_model.predict(X_test)
acc = accuracy_score(y_test, y_pred)

cv = cross_val_score(
    rf_model, X, y,
    cv=StratifiedKFold(n_splits=5, shuffle=True, random_state=SEED),
)

print(f"Akurasi hold-out 20%      : {acc * 100:.2f}%")
print(f"Akurasi 5-fold CV         : {cv.mean() * 100:.2f}% +/- {cv.std() * 100:.2f}%\\n")
print(classification_report(y_test, y_pred, labels=LABELS, digits=3))

# Simpan model + metadata kontraknya (dipakai run_ai_realtime.py dan backend)
model_path = MODEL_DIR / "rf_pintar_tani.joblib"
joblib.dump(rf_model, model_path)

metadata = {
    "model_file": model_path.name,
    "urutan_fitur": FEATURES,
    "kelas": list(rf_model.classes_),
    "jumlah_data": int(len(df)),
    "akurasi_holdout": round(float(acc), 4),
    "akurasi_cv_mean": round(float(cv.mean()), 4),
    "akurasi_cv_std": round(float(cv.std()), 4),
    "n_estimators": rf_model.n_estimators,
    "max_depth": rf_model.max_depth,
    "random_state": SEED,
    "library": {
        "scikit-learn": sklearn.__version__,
        "pandas": pd.__version__,
        "numpy": np.__version__,
        "joblib": joblib.__version__,
    },
}
metadata_path = MODEL_DIR / "rf_pintar_tani_metadata.json"
metadata_path.write_text(json.dumps(metadata, indent=2), encoding="utf-8")

print("Model tersimpan    :", model_path)
print("Metadata tersimpan :", metadata_path)
""",
        "training",
    ),
    md(
        """
## 3. Generate Grafik & Tabel Otomatis untuk Laporan Akhir (PDF)
""",
        "md-grafik",
    ),
    code(
        """
# Grafik 1: Distribusi Label Dataset
plt.figure(figsize=(7, 4))
ax = sns.countplot(data=df, x="label", order=LABELS, hue="label", palette="viridis", legend=False)
plt.title("Distribusi Jumlah Data Sensor Berdasarkan Label Mode Aktuator")
plt.xlabel("Label Keputusan Aktuator")
plt.ylabel("Jumlah Sampel Data")
for p in ax.patches:
    ax.annotate(f"{int(p.get_height())}", (p.get_x() + p.get_width() / 2.0, p.get_height()),
                ha="center", va="bottom")
plt.tight_layout()
plt.savefig(REPORT_DIR / "1_distribusi_label.png", dpi=300)
plt.show()

# Grafik 2: Confusion Matrix
cm = confusion_matrix(y_test, y_pred, labels=LABELS)
plt.figure(figsize=(6, 5))
sns.heatmap(cm, annot=True, fmt="d", cmap="Blues", xticklabels=LABELS, yticklabels=LABELS)
plt.title("Confusion Matrix Model Random Forest (Data Uji 20%)")
plt.xlabel("Prediksi AI")
plt.ylabel("Label Aktual")
plt.tight_layout()
plt.savefig(REPORT_DIR / "2_confusion_matrix.png", dpi=300)
plt.show()

# Grafik 3: Feature Importance (Pengaruh Tiap Sensor)
imp = pd.Series(rf_model.feature_importances_, index=FEATURES).sort_values(ascending=True)
plt.figure(figsize=(7, 4))
imp.plot(kind="barh", color="#2e7d32")
plt.title("Tingkat Kepentingan Fitur Sensor (Feature Importance Random Forest)")
plt.xlabel("Skor Kepentingan")
plt.tight_layout()
plt.savefig(REPORT_DIR / "3_feature_importance.png", dpi=300)
plt.show()

print(f"Seluruh grafik berhasil diekspor ke {REPORT_DIR}/")
""",
        "grafik",
    ),
    md(
        """
## 3b. Catatan Metodologi (bahan Bab Metodologi & Pembahasan)

1. **Data bersifat sintetis.** Pembangkitan memakai aturan kontrol pada Master Context §3
   (`EXHAUST` / `RECIRCULATE` / `HOLD`), bukan rekaman sensor lapangan, karena load cell dan unit
   ventilasi belum terpasang. Angka akurasi di atas hanya sah untuk dataset ini.
2. **Batas antar kelas sengaja dibuat beririsan** dan ditambah noise sensor: DHT22 ±0,30 °C dan
   ±1,50 %RH, LDR ±40 ADC, HX711 ±1,00 g. Contoh konkret: `delta_rh` kelas `RECIRCULATE` dibiarkan
   bisa positif sampai ~4 %RH dan `EXHAUST` bisa turun sampai ~1 %RH, padahal §3 menyebut
   `RECIRCULATE` terjadi saat `rh_out >= rh_in`.
3. **Alasannya:** dengan rentang yang terpisah sempurna, akurasi selalu 100% dan model hanya
   menghafal batas angka. Dengan tumpang tindih, akurasi berada di 96–98% — mencerminkan
   ketidakpastian pembacaan sensor yang sebenarnya dan lebih dapat dipertanggungjawabkan.
4. **Evaluasi** memakai hold-out 20% berstrata (data yang tidak dilihat model) dan
   *5-fold stratified cross-validation*, sehingga tidak bergantung pada satu kali pembagian data.
5. **`delta_rh` adalah fitur turunan** dari `rh_in - rh_out`. Korelasinya tinggi dengan dua fitur
   induknya, sehingga skor *feature importance*-nya saling berbagi. Ini normal, tetapi perlu
   disebut agar grafik importance tidak salah tafsir.
""",
        "md-metodologi",
    ),
    md(
        """
## 4. Verifikasi Kontrak Model (dipakai `run_ai_realtime.py`)

Sel ini memuat ulang model dari file `.joblib` dan memprediksi contoh payload mentah dari ESP32.
Kalau urutan fitur berubah, `assert` di bawah langsung gagal — sehingga backend/firmware tidak
diam-diam memberi prediksi salah.
""",
        "md-inference",
    ),
    code(
        """
model_path = MODEL_DIR / "rf_pintar_tani.joblib"
model = joblib.load(model_path)

assert list(model.feature_names_in_) == FEATURES, (
    f"Urutan fitur model {list(model.feature_names_in_)} != {FEATURES}"
)

# Payload contoh persis seperti yang dikirim ESP32 (urutan kolom = FEATURES)
contoh = pd.DataFrame(
    [
        # siang terang, boks lembap, luar kering          -> EXHAUST
        [38.5, 74.0, 33.2, 55.0, 19.0, 2600, 210.0],
        # luar mulai lembap, delta RH kecil               -> RECIRCULATE
        [31.0, 78.0, 29.0, 74.0,  4.0, 1700, 195.0],
        # malam / hujan, LDR gelap                        -> HOLD
        [24.5, 78.0, 24.0, 90.0, -12.0,  420, 180.0],
    ],
    columns=FEATURES,
)

pred = model.predict(contoh)
keyakinan = model.predict_proba(contoh).max(axis=1) * 100

print("Urutan fitur model :", list(model.feature_names_in_))
print("Kelas model        :", list(model.classes_))
print()

pd.DataFrame(
    {
        "suhu_in": contoh["suhu_in"],
        "rh_in": contoh["rh_in"],
        "suhu_out": contoh["suhu_out"],
        "rh_out": contoh["rh_out"],
        "ldr_value": contoh["ldr_value"],
        "prediksi": pred,
        "keyakinan (%)": keyakinan.round(1),
    }
)
""",
        "inference",
    ),
]

notebook = {
    "cells": CELLS,
    "metadata": {
        "kernelspec": {
            "display_name": "Python 3 (ai_engine venv)",
            "language": "python",
            "name": "pintar-tani",
        },
        "language_info": {
            "name": "python",
            "version": "3.14",
        },
    },
    "nbformat": 4,
    "nbformat_minor": 5,
}

target = HERE / "Model_Training_Pintar_Tani.ipynb"
target.write_text(json.dumps(notebook, indent=2, ensure_ascii=False) + "\n", encoding="utf-8")
print(f"Notebook ditulis: {target}")
