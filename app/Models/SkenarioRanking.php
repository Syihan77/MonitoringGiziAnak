<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Skenario uji ranking ML #2 (dataset ML, terpisah dari data operasional).
 *
 * Satu baris = satu konteks rekomendasi yang dinilai (usia, fokus gizi,
 * pantangan, bahan tersedia, versi rubrik). Penanda is_sintetis wajib true
 * bila skenario buatan/sintetis (SKPL-NF-DAT-04, SKPL-BR-13).
 */
class SkenarioRanking extends Model
{
    use HasUuids;

    public const JENIS_LABEL_SINTETIS_AWAL = 'SINTETIS_AWAL';
    public const JENIS_LABEL_SETELAH_VALIDASI = 'SETELAH_VALIDASI_AHLI';

    public const STATUS_BELUM_DITINJAU = 'BELUM_DITINJAU';
    public const STATUS_DISETUJUI = 'DISETUJUI';
    public const STATUS_DIREVISI = 'DIREVISI';
    public const STATUS_DITOLAK = 'DITOLAK';
    public const STATUS_PERLU_DISKUSI = 'PERLU_DISKUSI';

    public static function statusesValidasi(): array
    {
        return [
            self::STATUS_BELUM_DITINJAU,
            self::STATUS_DISETUJUI,
            self::STATUS_DIREVISI,
            self::STATUS_DITOLAK,
            self::STATUS_PERLU_DISKUSI,
        ];
    }

    public static function jenisLabel(): array
    {
        return [
            self::JENIS_LABEL_SINTETIS_AWAL,
            self::JENIS_LABEL_SETELAH_VALIDASI,
        ];
    }

    protected $fillable = [
        'id',
        'usia_bulan',
        'fokus_gizi',
        'pantangan',
        'bahan_tersedia',
        'is_sintetis',
        'versi_rubrik',
    ];

    protected $casts = [
        'usia_bulan' => 'integer',
        'is_sintetis' => 'boolean',
    ];

    public $timestamps = false;

    public function labels(): HasMany
    {
        return $this->hasMany(LabelRanking::class, 'skenario_id');
    }
}
