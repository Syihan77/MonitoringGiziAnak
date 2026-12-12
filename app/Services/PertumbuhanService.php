<?php

namespace App\Services;

use App\Models\Anak;
use App\Models\Pertumbuhan;
use App\Models\User;
use App\Support\AuditLogger;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class PertumbuhanService
{
    public function __construct(private readonly ZScoreService $zscore) {}

    /**
     * @param  array{berat_badan_kg: float|int|string, tinggi_badan_cm: float|int|string, tanggal_ukur: string, posisi_ukur?: string|null}  $data
     */
    public function catat(Anak $anak, array $data, ?User $pencatat = null): Pertumbuhan
    {
        $umur = ZScoreService::umurBulanPenuh(
            $anak->tanggal_lahir->toDateString(),
            $data['tanggal_ukur'],
        );

        if ($umur > 60) {
            throw new InvalidArgumentException('Umur anak saat pengukuran di luar rentang 0-60 bulan.');
        }

        $hasil = $this->zscore->hitung(
            $anak,
            (float) $data['berat_badan_kg'],
            (float) $data['tinggi_badan_cm'],
            $data['tanggal_ukur'],
            $data['posisi_ukur'] ?? null,
        );

        return DB::transaction(function () use ($anak, $data, $hasil, $pencatat) {
            $created = Pertumbuhan::create([
                'anak_id' => $anak->id,
                'tanggal_ukur' => $data['tanggal_ukur'],
                'umur_bulan' => $hasil['umur_bulan'],
                'berat_kg' => $data['berat_badan_kg'],
                'tinggi_cm' => $data['tinggi_badan_cm'],
                'tinggi_koreksi_cm' => $hasil['tinggi_koreksi_cm'],
                'posisi_ukur' => $data['posisi_ukur'] ?? null,
                'z_bb_u' => $hasil['z_bb_u'],
                'z_tb_u' => $hasil['z_tb_u'],
                'z_bb_tb' => $hasil['z_bb_tb'],
                'status_bb_u' => $hasil['status_bb_u'],
                'status_tb_u' => $hasil['status_tb_u'],
                'status_bb_tb' => $hasil['status_bb_tb'],
                'usia_bulan_saat_ukur' => $hasil['umur_bulan'],
                'kategori_pemantauan' => $hasil['kategori_pemantauan'],
                'metode_klasifikasi' => $hasil['metode_klasifikasi'],
                'versi_aturan' => $hasil['versi_aturan'],
                'status_validitas_pengukuran' => Pertumbuhan::VALID,
                'alasan_pengecualian' => null,
                'dicatat_oleh' => $pencatat?->id ?? $anak->user_id,
            ]);

            AuditLogger::log($pencatat, 'pertumbuhan_create', [
                'anak_id' => $anak->id,
                'pertumbuhan_id' => $created->id,
            ]);

            return $created;
        });
    }
}
