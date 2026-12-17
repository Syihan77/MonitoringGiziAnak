<?php

namespace Tests\Feature;

use App\Models\Anak;
use App\Models\BahanMakanan;
use App\Models\User;
use Database\Seeders\WhoStandardsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MultiAnakTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(WhoStandardsSeeder::class);
    }

    private function as(User $user): array
    {
        $this->actingAs($user, 'sanctum');

        return [];
    }

    private function anakPayload(array $overrides = []): array
    {
        return array_merge([
            'nama' => 'Anak Pertama',
            'tanggal_lahir' => '2024-01-15',
            'jenis_kelamin' => 'L',
            'alamat' => 'Jl. Melati No. 1',
        ], $overrides);
    }

    private function buatAnakLewatApi(User $ortu, array $overrides = []): string
    {
        return $this->postJson('/api/v1/anak', $this->anakPayload($overrides), $this->as($ortu))
            ->assertCreated()
            ->json('data.anak_id');
    }

    private function bahan(): BahanMakanan
    {
        return BahanMakanan::create([
            'nama_bahan' => 'Telur Ayam',
            'kelompok_gizi' => 'Protein Hewani',
            'energi_per100g' => 150,
            'karbohidrat_per100g' => 1,
            'protein_per100g' => 10,
            'lemak_per100g' => 11,
            'zat_besi_per100g' => 2,
            'zinc_per100g' => 1,
        ]);
    }

    public function test_satu_ortu_dapat_memiliki_banyak_anak_dan_daftar_memuat_semua(): void
    {
        $ortu = User::factory()->create();

        $ids = [];
        foreach (['Anak C', 'Anak A', 'Anak B'] as $nama) {
            $ids[] = $this->buatAnakLewatApi($ortu, ['nama' => $nama]);
        }

        $this->assertCount(3, array_unique($ids));
        $this->assertSame(3, Anak::where('user_id', $ortu->id)->count());

        $res = $this->getJson('/api/v1/anak?limit=100', $this->as($ortu))->assertOk();
        $res->assertJsonCount(3, 'data.data')
            ->assertJsonPath('data.total', 3)
            ->assertJsonPath('data.data.0.nama', 'Anak A')
            ->assertJsonPath('data.data.1.nama', 'Anak B')
            ->assertJsonPath('data.data.2.nama', 'Anak C');
    }

    public function test_user_id_dari_body_diabaikan_dan_anak_tetap_milik_pemilik_login(): void
    {
        $ortuA = User::factory()->create();
        $ortuB = User::factory()->create();

        $anakId = $this->postJson('/api/v1/anak', $this->anakPayload([
            'nama' => 'Anak Milik A',
            'user_id' => $ortuB->id,
        ]), $this->as($ortuA))->assertCreated()->json('data.anak_id');

        $this->assertDatabaseHas('anaks', [
            'id' => $anakId,
            'user_id' => $ortuA->id,
        ]);
        $this->assertDatabaseMissing('anaks', [
            'id' => $anakId,
            'user_id' => $ortuB->id,
        ]);

        $resB = $this->getJson('/api/v1/anak?limit=100', $this->as($ortuB))->assertOk();
        $resB->assertJsonPath('data.total', 0);

        $resA = $this->getJson('/api/v1/anak?limit=100', $this->as($ortuA))->assertOk();
        $resA->assertJsonPath('data.total', 1)
            ->assertJsonPath('data.data.0.anak_id', $anakId);
    }

    public function test_data_pertumbuhan_dan_konsumsi_terisolasi_antar_anak(): void
    {
        $ortu = User::factory()->create();
        $anakA = $this->buatAnakLewatApi($ortu, ['nama' => 'Anak A']);
        $anakB = $this->buatAnakLewatApi($ortu, ['nama' => 'Anak B']);
        $bahan = $this->bahan();

        $this->postJson("/api/v1/anak/{$anakA}/pertumbuhan", [
            'berat_badan_kg' => 12.5,
            'tinggi_badan_cm' => 85.2,
            'tanggal_ukur' => '2026-01-15',
        ], $this->as($ortu))->assertCreated();

        $this->postJson("/api/v1/anak/{$anakA}/kondisi-harian", [
            'tanggal' => '2026-01-15',
            'status_kondisi' => 'TIDAK_SAKIT',
        ], $this->as($ortu))->assertSuccessful();

        $this->postJson("/api/v1/anak/{$anakA}/konsumsi", [
            'tanggal_konsumsi' => '2026-01-15',
            'metode_input' => 'MANUAL',
            'items' => [
                ['bahan_id' => $bahan->id, 'porsi_gram' => 100],
            ],
        ], $this->as($ortu))->assertCreated();

        $this->getJson("/api/v1/anak/{$anakA}/pertumbuhan", $this->as($ortu))
            ->assertOk()->assertJsonCount(1, 'data');
        $this->getJson("/api/v1/anak/{$anakB}/pertumbuhan", $this->as($ortu))
            ->assertOk()->assertJsonCount(0, 'data');

        $this->getJson("/api/v1/anak/{$anakA}/konsumsi?tanggal=2026-01-15", $this->as($ortu))
            ->assertOk()->assertJsonCount(1, 'data');
        $this->getJson("/api/v1/anak/{$anakB}/konsumsi?tanggal=2026-01-15", $this->as($ortu))
            ->assertOk()->assertJsonCount(0, 'data');

        $this->assertDatabaseHas('pertumbuhans', ['anak_id' => $anakA]);
        $this->assertDatabaseMissing('pertumbuhans', ['anak_id' => $anakB]);
        $this->assertDatabaseHas('kondisi_harian', ['anak_id' => $anakA]);
        $this->assertDatabaseMissing('kondisi_harian', ['anak_id' => $anakB]);
        $this->assertDatabaseHas('konsumsis', ['anak_id' => $anakA]);
        $this->assertDatabaseMissing('konsumsis', ['anak_id' => $anakB]);
    }

    public function test_akses_lintas_akun_ditolak_untuk_anak_kedua(): void
    {
        $ortuA = User::factory()->create();
        $ortuB = User::factory()->create();
        $this->buatAnakLewatApi($ortuA, ['nama' => 'Anak A1']);
        $anakA2 = $this->buatAnakLewatApi($ortuA, ['nama' => 'Anak A2']);

        $h = $this->as($ortuB);

        $this->getJson("/api/v1/anak/{$anakA2}", $h)
            ->assertForbidden()->assertJsonPath('error_code', 'FORBIDDEN_RESOURCE');
        $this->putJson("/api/v1/anak/{$anakA2}", ['nama' => 'Diambil Alih'], $h)
            ->assertForbidden()->assertJsonPath('error_code', 'FORBIDDEN_RESOURCE');
        $this->deleteJson("/api/v1/anak/{$anakA2}", [], $h)
            ->assertForbidden()->assertJsonPath('error_code', 'FORBIDDEN_RESOURCE');

        $this->postJson("/api/v1/anak/{$anakA2}/pertumbuhan", [
            'berat_badan_kg' => 12.5,
            'tinggi_badan_cm' => 85.2,
            'tanggal_ukur' => '2026-01-15',
        ], $h)->assertForbidden()->assertJsonPath('error_code', 'FORBIDDEN_RESOURCE');

        $this->assertDatabaseHas('anaks', [
            'id' => $anakA2,
            'user_id' => $ortuA->id,
            'nama' => 'Anak A2',
        ]);
    }

    public function test_menghapus_satu_anak_tidak_memengaruhi_anak_lain(): void
    {
        $ortu = User::factory()->create();
        $anakA = $this->buatAnakLewatApi($ortu, ['nama' => 'Anak A']);
        $anakB = $this->buatAnakLewatApi($ortu, ['nama' => 'Anak B']);

        foreach ([$anakA, $anakB] as $id) {
            $this->postJson("/api/v1/anak/{$id}/pertumbuhan", [
                'berat_badan_kg' => 12.5,
                'tinggi_badan_cm' => 85.2,
                'tanggal_ukur' => '2026-01-15',
            ], $this->as($ortu))->assertCreated();
        }

        $this->deleteJson("/api/v1/anak/{$anakA}", [], $this->as($ortu))->assertOk();

        $this->assertDatabaseMissing('anaks', ['id' => $anakA]);
        $this->assertDatabaseHas('anaks', ['id' => $anakB, 'user_id' => $ortu->id]);
        $this->assertDatabaseHas('pertumbuhans', ['anak_id' => $anakB]);
        $this->assertDatabaseMissing('pertumbuhans', ['anak_id' => $anakA]);

        $res = $this->getJson('/api/v1/anak?limit=100', $this->as($ortu))->assertOk();
        $res->assertJsonCount(1, 'data.data')
            ->assertJsonPath('data.total', 1)
            ->assertJsonPath('data.data.0.anak_id', $anakB);

        $this->getJson("/api/v1/anak/{$anakB}/pertumbuhan", $this->as($ortu))
            ->assertOk()->assertJsonCount(1, 'data');
        $this->getJson("/api/v1/anak/{$anakA}/pertumbuhan", $this->as($ortu))
            ->assertNotFound()->assertJsonPath('error_code', 'RESOURCE_NOT_FOUND');
    }
}
