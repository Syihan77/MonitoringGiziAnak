<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\StorePertumbuhanRequest;
use App\Models\Anak;
use App\Models\Pertumbuhan;
use App\Models\WhoStandard;
use App\Services\MlClient;
use App\Services\PertumbuhanService;
use App\Services\ZScoreService;
use App\Support\ApiResponse;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use InvalidArgumentException;
use Throwable;

class PertumbuhanController extends Controller
{
    /**
     * SKPL §5.4.5: input pengukuran + kalkulasi Z-score otomatis (201).
     */
    public function store(
        StorePertumbuhanRequest $request,
        string $anakId,
        MlClient $ml,
        PertumbuhanService $pertumbuhan,
    ): JsonResponse {
        $anak = $this->anakOrFail($request, $anakId, 'ukur');
        $data = $request->validated();

        try {
            $catat = $pertumbuhan->catat($anak, $data, $request->user());
        } catch (InvalidArgumentException $e) {
            throw new HttpResponseException(ApiResponse::error(
                'USIA_DI_LUAR_RENTANG',
                $e->getMessage(),
                400,
            ));
        }

        $ml1 = $this->ml1Untuk(
            $anak,
            (float) $data['berat_badan_kg'],
            (float) $data['tinggi_badan_cm'],
            (int) $catat->umur_bulan,
            $ml,
        );

        return ApiResponse::success([
            'pertumbuhan_id' => $catat->id,
            'usia_bulan_saat_ukur' => (int) $catat->umur_bulan,
            'umur_bulan' => (int) $catat->umur_bulan,
            'zscore_bb_u' => $catat->z_bb_u === null ? null : (float) $catat->z_bb_u,
            'zscore_tb_u' => $catat->z_tb_u === null ? null : (float) $catat->z_tb_u,
            'zscore_bb_tb' => $catat->z_bb_tb === null ? null : (float) $catat->z_bb_tb,
            'kategori_pemantauan' => $catat->kategoriEfektif(),
            'metode_klasifikasi' => $catat->metodeKlasifikasiEfektif(),
            'versi_aturan' => $catat->versiAturanEfektif(),
            'ml1' => $ml1,
            'status_validitas_pengukuran' => $catat->statusValiditasEfektif(),
            'pesan' => $catat->pesanEfektif(),
            'status_rincian' => [
                'bb_u' => $catat->status_bb_u,
                'tb_u' => $catat->status_tb_u,
                'bb_tb' => $catat->status_bb_tb,
            ],
        ], 'Data pertumbuhan tersimpan', 201);
    }

    /**
     * @return array<string, mixed>
     */
    private function ml1Untuk(
        Anak $anak,
        float $beratKg,
        float $tinggiCm,
        int $umurBulan,
        MlClient $ml,
    ): array {
        $tidakTersedia = fn (string $alasan): array => [
            'tersedia' => false,
            'alasan_tidak_tersedia' => $alasan,
        ];

        if (! filter_var(config('services.ml.enabled'), FILTER_VALIDATE_BOOLEAN)) {
            return $tidakTersedia('disabled');
        }

        if ($umurBulan < 12 || $umurBulan > 59) {
            return $tidakTersedia('usia_di_luar_cakupan_ml1');
        }

        if ($beratKg < 2.0 || $beratKg > 40.0 || $tinggiCm < 45.0 || $tinggiCm > 130.0) {
            return $tidakTersedia('input_di_luar_cakupan_ml1');
        }

        try {
            $hasil = $ml->prediksiMl1([
                'usia_bulan' => $umurBulan,
                'jk' => $anak->jenis_kelamin,
                'bb_kg' => $beratKg,
                'tb_cm' => $tinggiCm,
            ]);
        } catch (Throwable) {
            return $tidakTersedia('kesalahan_tidak_terduga');
        }

        if (! $hasil['ok'] || ! is_array($hasil['data'])) {
            return $tidakTersedia((string) ($hasil['alasan'] ?? 'respons_tidak_valid'));
        }

        return ['tersedia' => true] + $hasil['data'];
    }

    /**
     * SKPL §5.4.5: riwayat pengukuran (untuk grafik tren).
     */
    public function index(Request $request, string $anakId): JsonResponse
    {
        $anak = $this->anakOrFail($request, $anakId, 'view');

        $filter = $request->validate([
            'dari_tanggal' => ['sometimes', 'date'],
            'sampai_tanggal' => ['sometimes', 'date'],
            'limit' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);

        $riwayat = Pertumbuhan::query()
            ->where('anak_id', $anak->id)
            ->when(isset($filter['dari_tanggal']), fn ($q) => $q->whereDate('tanggal_ukur', '>=', $filter['dari_tanggal']))
            ->when(isset($filter['sampai_tanggal']), fn ($q) => $q->whereDate('tanggal_ukur', '<=', $filter['sampai_tanggal']))
            ->orderBy('tanggal_ukur')
            ->when(isset($filter['limit']), fn ($q) => $q->limit($filter['limit']))
            ->get()
            ->map(fn (Pertumbuhan $p) => [
                'pertumbuhan_id' => $p->id,
                'tanggal_ukur' => $p->tanggal_ukur->toDateString(),
                'usia_bulan_saat_ukur' => $p->usia_bulan_saat_ukur === null
                    ? $p->umur_bulan
                    : (float) $p->usia_bulan_saat_ukur,
                'umur_bulan' => $p->umur_bulan,
                'berat_kg' => (float) $p->berat_kg,
                'tinggi_cm' => (float) $p->tinggi_cm,
                'zscore_bb_u' => $p->z_bb_u === null ? null : (float) $p->z_bb_u,
                'zscore_tb_u' => $p->z_tb_u === null ? null : (float) $p->z_tb_u,
                'zscore_bb_tb' => $p->z_bb_tb === null ? null : (float) $p->z_bb_tb,
                'kategori_pemantauan' => $p->kategoriEfektif(),
                'metode_klasifikasi' => $p->metodeKlasifikasiEfektif(),
                'versi_aturan' => $p->versiAturanEfektif(),
                'status_validitas_pengukuran' => $p->statusValiditasEfektif(),
                'pesan' => $p->pesanEfektif(),
            ]);

        return ApiResponse::success($riwayat, 'Riwayat pertumbuhan');
    }

    /**
     * Grafik pertumbuhan per anak + garis acuan Permenkes/WHO.
     */
    public function tren(Request $request, string $anakId): JsonResponse
    {
        $anak = $this->anakOrFail($request, $anakId, 'view');

        $filter = $request->validate([
            'dari_tanggal' => ['sometimes', 'date'],
            'sampai_tanggal' => ['sometimes', 'date'],
        ]);

        $titik = Pertumbuhan::query()
            ->where('anak_id', $anak->id)
            ->when(isset($filter['dari_tanggal']), fn ($q) => $q->whereDate('tanggal_ukur', '>=', $filter['dari_tanggal']))
            ->when(isset($filter['sampai_tanggal']), fn ($q) => $q->whereDate('tanggal_ukur', '<=', $filter['sampai_tanggal']))
            ->orderBy('tanggal_ukur')
            ->orderBy('created_at')
            ->get()
            ->map(fn (Pertumbuhan $p) => $this->barisTitik($p))
            ->values();

        return ApiResponse::success([
            'anak_id' => $anak->id,
            'nama' => $anak->nama,
            'jenis_kelamin' => $anak->jenis_kelamin,
            'tanggal_lahir' => $anak->tanggal_lahir->toDateString(),
            'titik' => $titik,
            'acuan' => $this->acuanPertumbuhan($anak->jenis_kelamin),
        ], 'Grafik pertumbuhan anak');
    }

    /**
     * @return array<string, mixed>
     */
    private function barisTitik(Pertumbuhan $p): array
    {
        return [
            'pertumbuhan_id' => $p->id,
            'tanggal_ukur' => $p->tanggal_ukur->toDateString(),
            'usia_bulan_saat_ukur' => $p->usia_bulan_saat_ukur === null
                ? $p->umur_bulan
                : (float) $p->usia_bulan_saat_ukur,
            'umur_bulan' => $p->umur_bulan,
            'berat_kg' => (float) $p->berat_kg,
            'tinggi_cm' => (float) $p->tinggi_cm,
            'zscore_bb_u' => $p->z_bb_u === null ? null : (float) $p->z_bb_u,
            'zscore_tb_u' => $p->z_tb_u === null ? null : (float) $p->z_tb_u,
            'zscore_bb_tb' => $p->z_bb_tb === null ? null : (float) $p->z_bb_tb,
            'kategori_pemantauan' => $p->kategoriEfektif(),
            'status_validitas_pengukuran' => $p->statusValiditasEfektif(),
            'pesan' => $p->pesanEfektif(),
        ];
    }

    /**
     * @return array{sumber: string, versi_aturan: string, bb_u: list<array<string, int|float>>, tb_u: list<array<string, int|float>>}
     */
    private function acuanPertumbuhan(string $jenisKelamin): array
    {
        $rows = WhoStandard::query()
            ->where('jenis_kelamin', $jenisKelamin)
            ->where('dasar', 'umur')
            ->whereIn('indikator', [WhoStandard::BB_U, WhoStandard::TB_U])
            ->orderBy('umur_bulan')
            ->get();

        $bbU = $rows->where('indikator', WhoStandard::BB_U)
            ->map(fn (WhoStandard $row) => $this->barisAcuan($row))
            ->values()
            ->all();

        $tbU = [];
        foreach ($rows->where('indikator', WhoStandard::TB_U) as $row) {
            $umur = (int) $row->umur_bulan;
            $varian = $umur < 24 ? 'pb' : 'tb';

            if ($row->varian === $varian) {
                $tbU[$umur] = $this->barisAcuan($row);
            }
        }
        ksort($tbU);

        return [
            'sumber' => 'Permenkes No. 2/2020 / WHO',
            'versi_aturan' => ZScoreService::versiAturan(),
            'bb_u' => $bbU,
            'tb_u' => array_values($tbU),
        ];
    }

    /**
     * @return array{usia_bulan: int, sd_minus3: float, sd_minus2: float, sd_minus1: float, median: float, sd_plus1: float, sd_plus2: float, sd_plus3: float}
     */
    private function barisAcuan(WhoStandard $row): array
    {
        return [
            'usia_bulan' => (int) $row->umur_bulan,
            'sd_minus3' => (float) $row->sd_minus3,
            'sd_minus2' => (float) $row->sd_minus2,
            'sd_minus1' => (float) $row->sd_minus1,
            'median' => (float) $row->median,
            'sd_plus1' => (float) $row->sd_plus1,
            'sd_plus2' => (float) $row->sd_plus2,
            'sd_plus3' => (float) $row->sd_plus3,
        ];
    }

    private function anakOrFail(Request $request, string $anakId, string $ability): Anak
    {
        Validator::make(
            ['id' => $anakId],
            ['id' => ['required', 'uuid']],
        )->validate();

        $anak = Anak::with('user')->find($anakId);

        if ($anak === null) {
            throw new HttpResponseException(ApiResponse::error('RESOURCE_NOT_FOUND', 'Data anak tidak ditemukan.', 404));
        }

        Gate::authorize($ability, $anak);

        return $anak;
    }
}
