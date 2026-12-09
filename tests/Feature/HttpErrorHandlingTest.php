<?php

namespace Tests\Feature;

use App\Models\Anak;
use App\Models\Pertumbuhan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use RuntimeException;
use Tests\TestCase;

class HttpErrorHandlingTest extends TestCase
{
    use RefreshDatabase;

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
            'wilayah_posyandu' => $owner->wilayah_posyandu,
        ]);
    }

    public function test_route_tidak_tersedia_404_envelope(): void
    {
        $user = User::factory()->create();

        $this->getJson('/api/v1/route-yang-tidak-ada', $this->as($user))
            ->assertNotFound()
            ->assertJsonPath('success', false)
            ->assertJsonPath('error_code', 'RESOURCE_NOT_FOUND')
            ->assertJsonStructure(['success', 'error_code', 'message']);
    }

    public function test_ut11_put_pertumbuhan_dengan_token_kader_405_tanpa_perubahan_data(): void
    {
        $kader = User::factory()->kader()->create();
        $ortu = User::factory()->create();
        $anak = $this->anak($ortu);
        $jumlahSebelum = Pertumbuhan::count();

        $res = $this->putJson("/api/v1/anak/{$anak->id}/pertumbuhan", [
            'berat_badan_kg' => 12.5,
            'tinggi_badan_cm' => 85.2,
            'tanggal_ukur' => '2026-01-15',
        ], $this->as($kader));

        $res->assertStatus(405)
            ->assertJsonPath('success', false)
            ->assertJsonPath('error_code', 'METHOD_NOT_ALLOWED')
            ->assertJsonStructure(['success', 'error_code', 'message']);

        $this->assertStringContainsString('POST', (string) $res->headers->get('Allow'));
        $this->assertStringContainsString('GET', (string) $res->headers->get('Allow'));

        $this->assertSame($jumlahSebelum, Pertumbuhan::count());
    }

    public function test_get_pada_route_hanya_post_405(): void
    {
        $this->getJson('/api/v1/auth/login')
            ->assertStatus(405)
            ->assertJsonPath('error_code', 'METHOD_NOT_ALLOWED');
    }

    public function test_put_pada_route_hanya_get_405(): void
    {
        $user = User::factory()->create();

        $this->putJson('/api/v1/me', [], $this->as($user))
            ->assertStatus(405)
            ->assertJsonPath('error_code', 'METHOD_NOT_ALLOWED');
    }

    public function test_uuid_valid_tetapi_resource_tidak_ada_404(): void
    {
        $user = User::factory()->create();

        $this->getJson('/api/v1/anak/'.Str::uuid(), $this->as($user))
            ->assertNotFound()
            ->assertJsonPath('error_code', 'RESOURCE_NOT_FOUND');
    }

    public function test_tanpa_autentikasi_401(): void
    {
        $this->getJson('/api/v1/me')
            ->assertUnauthorized()
            ->assertJsonPath('error_code', 'UNAUTHENTICATED');
    }

    public function test_tanpa_hak_akses_403(): void
    {
        $ortu = User::factory()->create(['wilayah_posyandu' => 'Posyandu Melati']);
        $kader = User::factory()->kader()->create(['wilayah_posyandu' => 'Posyandu Mawar']);
        $anak = $this->anak($ortu);

        $this->getJson("/api/v1/anak/{$anak->id}/pertumbuhan", $this->as($kader))
            ->assertForbidden()
            ->assertJsonPath('error_code', 'FORBIDDEN_RESOURCE');
    }

    public function test_exception_internal_tetap_500(): void
    {
        Route::get('/api/v1/_uji/internal-error', fn () => throw new RuntimeException('boom'));

        $this->getJson('/api/v1/_uji/internal-error')
            ->assertStatus(500)
            ->assertJsonPath('success', false)
            ->assertJsonPath('error_code', 'INTERNAL_ERROR')
            ->assertJsonStructure(['success', 'error_code', 'message']);
    }
}
