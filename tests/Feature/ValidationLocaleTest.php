<?php

namespace Tests\Feature;

use App\Models\Anak;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ValidationLocaleTest extends TestCase
{
    use RefreshDatabase;

    private function as(User $user): array
    {
        $this->actingAs($user, 'sanctum');

        return [];
    }

    public function test_locale_aplikasi_menggunakan_bahasa_indonesia(): void
    {
        $this->assertSame('id', config('app.locale'));
    }

    public function test_tc_079_pesan_uuid_menggunakan_bahasa_indonesia(): void
    {
        $ortu = User::factory()->create();

        $this->getJson('/api/v1/anak/abc', $this->as($ortu))
            ->assertBadRequest()
            ->assertJsonPath('success', false)
            ->assertJsonPath('error_code', 'VALIDATION_ERROR')
            ->assertJsonPath('message', 'Data yang dikirim tidak valid.')
            ->assertJsonPath('errors.id.0', 'ID harus menggunakan format UUID yang valid.')
            ->assertJsonStructure(['success', 'error_code', 'message', 'errors' => ['id']]);
    }

    public function test_tc_079_nama_atribut_nama_dan_tinggi_badan_mudah_dipahami(): void
    {
        $ortu = User::factory()->create();

        $this->postJson('/api/v1/anak', [
            'tanggal_lahir' => '2024-01-15',
            'jenis_kelamin' => 'L',
        ], $this->as($ortu))
            ->assertBadRequest()
            ->assertJsonPath('error_code', 'VALIDATION_ERROR')
            ->assertJsonPath('errors.nama.0', 'nama wajib diisi.');

        $anak = Anak::create([
            'user_id' => $ortu->id,
            'nama' => 'Budi',
            'tanggal_lahir' => '2024-01-15',
            'jenis_kelamin' => 'L',
        ]);

        $this->postJson("/api/v1/anak/{$anak->id}/pertumbuhan", [
            'berat_badan_kg' => 12.5,
            'tanggal_ukur' => '2026-01-15',
        ], $this->as($ortu))
            ->assertBadRequest()
            ->assertJsonPath('error_code', 'VALIDATION_ERROR')
            ->assertJsonPath('errors.tinggi_badan_cm.0', 'tinggi badan (cm) wajib diisi.');
    }

    public function test_tc_079_pesan_validasi_umum_tidak_berbahasa_inggris(): void
    {
        $this->postJson('/api/v1/auth/login', [
            'email' => 'bukan-email',
            'password' => '',
        ])
            ->assertBadRequest()
            ->assertJsonPath('error_code', 'VALIDATION_ERROR')
            ->assertJsonPath('errors.email.0', 'email harus berupa alamat email yang valid.')
            ->assertJsonPath('errors.password.0', 'kata sandi wajib diisi.');
    }

    public function test_bug_12_pesan_tanggal_konsumsi_memakai_hari_ini(): void
    {
        $ortu = User::factory()->create();
        $anak = Anak::create([
            'user_id' => $ortu->id,
            'nama' => 'Budi',
            'tanggal_lahir' => '2024-01-15',
            'jenis_kelamin' => 'L',
        ]);

        $res = $this->postJson("/api/v1/anak/{$anak->id}/konsumsi", [
            'tanggal_konsumsi' => now()->addDay()->toDateString(),
            'metode_input' => 'MANUAL',
            'items' => [['bahan_id' => '00000000-0000-4000-8000-000000000000', 'porsi_gram' => 100]],
        ], $this->as($ortu))
            ->assertBadRequest()
            ->assertJsonPath('success', false)
            ->assertJsonPath('error_code', 'VALIDATION_ERROR')
            ->assertJsonStructure(['success', 'error_code', 'message', 'errors' => ['tanggal_konsumsi']]);

        $pesan = (string) $res->json('errors.tanggal_konsumsi.0');

        $this->assertStringContainsString('hari ini', $pesan);
        $this->assertStringNotContainsString('today', $pesan);
    }

    public function test_bug_12_pesan_bahan_id_mudah_dipahami(): void
    {
        $ortu = User::factory()->create();
        $anak = Anak::create([
            'user_id' => $ortu->id,
            'nama' => 'Budi',
            'tanggal_lahir' => '2024-01-15',
            'jenis_kelamin' => 'L',
        ]);

        $res = $this->postJson("/api/v1/anak/{$anak->id}/konsumsi", [
            'tanggal_konsumsi' => '2026-01-15',
            'metode_input' => 'MANUAL',
            'items' => [['bahan_id' => '00000000-0000-4000-8000-000000000000', 'porsi_gram' => 100]],
        ], $this->as($ortu))
            ->assertBadRequest()
            ->assertJsonPath('success', false)
            ->assertJsonPath('error_code', 'VALIDATION_ERROR')
            ->assertJsonStructure(['success', 'error_code', 'message', 'errors']);

        $pesan = (string) ($res->json('errors')['items.0.bahan_id'][0] ?? '');

        $this->assertSame('bahan yang dipilih tidak valid.', $pesan);
        $this->assertStringNotContainsString('items.0.bahan_id', $pesan);
    }

    public function test_bug_12_pesan_protein_memakai_label_ramah(): void
    {
        $this->actingAs(User::factory()->admin()->create(), 'sanctum');

        $res = $this->postJson('/api/v1/bahan-makanan', [
            'nama_bahan' => 'Bahan Uji Protein',
            'kelompok_gizi' => 'Uji',
            'protein_per100g' => -1,
        ])
            ->assertBadRequest()
            ->assertJsonPath('success', false)
            ->assertJsonPath('error_code', 'VALIDATION_ERROR')
            ->assertJsonStructure(['success', 'error_code', 'message', 'errors' => ['protein_per100g']]);

        $pesan = (string) $res->json('errors.protein_per100g.0');

        $this->assertStringContainsString('Protein per 100 gram', $pesan);
        $this->assertStringNotContainsString('protein_per100g', $pesan);
    }
}
