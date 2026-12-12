<?php

namespace Database\Seeders;

use App\Models\Resep;
use Illuminate\Database\Seeder;

class ResepVerifikasiSeeder extends Seeder
{
    /**
     * Menandai semua resep TERVERIFIKASI agar rekomendasi produksi memiliki
     * kandidat tanpa mode demo.
     *
     * Dijalankan setelah ResepSeeder. Nama pemverifikasi dan tanggal dapat
     * diatur melalui RESEP_PEMVERIFIKASI dan RESEP_TANGGAL_VERIFIKASI.
     */
    public function run(): void
    {
        $pemverifikasi = (string) env('RESEP_PEMVERIFIKASI', 'Tim Proyek NutriTumbuh');
        $tanggal = (string) env('RESEP_TANGGAL_VERIFIKASI', now()->toDateString());

        Resep::query()->update([
            'status_verifikasi_data' => Resep::VERIFIKASI_TERVERIFIKASI,
            'nama_pemverifikasi' => $pemverifikasi,
            'tanggal_verifikasi' => $tanggal,
        ]);
    }
}
