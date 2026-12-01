<?php

namespace App\Services;

use App\Models\LabelRanking;
use App\Models\Resep;
use App\Models\SkenarioRanking;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Impor skenario + label ranking ML #2 ke tabel dataset ML
 * (skenario_rankings & label_rankings).
 *
 * File CSV wajib (header) — satu baris = satu label, skenario diulang:
 * id_skenario,usia_bulan,fokus_gizi,pantangan,bahan_tersedia,versi_rubrik,
 * is_sintetis,id_resep,skor_gizi_umum,skor_relevansi,peringkat_label,
 * alasan_skor,status_validasi,catatan_ahli,label_sebelumnya_id
 */
class LabelRankingImportService
{
    private const KOLUM_WAJIB = [
        'id_skenario',
        'usia_bulan',
        'fokus_gizi',
        'pantangan',
        'bahan_tersedia',
        'versi_rubrik',
        'is_sintetis',
        'id_resep',
        'skor_gizi_umum',
        'skor_relevansi',
        'peringkat_label',
        'alasan_skor',
        'status_validasi',
    ];

    public function import(string $path, bool $dryRun = false): array
    {
        $handle = fopen($path, 'r');
        if ($handle === false) {
            throw new RuntimeException("Berkas CSV tidak dapat dibaca: {$path}");
        }

        $header = fgetcsv($handle, 0, ',', '"', '');
        if ($header === false) {
            fclose($handle);

            throw new RuntimeException('Header CSV tidak dapat dibaca.');
        }

        $header = array_map(fn ($nama) => trim((string) $nama), $header);
        $header[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string) $header[0]);
        $kurang = array_values(array_diff(self::KOLUM_WAJIB, $header));

        if ($kurang !== []) {
            fclose($handle);

            throw new RuntimeException('Kolom wajib tidak ditemukan: '.implode(', ', $kurang));
        }

        $skenarios = [];
        $jumlahBaris = 0;
        $errorBaris = [];

        while (($row = fgetcsv($handle, 0, ',', '"', '')) !== false) {
            $row = array_pad($row, count($header), null);
            $data = array_combine($header, $row);
            if ($data === false) {
                continue;
            }

            $jumlahBaris++;
            $idSkenario = trim((string) ($data['id_skenario'] ?? ''));

            if ($idSkenario === '') {
                $errorBaris[] = [
                    'baris' => $jumlahBaris,
                    'pesan' => 'dilewati: id_skenario kosong',
                ];
                continue;
            }

            $skenarios[$idSkenario] = $skenarios[$idSkenario] ?? [
                'id' => $idSkenario,
                'usia_bulan' => 0,
                'fokus_gizi' => null,
                'pantangan' => null,
                'bahan_tersedia' => null,
                'versi_rubrik' => '',
                'is_sintetis' => true,
                'label' => [],
            ];

            $skenario = &$skenarios[$idSkenario];
            $skenario['usia_bulan'] = (int) ($data['usia_bulan'] ?? 0);
            $skenario['fokus_gizi'] = $this->teks($data['fokus_gizi'] ?? null);
            $skenario['pantangan'] = $this->teks($data['pantangan'] ?? null);
            $skenario['bahan_tersedia'] = $this->teks($data['bahan_tersedia'] ?? null);
            $skenario['versi_rubrik'] = trim((string) ($data['versi_rubrik'] ?? ''));
            $skenario['is_sintetis'] = $this->boolean($data['is_sintetis'] ?? null, true);

            $skenario['label'][] = [
                'id_resep' => trim((string) ($data['id_resep'] ?? '')),
                'skor_gizi_umum' => $this->angka($data['skor_gizi_umum'] ?? null),
                'skor_relevansi' => $this->angka($data['skor_relevansi'] ?? null),
                'peringkat_label' => (int) ($data['peringkat_label'] ?? 0),
                'alasan_skor' => trim((string) ($data['alasan_skor'] ?? '')),
                'status_validasi' => trim((string) ($data['status_validasi'] ?? '')),
                'catatan_ahli' => $this->teks($data['catatan_ahli'] ?? null),
                'label_sebelumnya_id' => $this->teks($data['label_sebelumnya_id'] ?? null),
            ];
            unset($skenario);
        }

        fclose($handle);

        if ($dryRun) {
            $jumlahSkenario = count($skenarios);
            $jumlahLabel = array_sum(array_map(fn ($s) => count($s['label']), array_values($skenarios)));

            return [
                'path' => $path,
                'jumlah_baris' => $jumlahBaris,
                'jumlah_skenario' => $jumlahSkenario,
                'jumlah_label' => $jumlahLabel,
                'skenario_akan_dibuat' => $jumlahSkenario,
                'label_akan_dibuat' => $jumlahLabel,
                'jumlah_gagal' => 0,
                'error' => $errorBaris,
                'dry_run' => true,
            ];
        }

        $dibuat = $diperbarui = $gagal = 0;
        $labelDibuat = $labelDiperbarui = 0;

        DB::transaction(function () use (&$skenarios, &$dibuat, &$diperbarui, &$gagal, &$labelDibuat, &$labelDiperbarui) {
            foreach ($skenarios as $id => $skenario) {
                if ($skenario['label'] === []) {
                    continue;
                }

                $skenarioModel = SkenarioRanking::query()->where('id', $id)->first();

                if ($skenarioModel === null) {
                    $skenarioModel = SkenarioRanking::create([
                        'id' => $id,
                        'usia_bulan' => $skenario['usia_bulan'],
                        'fokus_gizi' => $skenario['fokus_gizi'],
                        'pantangan' => $skenario['pantangan'],
                        'bahan_tersedia' => $skenario['bahan_tersedia'],
                        'is_sintetis' => $skenario['is_sintetis'],
                        'versi_rubrik' => $skenario['versi_rubrik'],
                    ]);
                    $dibuat++;
                } else {
                    $diperbarui++;
                    $skenarioModel->update([
                        'usia_bulan' => $skenario['usia_bulan'],
                        'fokus_gizi' => $skenario['fokus_gizi'],
                        'pantangan' => $skenario['pantangan'],
                        'bahan_tersedia' => $skenario['bahan_tersedia'],
                        'is_sintetis' => $skenario['is_sintetis'],
                        'versi_rubrik' => $skenario['versi_rubrik'],
                    ]);
                }

                foreach ($skenario['label'] as $label) {
                    $hasil = $this->simpanLabel($skenarioModel, $label);

                    if ($hasil === 'created') {
                        $labelDibuat++;
                    } elseif ($hasil === 'updated') {
                        $labelDiperbarui++;
                    } else {
                        $gagal++;
                    }
                }
            }
        });

        return [
            'path' => $path,
            'jumlah_baris' => $jumlahBaris,
            'jumlah_skenario' => count($skenarios),
            'jumlah_label' => array_sum(array_map(fn ($s) => count($s['label']), array_values($skenarios))),
            'skenario_dibuat' => $dibuat,
            'skenario_diperbarui' => $diperbarui,
            'label_dibuat' => $labelDibuat,
            'label_diperbarui' => $labelDiperbarui,
            'jumlah_gagal' => $gagal,
            'error' => $errorBaris,
            'dry_run' => false,
        ];
    }

    /**
     * Simpan/perbarui satu label. Mengembalikan 'created' | 'updated' | false.
     */
    private function simpanLabel(SkenarioRanking $skenario, array $label): string|bool
    {
        if ($label['id_resep'] === '') {
            return false;
        }

        $resep = Resep::query()->where('id_resep', $label['id_resep'])->first();

        if ($resep === null) {
            return false;
        }

        if (! in_array($label['status_validasi'], SkenarioRanking::statusesValidasi(), true)) {
            return false;
        }

        if ($label['alasan_skor'] === '') {
            return false;
        }

        if ($label['skor_relevansi'] === null || $label['peringkat_label'] < 1) {
            return false;
        }

        if ($label['label_sebelumnya_id'] !== null) {
            $ditemukan = LabelRanking::query()->where('id', $label['label_sebelumnya_id'])->exists();
            if (! $ditemukan) {
                return false;
            }
        }

        $jenisLabel = $label['label_sebelumnya_id'] !== null
            ? SkenarioRanking::JENIS_LABEL_SETELAH_VALIDASI
            : SkenarioRanking::JENIS_LABEL_SINTETIS_AWAL;

        $key = [
            'skenario_id' => $skenario->id,
            'resep_id' => $resep->id,
            'jenis_label' => $jenisLabel,
        ];

        $data = [
            'skor_gizi_umum' => $label['skor_gizi_umum'],
            'skor_relevansi' => $label['skor_relevansi'],
            'peringkat_label' => $label['peringkat_label'],
            'alasan_skor' => $label['alasan_skor'],
            'status_validasi' => $label['status_validasi'],
            'catatan_ahli' => $label['catatan_ahli'],
            'label_sebelumnya_id' => $label['label_sebelumnya_id'],
            'jenis_label' => $jenisLabel,
        ];

        $baris = LabelRanking::updateOrCreate($key, $data);

        return $baris->wasRecentlyCreated ? 'created' : 'updated';
    }

    private function teks(mixed $nilai): ?string
    {
        if ($nilai === null) {
            return null;
        }

        $teks = trim((string) $nilai);

        return $teks === '' ? null : $teks;
    }

    private function angka(mixed $nilai): ?float
    {
        if ($nilai === null) {
            return null;
        }

        $teks = trim(str_replace(' ', '', (string) $nilai));

        if ($teks === '' || in_array(strtolower($teks), ['nan', 'null', '-', 'n/a', 'na'], true)) {
            return null;
        }

        return (float) str_replace(',', '.', $teks);
    }

    private function boolean(mixed $nilai, bool $default): bool
    {
        if ($nilai === null || $nilai === '') {
            return $default;
        }

        $teks = mb_strtolower(trim((string) $nilai));

        return in_array($teks, ['1', 'true', 'ya', 'yes', 'benar', 'sintesis', 'sintetis'], true);
    }
}
