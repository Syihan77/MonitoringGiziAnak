<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Label relevansi resep pada satu skenario uji ML #2.
 *
 * Riwayat label sintetis awal dan label setelah validasi ahli disimpan
 * (label_sebelumnya_id), tidak saling menimpa (SKPL-NF-DAT-06).
 */
class LabelRanking extends Model
{
    use HasUuids;

    protected $fillable = [
        'id',
        'resep_id',
        'skenario_id',
        'skor_gizi_umum',
        'skor_relevansi',
        'peringkat_label',
        'alasan_skor',
        'status_validasi',
        'catatan_ahli',
        'label_sebelumnya_id',
        'jenis_label',
    ];

    protected $casts = [
        'skor_gizi_umum' => 'float',
        'skor_relevansi' => 'float',
        'peringkat_label' => 'integer',
    ];

    // Tabel hanya punya created_at (tanpa updated_at).
    const UPDATED_AT = null;

    public function resep(): BelongsTo
    {
        return $this->belongsTo(Resep::class, 'resep_id');
    }

    public function skenario(): BelongsTo
    {
        return $this->belongsTo(SkenarioRanking::class, 'skenario_id');
    }

    public function labelSebelumnya(): BelongsTo
    {
        return $this->belongsTo(self::class, 'label_sebelumnya_id');
    }
}
