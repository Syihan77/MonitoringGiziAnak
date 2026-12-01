"""Reproduksi evaluasi ML #1 terhadap aturan acuan v0-provisional.

Skrip ini HANYA untuk evaluasi/reproduksi metrik yang dilaporkan di README dan
metadata.json (akurasi 0,914; recall High Risk 0,505-0,641). Tidak dipakai saat
inferensi/API dan tidak mengubah model.joblib.

Pemakaian:
    python docs/ml1/evaluasi_ml1.py /path/ke/anak_pra_bersih.csv

Kolom CSV yang diperlukan (sama seperti build_model_asli.py / notebook asli):
    id_anak, bulan_ukur, jk, usia_bulan, bb_kg, tb_cm

Catatan penting:
- Data latih TIDAK disertakan dalam paket karena berisi data anak. Anda harus
  meminta file CSV-nya dari tim ML.
- Evaluasi asli memakai GroupKFold(n_splits=5) per id_anak dengan
  cross_val_predict, BUKAN hold-out terpisah.
- Angka CV bisa sedikit berbeda antar eksekusi (versi library / penugasan
  fold). Kisaran yang dilaporkan: akurasi 0,914; recall High Risk 0,505-0,641.
"""
from __future__ import annotations

import argparse
import sys
from pathlib import Path

import numpy as np
import pandas as pd
import sklearn
from sklearn.ensemble import RandomForestClassifier
from sklearn.metrics import accuracy_score, classification_report, f1_score, precision_score, recall_score
from sklearn.model_selection import GroupKFold, cross_val_predict

try:
    import pygrowup
except ImportError:
    sys.exit(
        "pygrowup tidak terpasang. Install dengan: "
        "pip install --upgrade pip setuptools wheel six && "
        "pip install --no-build-isolation pygrowup==0.8.2"
    )

# Konstanta disamakan persis dengan build_model_asli.py dan inference.py.
AMBANG = {"high_risk": -3.0, "at_risk": -2.0}
BATAS_PLAUSIBEL = {"waz": (-6, 5), "haz": (-6, 6), "whz": (-5, 5)}
USIA_MIN, USIA_MAX = 12, 59
SEED = 42
FITUR = ["usia_bulan", "jk_num", "bb_kg", "tb_cm"]
KELAS = ["Normal", "At Risk", "High Risk"]
KOLOM_DIBUTUHKAN = ["id_anak", "bulan_ukur", "jk", "usia_bulan", "bb_kg", "tb_cm"]


def kategori_acuan(waz: float, haz: float, whz: float) -> int:
    """0=Normal, 1=At Risk, 2=High Risk - identik dengan inference.kategori_acuan."""
    terburuk = min(waz, haz, whz)
    if terburuk < AMBANG["high_risk"]:
        return 2
    if terburuk < AMBANG["at_risk"]:
        return 1
    return 0


def siapkan_data(csv_path: Path) -> tuple[pd.DataFrame, int]:
    """Bersihkan data persis seperti build_model_asli.py (baris 59-80)."""
    df = pd.read_csv(csv_path)
    missing = [k for k in KOLOM_DIBUTUHKAN if k not in df.columns]
    if missing:
        sys.exit(f"Kolom CSV kurang: {missing}. Dibutuhkan: {KOLOM_DIBUTUHKAN}")

    n_awal = len(df)
    calc = pygrowup.Calculator(
        adjust_height_data=False,
        adjust_weight_scores=False,
        include_cdc=False,
        log_level="CRITICAL",
    )

    def hitung(r):
        sx = "M" if r.jk == "L" else "F"
        u = str(int(r.usia_bulan))
        return pd.Series({
            "waz": _z(calc.wfa, str(r.bb_kg), u, sx),
            "haz": _z(calc.lhfa, str(r.tb_cm), u, sx),
            "whz": _z(calc.wfh, str(r.bb_kg), u, sx, str(r.tb_cm)),
        })

    df = pd.concat([df, df.apply(hitung, axis=1)], axis=1)
    tak_terhitung = df[["waz", "haz", "whz"]].isna().any(axis=1)
    implausibel = pd.Series(False, index=df.index)
    for k, (lo, hi) in BATAS_PLAUSIBEL.items():
        implausibel |= (df[k] < lo) | (df[k] > hi)
    df = df[~(tak_terhitung | implausibel)].copy()
    # Catatan: build_model_asli.py tidak memfilter usia lagi di sini (CSV sumber
    # diasumsikan sudah 12-59 bulan). Pemeriksaan di bawah hanya memberi peringatan.
    if (df.usia_bulan < USIA_MIN).any() or (df.usia_bulan > USIA_MAX).any():
        print(f"PERINGATAN: ada baris di luar usia {USIA_MIN}-{USIA_MAX} bulan; "
              "build_model_asli.py tidak membuangnya (cakupan SKPL 12-59).", file=sys.stderr)
    df["jk_num"] = (df.jk == "L").astype(int)
    df["y"] = [
        kategori_acuan(w, h, z)
        for w, h, z in zip(df.waz, df.haz, df.whz)
    ]
    df = df.sort_values(["id_anak", "bulan_ukur"]).reset_index(drop=True)
    return df, n_awal


def _z(fn, *args) -> float:
    try:
        return float(fn(*args))
    except Exception:
        return float("nan")


def evaluasi(df: pd.DataFrame) -> dict:
    """GroupKFold 5-fold per anak - sama dengan notebook asli."""
    X = df[FITUR].values
    y = df.y.values
    groups = df.id_anak.values
    cv = GroupKFold(n_splits=5)
    model = RandomForestClassifier(
        300, class_weight="balanced", random_state=SEED, n_jobs=-1
    )
    y_pred = cross_val_predict(model, X, y, groups=groups, cv=cv)

    return {
        "akurasi": round(float(accuracy_score(y, y_pred)), 3),
        "macro_F1": round(float(f1_score(y, y_pred, average="macro")), 3),
        "recall_AtRisk": round(float(recall_score(y, y_pred, labels=[1], average="macro")), 3),
        "recall_HighRisk": round(float(recall_score(y, y_pred, labels=[2], average="macro")), 3),
        "presisi_HighRisk": round(float(precision_score(y, y_pred, labels=[2], average="macro")), 3),
    }


def main() -> None:
    ap = argparse.ArgumentParser(description=__doc__, formatter_class=argparse.RawTextHelpFormatter)
    ap.add_argument("csv", type=Path, help="Path ke anak_pra_bersih.csv")
    args = ap.parse_args()

    if not args.csv.exists():
        sys.exit(f"File tidak ditemukan: {args.csv}")

    df, n_awal = siapkan_data(args.csv)
    dist = df.y.value_counts().sort_index()
    print(f"Baris input : {n_awal}")
    print(f"Baris dipakai: {len(df)}")
    print(f"Jumlah anak  : {df.id_anak.nunique()}")
    print("Distribusi  :", {KELAS[k]: int(v) for k, v in dist.items()})
    print(f"Lingkungan  : python {sys.version.split()[0]}, scikit-learn {sklearn.__version__}")
    print()

    hasil = evaluasi(df)
    print("=== Evaluasi GroupKFold(5) per id_anak (fitur mentah, label = aturan acuan) ===")
    for k, v in hasil.items():
        print(f"  {k:20s}: {v}")

    print()
    print("=== Bandingkan dengan angka di README / metadata.json ===")
    print("  akurasi          : 0.914")
    print("  recall High Risk : 0.505 (notebook) s.d. 0.641 (eksekusi ulang)")
    print()
    print("=== classification_report (tambahan, bukan angka acuan) ===")
    X = df[FITUR].values
    y_pred = cross_val_predict(
        RandomForestClassifier(300, class_weight="balanced", random_state=SEED, n_jobs=-1),
        X, df.y.values, groups=df.id_anak.values, cv=GroupKFold(n_splits=5),
    )
    print(classification_report(df.y.values, y_pred, labels=[0, 1, 2], target_names=KELAS, zero_division=0))


if __name__ == "__main__":
    main()
