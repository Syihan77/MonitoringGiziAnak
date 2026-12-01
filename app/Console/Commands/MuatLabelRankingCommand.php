<?php

namespace App\Console\Commands;

use App\Services\LabelRankingImportService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;

/**
 * Impor skenario + label ranking ML #2 dari CSV ke tabel dataset ML.
 *
 * Mendukung SKPL-ML2-05 (label sintetis), SKPL-NF-DAT-04 (data sintetis
 * dipisahkan), SKPL-NF-DAT-06 (riwayat label), dan menjadi bahan UT-36
 * (NDCG@K model vs baseline).
 */
class MuatLabelRankingCommand extends Command
{
    protected $signature = 'ml:muat-label-ranking
                            {file : Jalur ke berkas CSV skenario + label}
                            {--dry-run : Validasi dan tampilkan ringkasan tanpa menulis ke database}';

    protected $description = 'Impor skenario & label ranking ML #2 dari CSV';

    public function handle(LabelRankingImportService $service): int
    {
        $file = (string) $this->argument('file');

        if (! File::exists($file)) {
            $this->error("Berkas tidak ditemukan: {$file}");

            return self::FAILURE;
        }

        $dryRun = (bool) $this->option('dry-run');

        try {
            $hasil = $service->import($file, $dryRun);
        } catch (\Throwable $e) {
            Log::error('Gagal impor label ranking', [
                'file' => $file,
                'pesan' => $e->getMessage(),
            ]);

            $this->error("Gagal: {$e->getMessage()}");

            return self::FAILURE;
        }

        if ($dryRun) {
            $this->info("=== DRY-RUN: simulasi impor {$hasil['path']} ===");
            $this->line("Jumlah baris        : {$hasil['jumlah_baris']}");
            $this->line("Jumlah skenario     : {$hasil['jumlah_skenario']}");
            $this->line("Jumlah label        : {$hasil['jumlah_label']}");
            $this->line("Skenario akan dibuat: {$hasil['skenario_akan_dibuat']}");
            $this->line("Label akan dibuat   : {$hasil['label_akan_dibuat']}");
        } else {
            $this->info("=== Impor {$hasil['path']} ===");
            $this->line("Jumlah baris         : {$hasil['jumlah_baris']}");
            $this->line("Jumlah skenario      : {$hasil['jumlah_skenario']}");
            $this->line("Jumlah label         : {$hasil['jumlah_label']}");
            $this->line("Skenario dibuat      : {$hasil['skenario_dibuat']}");
            $this->line("Skenario diperbarui  : {$hasil['skenario_diperbarui']}");
            $this->line("Label dibuat         : {$hasil['label_dibuat']}");
            $this->line("Label diperbarui     : {$hasil['label_diperbarui']}");
        }

        $this->line("Gagal                : {$hasil['jumlah_gagal']}");
        $this->line("Peringatan baris     : ".count($hasil['error']));

        foreach ($hasil['error'] as $e) {
            $this->warn("Baris {$e['baris']}: {$e['pesan']}");
        }

        if ($hasil['jumlah_gagal'] > 0) {
            $this->warn('Sebagian label gagal disimpan. Periksa kolom id_resep/status_validasi/alasan_skor.');

            return self::FAILURE;
        }

        $this->info($dryRun ? 'Dry-run selesai.' : 'Selesai impor.');

        return self::SUCCESS;
    }
}
