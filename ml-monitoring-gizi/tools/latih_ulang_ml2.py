"""Latih ulang pipeline ML2 dengan scikit-learn target agar kompatibel dengan runtime.

Jalankan dari root paket:
    python tools/latih_ulang_ml2.py

Script ini hanya melatih ulang pipeline pada dataset asli 1.0.0
(`docs/ml2/dataset_dengan_cluster.csv`). Label cluster TIDAK dihitung ulang pada
basis TKPI 1.1.0; status `USANG_DATA_LAMA` tetap berlaku. Artefak lama tidak
diganti sebelum artefak baru lolos validasi.
"""
from __future__ import annotations

import json
import os
import shutil
import sys
import tempfile
import warnings
from pathlib import Path

import joblib
import numpy as np
import pandas as pd
from sklearn.cluster import KMeans
from sklearn.exceptions import InconsistentVersionWarning
from sklearn.pipeline import Pipeline
from sklearn.preprocessing import FunctionTransformer, StandardScaler

ROOT = Path(__file__).resolve().parents[1]
MODEL_DIR = ROOT / "app" / "ml2" / "model"
DATASET = ROOT / "docs" / "ml2" / "dataset_dengan_cluster.csv"
CONFIG = MODEL_DIR / "config_model.json"
REQUIREMENTS = ROOT / "requirements.txt"
PIPE_NAME = "kmeans_pipeline.joblib"
PREP_NAME = "preprocessing.joblib"


def _gagal(pesan: str) -> int:
    print(f"ABORT: {pesan}")
    return 1


def target_scikit_learn() -> str:
    for baris in REQUIREMENTS.read_text(encoding="utf-8").splitlines():
        baris = baris.split("#", 1)[0].strip()
        if baris.startswith("scikit-learn=="):
            return baris.split("==", 1)[1].strip()
    raise RuntimeError("Pin `scikit-learn==...` tidak ditemukan di requirements.txt")


def bangun_pipeline(cfg: dict) -> Pipeline:
    k = cfg["kmeans"]
    return Pipeline([
        ("log1p", FunctionTransformer(
            func=np.log1p,
            feature_names_out="one-to-one",
            validate=False,
            check_inverse=True,
            accept_sparse=False,
        )),
        ("scaler", StandardScaler()),
        ("kmeans", KMeans(
            n_clusters=int(k["n_clusters"]),
            n_init=int(k["n_init"]),
            random_state=int(k["random_state"]),
            algorithm="lloyd",
            copy_x=True,
            init="k-means++",
            max_iter=300,
            tol=1e-4,
            verbose=0,
        )),
    ])


def muat_dengan_catatan(path: Path):
    with warnings.catch_warnings(record=True) as caught:
        warnings.simplefilter("always")
        obj = joblib.load(path)
    return obj, caught


def ada_warning_versi(caught) -> list:
    return [w for w in caught if issubclass(w.category, InconsistentVersionWarning)]


def main() -> int:
    import sklearn

    target = target_scikit_learn()

    if sklearn.__version__ != target:
        return _gagal(
            f"scikit-learn terpasang {sklearn.__version__}, target requirements {target}. "
            "Aktifkan environment yang benar sebelum melatih ulang."
        )

    cfg = json.loads(CONFIG.read_text(encoding="utf-8"))
    fitur = cfg["fitur_clustering_kolom"]
    dataset = pd.read_csv(DATASET)

    if len(dataset) != int(cfg["sumber_data"]["jumlah_resep"]):
        return _gagal(
            f"Jumlah baris dataset {len(dataset)} != config {cfg['sumber_data']['jumlah_resep']}."
        )

    hilang = dataset[fitur].isna().sum()
    if hilang.any():
        return _gagal(f"Dataset latih memiliki nilai kosong pada fitur: {hilang[hilang > 0].to_dict()}")
    if dataset["cluster"].isna().any():
        return _gagal("Dataset latih memiliki label cluster kosong.")

    X = dataset[fitur]
    label_dataset = dataset["cluster"].to_numpy()

    pipe_lama, catatan_pipe_lama = muat_dengan_catatan(MODEL_DIR / PIPE_NAME)
    prep_lama, catatan_prep_lama = muat_dengan_catatan(MODEL_DIR / PREP_NAME)
    print(f"Artefak lama dimuat dengan {len(catatan_pipe_lama) + len(catatan_prep_lama)} peringatan.")

    pred_lama = pipe_lama.predict(X)
    if not np.array_equal(pred_lama, label_dataset):
        return _gagal("Prediksi artefak lama tidak identik dengan label dataset; baseline tidak aman.")

    pipe_baru = bangun_pipeline(cfg)
    with warnings.catch_warnings(record=True) as catatan_fit:
        warnings.simplefilter("always")
        pipe_baru.fit(X)

    for w in catatan_fit:
        print(f"Peringatan saat fit: {w.category.__name__}: {w.message}")
    if ada_warning_versi(catatan_fit):
        return _gagal("Proses fit menghasilkan InconsistentVersionWarning.")

    pred_baru = pipe_baru.predict(X)
    if not np.array_equal(pred_baru, label_dataset):
        return _gagal("Prediksi pipeline baru tidak identik dengan label dataset.")
    if not np.array_equal(pred_baru, pred_lama):
        return _gagal("Prediksi pipeline baru tidak identik dengan prediksi artefak lama.")

    kmeans_lama = pipe_lama.named_steps["kmeans"]
    kmeans_baru = pipe_baru.named_steps["kmeans"]
    scaler_lama = pipe_lama.named_steps["scaler"]
    scaler_baru = pipe_baru.named_steps["scaler"]
    if not np.allclose(kmeans_baru.cluster_centers_, kmeans_lama.cluster_centers_, rtol=0, atol=1e-9):
        return _gagal("Cluster center pipeline baru berbeda dari artefak lama.")
    if not np.allclose(scaler_baru.mean_, scaler_lama.mean_, rtol=0, atol=1e-9):
        return _gagal("Scaler mean pipeline baru berbeda dari artefak lama.")
    if not np.allclose(scaler_baru.scale_, scaler_lama.scale_, rtol=0, atol=1e-9):
        return _gagal("Scaler scale pipeline baru berbeda dari artefak lama.")

    prep_baru = pipe_baru[:-1]
    if not np.allclose(prep_baru.transform(X), prep_lama.transform(X), rtol=0, atol=1e-9):
        return _gagal("Output preprocessing baru berbeda dari artefak lama.")

    tmp_pipe = MODEL_DIR / f".{PIPE_NAME}.new"
    tmp_prep = MODEL_DIR / f".{PREP_NAME}.new"
    backup_dir = Path(tempfile.mkdtemp(prefix="ml2_retrain_backup_"))

    try:
        joblib.dump(pipe_baru, tmp_pipe)
        joblib.dump(prep_baru, tmp_prep)

        pipe_uji, catatan_pipe_uji = muat_dengan_catatan(tmp_pipe)
        prep_uji, catatan_prep_uji = muat_dengan_catatan(tmp_prep)
        if ada_warning_versi(catatan_pipe_uji) or ada_warning_versi(catatan_prep_uji):
            return _gagal("Artefak baru masih menghasilkan InconsistentVersionWarning saat dimuat.")
        if not np.array_equal(pipe_uji.predict(X), label_dataset):
            return _gagal("Artefak baru yang dimuat ulang tidak mereproduksi label dataset.")
        if not np.allclose(prep_uji.transform(X), prep_baru.transform(X), rtol=0, atol=1e-9):
            return _gagal("Artefak preprocessing baru tidak konsisten setelah dimuat ulang.")

        shutil.copy2(MODEL_DIR / PIPE_NAME, backup_dir / PIPE_NAME)
        shutil.copy2(MODEL_DIR / PREP_NAME, backup_dir / PREP_NAME)

        diganti: list[str] = []
        try:
            os.replace(tmp_pipe, MODEL_DIR / PIPE_NAME)
            diganti.append(PIPE_NAME)
            os.replace(tmp_prep, MODEL_DIR / PREP_NAME)
            diganti.append(PREP_NAME)
        except Exception:
            for nama in diganti:
                shutil.copy2(backup_dir / nama, MODEL_DIR / nama)
            raise
    except Exception as e:
        return _gagal(f"Penggantian artefak dibatalkan: {type(e).__name__}: {e}")
    finally:
        for p in (tmp_pipe, tmp_prep):
            if p.exists():
                p.unlink()
        shutil.rmtree(backup_dir, ignore_errors=True)

    jumlah = np.bincount(pred_baru, minlength=int(cfg["kmeans"]["n_clusters"]))
    print(f"scikit-learn: {sklearn.__version__}")
    print(f"Dataset: {DATASET.relative_to(ROOT)} ({len(dataset)} resep)")
    print(f"Label cluster: {jumlah.tolist()}")
    print(f"Artefak diganti: {MODEL_DIR.relative_to(ROOT)}/{PIPE_NAME}, {PREP_NAME}")
    print("Validasi: prediksi identik dengan dataset dan artefak lama; tanpa InconsistentVersionWarning.")
    print("Catatan: label tetap USANG_DATA_LAMA untuk basis TKPI 1.1.0.")
    return 0


if __name__ == "__main__":
    sys.exit(main())
