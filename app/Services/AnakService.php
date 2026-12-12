<?php

namespace App\Services;

use App\Models\Anak;
use App\Models\PantanganAnak;

class AnakService
{
    /**
     * @param  list<array{bahan_id?: string|null, alergen?: string|null, jenis?: string|null}>  $pantangan
     */
    public function simpanPantangan(Anak $anak, array $pantangan): void
    {
        $anak->pantangan()->delete();
        $unik = [];

        foreach ($pantangan as $item) {
            $bahanId = $item['bahan_id'] ?? null;
            $alergen = trim((string) ($item['alergen'] ?? ''));
            $alergen = $alergen === '' ? null : $alergen;

            if ($bahanId === null && $alergen === null) {
                continue;
            }

            $jenis = $item['jenis']
                ?? ($bahanId !== null ? PantanganAnak::JENIS_PANTANGAN : PantanganAnak::JENIS_ALERGI);
            $kunci = ($bahanId ?? '').'|'.($alergen ?? '').'|'.$jenis;
            if (isset($unik[$kunci])) {
                continue;
            }

            $unik[$kunci] = true;
            $anak->pantangan()->create([
                'bahan_id' => $bahanId,
                'alergen' => $alergen,
                'jenis' => $jenis,
            ]);
        }
    }
}
