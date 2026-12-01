#!/usr/bin/env python3
# -*- coding: utf-8 -*-
"""Evaluasi ranking ML #2 terhadap baseline menggunakan NDCG@K.

SKPL-ML2-08 & UT-36 meminta: "Laporan NDCG@K model vs baseline; tanpa klaim
keunggulan hanya karena meniru label sintetis."

Skrip ini HANYA untuk evaluasi/reproduksi metrik ranking. Tidak dipakai saat
inferensi/API dan tidak mengubah artefak ML2.

Input: satu berkas JSON berisi daftar skenario. Tiap skenario memuat:
  - id             : identitas skenario (wajib)
  - kandidat       : daftar id_resep yang dievaluasi (opsional; default = gabungan ranking + label)
  - label          : dict {id_resep: skor relevansi 0..3}   (wajib)
  - ranking_ml2    : daftar id_resep urutan output ML2      (wajib, atau isi via --fetch-ml2)
  - ranking_baseline : daftar id_resep urutan baseline       (opsional; kosong = tanpa baseline)
  - konteks        : apa pun untuk jejak (opsional, tidak dipakai perhitungan)

Pemakaian:
    python docs/ml2/evaluasi_ndcg.py docs/ml2/contoh_ndcg.json
    python docs/ml2/evaluasi_ndcg.py berkas.json --k 5 --csv hasil.csv

Catatan penting:
- NDCG hanya mengukur KECOCOKAN urutan terhadap label; tidak mengukur gizi
  anak atau kecukupan gizi. Skor tinggi ≠ menu lebih baik untuk anak.
- Jika label berasal dari rubrik/aturan yang sama dengan yang dipakai model,
  NDCG tinggi adalah SIRKULAR. Pernyataan klaim keunggulan harus menyebut
  asal label (SKPL-ML2-09).
- Tidak ada label relevansi → NDCG tidak bisa dihitung (bukan 0).
"""
from __future__ import annotations

import argparse
import csv
import json
import math
import statistics
import sys
import urllib.error
import urllib.request
from pathlib import Path
from typing import Any, Dict, List, Optional

KELAS_LABEL = "skor relevansi 0..3"
K_DEFAULT = 5


# ------------------------------------------------------------------ metrik
def dcg_at_k(rels: List[float], k: int) -> float:
    """DCG@K = Σ (2^rel − 1) / log2(posisi + 1) untuk posisi 1..K."""
    total = 0.0
    for i, rel in enumerate(rels[:k], start=1):
        total += (2 ** float(rel) - 1) / math.log2(i + 1)
    return total


def ndcg_at_k(ranking: List[str], relevansi: Dict[str, float], k: int,
              kandidat: Optional[List[str]] = None) -> Optional[float]:
    """NDCG@K untuk satu daftar urutan.

    Mengembalikan None bila daftar kosong atau tidak ada item relevan sama
    sekali (NDCG tak terdefinisi), agar tidak dilaporkan sebagai 0 yang
    menyesatkan.
    """
    if not ranking:
        return None

    rels = [float(relevansi.get(item, 0)) for item in ranking[:k]]
    dcg = dcg_at_k(rels, k)

    daftar = kandidat if kandidat else sorted(set(ranking) | set(relevansi))
    ideal_rels = sorted((float(relevansi.get(item, 0)) for item in daftar), reverse=True)
    idcg = dcg_at_k(ideal_rels, k)

    if idcg == 0.0:
        return None
    return dcg / idcg


def rata_k(list_ndcg: List[Optional[float]]) -> Optional[float]:
    nilai = [v for v in list_ndcg if v is not None]
    if not nilai:
        return None
    return statistics.fmean(nilai)


# ------------------------------------------------------------- pemanggilan
def ambil_ranking_ml2(base_url: str, payload: Dict[str, Any],
                      timeout: float = 10.0) -> List[str]:
    """Opsional: ambil ranking ML2 langsung dari API layanan (butuh layanan hidup)."""
    body = json.dumps(payload).encode("utf-8")
    url = base_url.rstrip("/") + "/ml2/rekomendasi"
    req = urllib.request.Request(url, data=body, headers={"Content-Type": "application/json"}, method="POST")
    with urllib.request.urlopen(req, timeout=timeout) as resp:
        data = json.loads(resp.read().decode("utf-8"))
    return [item["id_resep"] for item in data.get("hasil", [])]


# ----------------------------------------------------------------- laporan
def muat_berkas(path: Path) -> List[Dict[str, Any]]:
    data = json.loads(path.read_text(encoding="utf-8"))
    if isinstance(data, dict):
        data = data.get("skenario") or data.get("scenarios") or []
    if not isinstance(data, list):
        sys.exit("Struktur JSON harus list skenario, atau objek dengan kunci 'skenario'.")
    return data


def siapkan_skenario(sken: Dict[str, Any], ml2_url: Optional[str]) -> Dict[str, Any]:
    sid = str(sken.get("id") or "?")
    if "label" not in sken or not sken["label"]:
        sys.exit(f"Skenario {sid}: tidak ada 'label'. Label relevansi wajib untuk NDCG.")
    if "ranking_baseline" not in sken:
        sken["ranking_baseline"] = []
    if "ranking_ml2" not in sken:
        if not ml2_url:
            sys.exit(f"Skenario {sid}: tidak ada 'ranking_ml2'. Sediakan di JSON atau pakai --fetch-ml2 URL.")
        payload = sken.get("payload_ml2")
        if not payload:
            sys.exit(f"Skenario {sid}: butuh 'payload_ml2' bila ranking diambil via --fetch-ml2.")
        sken["ranking_ml2"] = ambil_ranking_ml2(ml2_url, payload)
    return sken


def tulis_csv(path: Path, baris: List[Dict[str, Any]]) -> None:
    with path.open("w", newline="", encoding="utf-8") as fh:
        writer = csv.DictWriter(fh, fieldnames=list(baris[0].keys()))
        writer.writeheader()
        writer.writerows(baris)


def main() -> None:
    ap = argparse.ArgumentParser(description=__doc__, formatter_class=argparse.RawTextHelpFormatter)
    ap.add_argument("berkas", type=Path, help="Berkas JSON skenario + label + ranking")
    ap.add_argument("--k", type=int, nargs="+", default=[K_DEFAULT],
                    help=f"Nilai K (default {K_DEFAULT}); boleh lebih dari satu")
    ap.add_argument("--fetch-ml2", metavar="URL", default=None,
                    help="Ambil ranking_ml2 dari API ML2 bila tidak ada di JSON (mis. http://127.0.0.1:8001)")
    ap.add_argument("--csv", type=Path, default=None, help="Tulis ringkasan ke CSV")
    args = ap.parse_args()

    if not args.berkas.exists():
        sys.exit(f"Berkas tidak ditemukan: {args.berkas}")

    skenario = [siapkan_skenario(s, args.fetch_ml2) for s in muat_berkas(args.berkas)]
    if not skenario:
        sys.exit("Tidak ada skenario dalam berkas.")

    k_list = sorted(set(args.k))
    baris_csv: List[Dict[str, Any]] = []

    print(f"Berkas skenario : {args.berkas}")
    print(f"Jumlah skenario : {len(skenario)}")
    print(f"Nilai K         : {', '.join(str(k) for k in k_list)}")
    print()

    # ---- per skenario, per K
    for k in k_list:
        ml2_list: List[Optional[float]] = []
        bl_list: List[Optional[float]] = []
        menang = kalah = seri = tidak_terdefinisi = tanpa_baseline = 0

        print(f"=== NDCG@{k} per skenario ===")
        for s in skenario:
            kandidat = s.get("kandidat")
            n_ml2 = ndcg_at_k(s["ranking_ml2"], s["label"], k, kandidat)
            n_bl = ndcg_at_k(s["ranking_baseline"], s["label"], k, kandidat)
            ml2_list.append(n_ml2)
            bl_list.append(n_bl)

            if n_ml2 is None:
                tidak_terdefinisi += 1
                status = "NDCG ML2 tak terdefinisi (tidak ada item relevan)"
            elif n_bl is None:
                tanpa_baseline += 1
                status = "Baseline tidak tersedia (NDCG ML2 saja)"
            elif n_ml2 > n_bl + 1e-9:
                menang += 1
                status = "ML2 lebih baik"
            elif n_bl > n_ml2 + 1e-9:
                kalah += 1
                status = "Baseline lebih baik"
            else:
                seri += 1
                status = "Seri"

            fmt = lambda v: f"{v:.4f}" if v is not None else "None"
            print(f"  {s['id']:<12} ML2={fmt(n_ml2)}  baseline={fmt(n_bl)}  -> {status}")

            baris_csv.append({
                "k": k, "skenario": s["id"], "ndcg_ml2": n_ml2,
                "ndcg_baseline": n_bl, "selisih": (None if n_ml2 is None or n_bl is None else n_ml2 - n_bl),
                "status": status,
            })

        r_ml2 = rata_k(ml2_list)
        r_bl = rata_k(bl_list)
        print()
        print(f"=== Ringkasan NDCG@{k} ===")
        print(f"  Rata-rata ML2     : {r_ml2:.4f}" if r_ml2 is not None else "  Rata-rata ML2     : None")
        print(f"  Rata-rata baseline: {r_bl:.4f}" if r_bl is not None else "  Rata-rata baseline: None")
        if r_ml2 is not None and r_bl is not None:
            print(f"  Selisih rata-rata : {r_ml2 - r_bl:+.4f}")
        print(f"  Menang / Seri / Kalah : {menang} / {seri} / {kalah}   (tak terdefinisi: {tidak_terdefinisi}, tanpa baseline: {tanpa_baseline})")
        print()

    print("=== Catatan interpretasi (WAJIB dibaca) ===")
    print("1. NDCG mengukur kecocokan urutan terhadap label; bukan kecukupan gizi anak.")
    print("2. Jika label berasal dari rubrik/aturan yang sama dengan model, selisih NDCG")
    print("   bersifat sirkular dan TIDAK boleh dipakai klaim keunggulan (SKPL-ML2-09).")
    print("3. Sebutkan sumber label pada laporan: SINTETIS_AWAL / SETELAH_VALIDASI_AHLI.")
    print("4. Untuk klaim 'lebih baik', laporkan jumlah skenario, kisaran, dan uji signifikansi.")

    if args.csv:
        tulis_csv(args.csv, baris_csv)
        print(f"\nCSV ringkasan ditulis ke: {args.csv}")


if __name__ == "__main__":
    main()
