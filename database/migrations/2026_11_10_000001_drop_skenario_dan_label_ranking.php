<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Menghapus tabel dataset ML (skenario_rankings & label_rankings).
 *
 * Deviasi terdokumentasi: SKPL-ML2-05/06/08, UT-36/UT-37, SKPL-NF-DAT-04
 * (data sintetis) dan SKPL-NF-DAT-06 (riwayat label) tidak diadopsi. Resep
 * pada basis ML2 disusun/diverifikasi oleh ahli gizi; validasi ahli melekat
 * pada data resep (status_verifikasi_data, nama_pemverifikasi,
 * tanggal_verifikasi) dan tidak memerlukan label sintetis terpisah.
 *
 * Lihat docs/deviasi-skpl.md bagian 7.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('label_rankings');
        Schema::dropIfExists('skenario_rankings');
    }

    public function down(): void
    {
        if (! Schema::hasTable('skenario_rankings')) {
            Schema::create('skenario_rankings', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->integer('usia_bulan');
                $table->string('fokus_gizi', 50)->nullable();
                $table->string('pantangan', 200)->nullable();
                $table->string('bahan_tersedia', 500)->nullable();
                $table->boolean('is_sintetis');
                $table->string('versi_rubrik', 50);
            });
        }

        if (! Schema::hasTable('label_rankings')) {
            Schema::create('label_rankings', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->uuid('resep_id')->index();
                $table->foreign('resep_id')->references('id')->on('reseps')->cascadeOnDelete();
                $table->uuid('skenario_id')->index();
                $table->foreign('skenario_id')->references('id')->on('skenario_rankings')->cascadeOnDelete();
                $table->decimal('skor_gizi_umum', 6, 3);
                $table->decimal('skor_relevansi', 6, 3);
                $table->integer('peringkat_label');
                $table->text('alasan_skor');
                $table->enum('status_validasi', ['BELUM_DITINJAU', 'DISETUJUI', 'DIREVISI', 'DITOLAK', 'PERLU_DISKUSI']);
                $table->text('catatan_ahli')->nullable();
                $table->uuid('label_sebelumnya_id')->nullable()->index();
                $table->enum('jenis_label', ['SINTETIS_AWAL', 'SETELAH_VALIDASI_AHLI']);
                $table->timestamp('created_at')->useCurrent();
            });

            Schema::table('label_rankings', function (Blueprint $table) {
                $table->foreign('label_sebelumnya_id')->references('id')->on('label_rankings')->cascadeOnDelete();
            });
        }
    }
};
