<?php

namespace App\Console\Commands;

use App\Models\LabelRanking;
use App\Models\SkenarioRanking;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;

/**
 * Ekspor skenario + label ranking dari database menjadi JSON yang siap dipakai
 * oleh ml-monitoring-gizi/docs/ml2/evaluasi_ndcg.py.
 *
 * Catatan: tabel label_rankings menyimpan LABEL (skor relevansi), bukan
 * ranking keluaran model/baseline. Karena itu:
 *  - ranking_ml2 dapat diisi otomatis oleh skrip Python lewat --fetch-ml2
 *    (payload_ml2 ikut diekspor), atau diisi manual.
 *  - ranking_baseline HARUS disediakan lewat --baseline-file, karena baseline
 *    berasal dari aturan lokal Laravel dan bukan dari label.
 */
class EksporLabelRankingCommand extends Command
{
    protected $signature = 'ml:ekspor-label-ranking
                            {file : Jalur berkas JSON keluaran}
                            {--skenario=* : Batasi ke id skenario tertentu}
                            {--jenis-label= : SINTETIS_AWAL atau SETELAH_VALIDASI_AHLI (default: pilih versi terbaru)}
                            {--baseline-file= : JSON berisi {id_skenario: [id_resep, ...]} untuk ranking baseline}';

    protected $description = 'Ekspor skenario & label ranking dari DB ke JSON untuk evaluasi NDCG@K';

    public function handle(): int
    {
        $tujuan = (string) $this->argument('file');

        $query = SkenarioRanking::query()->with('labels.resep');

        $filter = array_filter((array) $this->option('skenario'));
        if ($filter !== []) {
            $query->whereIn('id', $filter);
        }

        $skenarios = $query->get();

        if ($skenarios->isEmpty()) {
            $this->error('Tidak ada skenario di database. Jalankan impor terlebih dahulu.');

            return self::FAILURE;
        }

        $baseline = [];
        $baselineFile = $this->option('baseline-file');
        if ($baselineFile) {
            if (! File::exists($baselineFile)) {
                $this->error("Berkas baseline tidak ditemukan: {$baselineFile}");

                return self::FAILURE;
            }

            $baseline = json_decode(File::get($baselineFile), true);
            if (! is_array($baseline)) {
                $this->error('Berkas baseline harus JSON objek {id_skenario: [id_resep, ...]}.');

                return self::FAILURE;
            }
        }

        $jenisFilter = $this->option('jenis-label');
        if ($jenisFilter !== null && ! in_array($jenisFilter, SkenarioRanking::jenisLabel(), true)) {
            $this->error('Opsi --jenis-label harus SINTETIS_AWAL atau SETELAH_VALIDASI_AHLI.');

            return self::FAILURE;
        }

        $hasil = [];
        $tanpaBaseline = [];

        foreach ($skenarios as $skenario) {
            $labelTerpilih = $this->pilihLabel($skenario, $jenisFilter);

            if ($labelTerpilih === []) {
                continue;
            }

            $label = [];
            $kandidat = [];

            foreach ($labelTerpilih as $satu) {
                if ($satu->resep === null || $satu->resep->id_resep === null) {
                    continue;
                }

                $idResep = (string) $satu->resep->id_resep;
                $label[$idResep] = (float) $satu->skor_relevansi;
                $kandidat[] = [
                    'id_resep' => $idResep,
                    'peringkat_label' => (int) $satu->peringkat_label,
                ];
            }

            if ($label === []) {
                continue;
            }

            usort($kandidat, fn ($a, $b) => $a['peringkat_label'] <=> $b['peringkat_label']);

            $entri = [
                'id' => (string) $skenario->id,
                'konteks' => [
                    'usia_bulan' => (int) $skenario->usia_bulan,
                    'fokus_gizi' => $skenario->fokus_gizi,
                    'pantangan' => $skenario->pantangan,
                    'bahan_tersedia' => $skenario->bahan_tersedia,
                    'versi_rubrik' => $skenario->versi_rubrik,
                    'is_sintetis' => (bool) $skenario->is_sintetis,
                ],
                'kandidat' => array_column($kandidat, 'id_resep'),
                'label' => $label,
                'payload_ml2' => $this->payloadMl2($skenario),
                'sumber_label' => $this->sumberLabel($labelTerpilih),
            ];

            if (isset($baseline[$skenario->id])) {
                $entri['ranking_baseline'] = array_values((array) $baseline[$skenario->id]);
            } else {
                $tanpaBaseline[] = (string) $skenario->id;
                $entri['ranking_baseline'] = [];
            }

            $hasil[] = $entri;
        }

        if ($hasil === []) {
            $this->error('Tidak ada label yang bisa diekspor.');

            return self::FAILURE;
        }

        $dokumen = [
            '_catatan' => 'Diekspor oleh ml:ekspor-label-ranking. ranking_ml2 dapat diisi lewat --fetch-ml2 pada evaluasi_ndcg.py (payload_ml2 tersedia).',
            'skenario' => $hasil,
        ];

        try {
            File::put($tujuan, json_encode(
                $dokumen,
                JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
            ).PHP_EOL);
        } catch (\Throwable $e) {
            Log::error('Gagal menulis ekspor label ranking', [
                'file' => $tujuan,
                'pesan' => $e->getMessage(),
            ]);

            $this->error("Gagal menulis berkas: {$e->getMessage()}");

            return self::FAILURE;
        }

        $this->info("Ekspor selesai: {$tujuan}");
        $this->line(sprintf('Skenario: %d | total label: %d', count($hasil), array_sum(array_map(
            fn ($s) => count($s['label']),
            $hasil
        ))));

        if ($tanpaBaseline !== []) {
            $this->warn('Skenario tanpa ranking_baseline: '.implode(', ', $tanpaBaseline));
            $this->warn('Lengkapi dengan --baseline-file agar NDCG@K bisa membandingkan baseline.');
        }

        return self::SUCCESS;
    }

    /**
     * Pilih satu label per resep. Bila ada versi SETELAH_VALIDASI_AHLI, versi
     * itu yang dipakai (menggantikan SINTETIS_AWAL untuk resep yang sama).
     *
     * @return list<LabelRanking>
     */
    private function pilihLabel(SkenarioRanking $skenario, ?string $jenisFilter): array
    {
        $labels = $skenario->labels;

        if ($jenisFilter !== null) {
            $labels = $labels->where('jenis_label', $jenisFilter);
        }

        $terpilih = [];

        foreach ($labels as $label) {
            $kunci = (string) $label->resep_id;
            $sekarang = $terpilih[$kunci] ?? null;

            if ($sekarang === null) {
                $terpilih[$kunci] = $label;
                continue;
            }

            $prioritas = fn (LabelRanking $l) => $l->jenis_label === SkenarioRanking::JENIS_LABEL_SETELAH_VALIDASI ? 1 : 0;

            if ($prioritas($label) >= $prioritas($sekarang)) {
                $terpilih[$kunci] = $label;
            }
        }

        return array_values($terpilih);
    }

    /**
     * @param  list<LabelRanking>  $labels
     */
    private function sumberLabel(array $labels): string
    {
        foreach ($labels as $label) {
            if ($label->jenis_label === SkenarioRanking::JENIS_LABEL_SETELAH_VALIDASI) {
                return SkenarioRanking::JENIS_LABEL_SETELAH_VALIDASI;
            }
        }

        return SkenarioRanking::JENIS_LABEL_SINTETIS_AWAL;
    }

    /**
     * Bangun payload ML2 minimal dari konteks skenario agar skrip NDCG bisa
     * memanggil API dengan --fetch-ml2.
     *
     * @return array<string, mixed>
     */
    private function payloadMl2(SkenarioRanking $skenario): array
    {
        $zat = array_values(array_filter(array_map(
            fn ($z) => trim((string) $z),
            explode(';', (string) $skenario->fokus_gizi)
        )));

        if ($zat === []) {
            $zat = ['protein', 'zat_besi'];
        }

        $bobot = array_fill_keys($zat, round(1 / count($zat), 6));

        $bahan = array_values(array_filter(array_map(
            fn ($b) => trim((string) $b),
            explode(';', (string) $skenario->bahan_tersedia)
        )));

        $payload = [
            'prioritas_gizi' => $bobot,
            'top_n' => 50,
        ];

        if ($bahan !== []) {
            $payload['bahan_tersedia'] = $bahan;
            $payload['mode_bahan'] = 'sebagian';
        }

        return $payload;
    }
}
