<?php

namespace Database\Seeders;

use App\Services\LabelRankingImportService;
use Illuminate\Database\Seeder;

/**
 * Mengisi tabel dataset ML (skenario_rankings & label_rankings) dengan data
 * sintetis contoh. Data ini BUKAN hasil evaluasi asli dan tidak menggantikan
 * data dari tim ML; gunakan sebagai template/validasi format.
 *
 * Jalankan: php artisan db:seed --class=SkenarioLabelRankingSeeder
 */
class SkenarioLabelRankingSeeder extends Seeder
{
    public function run(): void
    {
        $path = database_path('seeders/data/skenario_label_ranking_sintetis.csv');

        if (! is_file($path)) {
            $this->command?->warn("Berkas seeder tidak ditemukan: {$path}");

            return;
        }

        $hasil = (new LabelRankingImportService())->import($path, false);

        $this->command?->info(sprintf(
            'Skenario: %d dibuat / %d diperbarui | Label: %d dibuat / %d diperbarui | gagal: %d',
            $hasil['skenario_dibuat'],
            $hasil['skenario_diperbarui'],
            $hasil['label_dibuat'],
            $hasil['label_diperbarui'],
            $hasil['jumlah_gagal'],
        ));
    }
}