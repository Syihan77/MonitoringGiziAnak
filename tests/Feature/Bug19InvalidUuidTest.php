<?php

namespace Tests\Feature;

use App\Models\Anak;
use App\Models\BahanMakanan;
use App\Models\KondisiHarian;
use App\Models\Resep;
use App\Models\User;
use Database\Seeders\WhoStandardsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class Bug19InvalidUuidTest extends TestCase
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

    private function anak(User $owner): Anak
    {
        return Anak::create([
            'user_id' => $owner->id,
            'nama' => 'Budi',
            'tanggal_lahir' => '2024-01-15',
            'jenis_kelamin' => 'L',
        ]);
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

    private function kondisi(User $user, Anak $anak, string $tanggal = '2026-01-15'): KondisiHarian
    {
        return KondisiHarian::create([
            'anak_id' => $anak->id,
            'tanggal_kondisi' => $tanggal,
            'status_kondisi' => KondisiHarian::STATUS_TIDAK_SAKIT,
            'dicatat_oleh' => $user->id,
        ]);
    }

    private function resep(): Resep
    {
        return Resep::create([
            'nama_resep' => 'Resep Uji',
            'cara_memasak' => 'Masak hingga matang.',
            'kategori_gizi' => 'tinggi protein',
            'jumlah_porsi_hasil' => 1,
            'energi_per_porsi' => 300,
            'protein_per_porsi' => 12,
            'lemak_per_porsi' => 8,
            'karbohidrat_per_porsi' => 40,
            'serat_per_porsi' => 4,
            'kalsium_per_porsi' => 100,
            'zat_besi_per_porsi' => 3,
            'zinc_per_porsi' => 2,
            'vitamin_a_per_porsi' => 200,
            'vitamin_c_per_porsi' => 10,
            'usia_min_bulan' => 6,
            'usia_maks_bulan' => null,
            'status_verifikasi_data' => Resep::VERIFIKASI_TERVERIFIKASI,
            'alergen' => [],
        ]);
    }

    private function assertInvalidAnakId(string $method, string $uri, User $user, array $payload = []): void
    {
        $this->json($method, $uri, $payload, $this->as($user))
            ->assertBadRequest()
            ->assertJsonPath('success', false)
            ->assertJsonPath('error_code', 'VALIDATION_ERROR')
            ->assertJsonPath('message', 'Data yang dikirim tidak valid.')
            ->assertJsonPath('errors.id.0', 'ID harus menggunakan format UUID yang valid.')
            ->assertJsonStructure(['success', 'error_code', 'message', 'errors' => ['id']]);
    }

    private function assertMissingAnak(string $method, string $uri, User $user, array $payload = []): void
    {
        $this->json($method, $uri, $payload, $this->as($user))
            ->assertNotFound()
            ->assertJsonPath('success', false)
            ->assertJsonPath('error_code', 'RESOURCE_NOT_FOUND')
            ->assertJsonStructure(['success', 'error_code', 'message']);
    }

    public function test_get_riwayat_pertumbuhan_id_bukan_uuid_400_uuid_tidak_ada_404_dan_valid_200(): void
    {
        $ortu = User::factory()->create();
        $anak = $this->anak($ortu);

        $this->assertInvalidAnakId('GET', '/api/v1/anak/abc/pertumbuhan', $ortu);
        $this->assertMissingAnak('GET', '/api/v1/anak/'.Str::uuid().'/pertumbuhan', $ortu);

        $this->getJson("/api/v1/anak/{$anak->id}/pertumbuhan", $this->as($ortu))
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('message', 'Riwayat pertumbuhan');
    }

    public function test_post_pertumbuhan_id_bukan_uuid_400_uuid_tidak_ada_404_dan_valid_201(): void
    {
        $ortu = User::factory()->create();
        $anak = $this->anak($ortu);
        $payload = [
            'berat_badan_kg' => 12.5,
            'tinggi_badan_cm' => 85.2,
            'tanggal_ukur' => '2026-01-15',
        ];

        $this->assertInvalidAnakId('POST', '/api/v1/anak/abc/pertumbuhan', $ortu, $payload);
        $this->assertMissingAnak('POST', '/api/v1/anak/'.Str::uuid().'/pertumbuhan', $ortu, $payload);

        $this->postJson("/api/v1/anak/{$anak->id}/pertumbuhan", $payload, $this->as($ortu))
            ->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonStructure(['data' => ['pertumbuhan_id', 'kategori_pemantauan']]);
    }

    public function test_get_tren_pertumbuhan_id_bukan_uuid_400_uuid_tidak_ada_404_dan_valid_200(): void
    {
        $ortu = User::factory()->create();
        $anak = $this->anak($ortu);

        $this->assertInvalidAnakId('GET', '/api/v1/anak/abc/tren-pertumbuhan', $ortu);
        $this->assertMissingAnak('GET', '/api/v1/anak/'.Str::uuid().'/tren-pertumbuhan', $ortu);

        $this->getJson("/api/v1/anak/{$anak->id}/tren-pertumbuhan", $this->as($ortu))
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.anak_id', $anak->id);
    }

    public function test_get_kondisi_harian_id_bukan_uuid_400_uuid_tidak_ada_404_dan_valid_200(): void
    {
        $ortu = User::factory()->create();
        $anak = $this->anak($ortu);
        $this->kondisi($ortu, $anak);

        $this->assertInvalidAnakId('GET', '/api/v1/anak/abc/kondisi-harian?tanggal=2026-01-15', $ortu);
        $this->assertMissingAnak('GET', '/api/v1/anak/'.Str::uuid().'/kondisi-harian?tanggal=2026-01-15', $ortu);

        $this->getJson("/api/v1/anak/{$anak->id}/kondisi-harian?tanggal=2026-01-15", $this->as($ortu))
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.status_kondisi', KondisiHarian::STATUS_TIDAK_SAKIT);
    }

    public function test_post_kondisi_harian_id_bukan_uuid_400_uuid_tidak_ada_404_dan_valid_201(): void
    {
        $ortu = User::factory()->create();
        $anak = $this->anak($ortu);
        $payload = [
            'tanggal' => '2026-01-15',
            'status_kondisi' => KondisiHarian::STATUS_TIDAK_SAKIT,
        ];

        $this->assertInvalidAnakId('POST', '/api/v1/anak/abc/kondisi-harian', $ortu, $payload);
        $this->assertMissingAnak('POST', '/api/v1/anak/'.Str::uuid().'/kondisi-harian', $ortu, $payload);

        $this->postJson("/api/v1/anak/{$anak->id}/kondisi-harian", $payload, $this->as($ortu))
            ->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.status_kondisi', KondisiHarian::STATUS_TIDAK_SAKIT);
    }

    public function test_get_konsumsi_id_bukan_uuid_400_uuid_tidak_ada_404_dan_valid_200(): void
    {
        $ortu = User::factory()->create();
        $anak = $this->anak($ortu);

        $this->assertInvalidAnakId('GET', '/api/v1/anak/abc/konsumsi', $ortu);
        $this->assertMissingAnak('GET', '/api/v1/anak/'.Str::uuid().'/konsumsi', $ortu);

        $this->getJson("/api/v1/anak/{$anak->id}/konsumsi?tanggal=2026-01-15", $this->as($ortu))
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('message', 'Daftar konsumsi harian');
    }

    public function test_post_konsumsi_id_bukan_uuid_400_uuid_tidak_ada_404_dan_valid_201(): void
    {
        $ortu = User::factory()->create();
        $anak = $this->anak($ortu);
        $bahan = $this->bahan();
        $this->kondisi($ortu, $anak);
        $payload = [
            'tanggal_konsumsi' => '2026-01-15',
            'metode_input' => 'MANUAL',
            'items' => [['bahan_id' => $bahan->id, 'porsi_gram' => 100]],
        ];

        $this->assertInvalidAnakId('POST', '/api/v1/anak/abc/konsumsi', $ortu, $payload);
        $this->assertMissingAnak('POST', '/api/v1/anak/'.Str::uuid().'/konsumsi', $ortu, $payload);

        $this->postJson("/api/v1/anak/{$anak->id}/konsumsi", $payload, $this->as($ortu))
            ->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.jumlah_item', 1);
    }

    public function test_get_analisis_gizi_id_bukan_uuid_400_uuid_tidak_ada_404_dan_valid_200(): void
    {
        $ortu = User::factory()->create();
        $anak = $this->anak($ortu);

        $this->assertInvalidAnakId('GET', '/api/v1/anak/abc/analisis-gizi?tanggal=2026-01-15', $ortu);
        $this->assertMissingAnak('GET', '/api/v1/anak/'.Str::uuid().'/analisis-gizi?tanggal=2026-01-15', $ortu);

        $this->getJson("/api/v1/anak/{$anak->id}/analisis-gizi?tanggal=2026-01-15", $this->as($ortu))
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('message', 'Analisis kecukupan gizi');
    }

    public function test_get_gizi_bulanan_id_bukan_uuid_400_uuid_tidak_ada_404_dan_valid_200(): void
    {
        $ortu = User::factory()->create();
        $anak = $this->anak($ortu);

        $this->assertInvalidAnakId('GET', '/api/v1/anak/abc/gizi-bulanan?bulan=2026-01', $ortu);
        $this->assertMissingAnak('GET', '/api/v1/anak/'.Str::uuid().'/gizi-bulanan?bulan=2026-01', $ortu);

        $this->getJson("/api/v1/anak/{$anak->id}/gizi-bulanan?bulan=2026-01", $this->as($ortu))
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('message', 'Agregat gizi bulanan');
    }

    public function test_post_rekomendasi_menu_id_bukan_uuid_400_uuid_tidak_ada_404_dan_valid_200(): void
    {
        $ortu = User::factory()->create();
        $anak = $this->anak($ortu);
        $payload = ['tanggal' => '2026-01-15'];

        $this->assertInvalidAnakId('POST', '/api/v1/anak/abc/rekomendasi-menu', $ortu, $payload);
        $this->assertMissingAnak('POST', '/api/v1/anak/'.Str::uuid().'/rekomendasi-menu', $ortu, $payload);

        $this->postJson("/api/v1/anak/{$anak->id}/rekomendasi-menu", $payload, $this->as($ortu))
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('message', 'Rekomendasi menu');
    }

    public function test_get_detail_resep_id_bukan_uuid_400_uuid_tidak_ada_404_dan_valid_200(): void
    {
        $ortu = User::factory()->create();
        $resep = $this->resep();

        $this->json('GET', '/api/v1/resep/abc', [], $this->as($ortu))
            ->assertBadRequest()
            ->assertJsonPath('success', false)
            ->assertJsonPath('error_code', 'VALIDATION_ERROR')
            ->assertJsonPath('message', 'Data yang dikirim tidak valid.')
            ->assertJsonPath('errors.id.0', 'ID harus menggunakan format UUID yang valid.')
            ->assertJsonStructure(['success', 'error_code', 'message', 'errors' => ['id']]);

        $this->getJson('/api/v1/resep/'.Str::uuid(), $this->as($ortu))
            ->assertNotFound()
            ->assertJsonPath('success', false)
            ->assertJsonPath('error_code', 'RESOURCE_NOT_FOUND');

        $this->getJson("/api/v1/resep/{$resep->id}", $this->as($ortu))
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.resep_id', $resep->id);
    }
}
