<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Menyamakan penamaan kolom dengan SKPL (baris 1610 & 1833): is_sintetis.
 *
 * Migrasi asli memakai is_sintesis; SKPL memakai is_sintetis. Karena tabel
 * belum terisi data, penyesuaian dilakukan secara aman (hanya bila kolom lama
 * benar-benar ada), sehingga database yang sudah pernah di-migrasi tidak
 * rusak.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('skenario_rankings', 'is_sintesis')
            && ! Schema::hasColumn('skenario_rankings', 'is_sintetis')) {
            Schema::table('skenario_rankings', function (Blueprint $table) {
                $table->renameColumn('is_sintesis', 'is_sintetis');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('skenario_rankings', 'is_sintetis')
            && ! Schema::hasColumn('skenario_rankings', 'is_sintesis')) {
            Schema::table('skenario_rankings', function (Blueprint $table) {
                $table->renameColumn('is_sintetis', 'is_sintesis');
            });
        }
    }
};
