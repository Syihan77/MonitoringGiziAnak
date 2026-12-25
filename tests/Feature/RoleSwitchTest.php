<?php

namespace Tests\Feature;

use App\Models\Anak;
use App\Models\User;
use Database\Seeders\WilayahSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoleSwitchTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(WilayahSeeder::class);
    }

    private function bearer(string $token): array
    {
        return ['Authorization' => "Bearer {$token}"];
    }

    private function login(string $email, string $password, ?string $role = null)
    {
        $payload = ['email' => $email, 'password' => $password];
        if ($role !== null) {
            $payload['role'] = $role;
        }

        return $this->postJson('/api/v1/auth/login', $payload);
    }

    public function test_hanya_orang_tua_tidak_mendapat_tombol_atau_akses_kader(): void
    {
        $parent = User::factory()->create([
            'email' => 'malik@gmail.com',
            'password' => 'Rahasia123',
        ]);

        $res = $this->login('Malik@Gmail.com', 'Rahasia123', 'orang_tua')
            ->assertOk()
            ->assertJsonPath('data.role', 'orang_tua')
            ->assertJsonPath('data.can_switch_role', false)
            ->assertJsonPath('data.switch_role', null);

        $token = $res->json('data.token');

        $this->getJson('/api/v1/me', $this->bearer($token))
            ->assertOk()
            ->assertJsonPath('data.can_switch_role', false)
            ->assertJsonPath('data.switch_role', null);

        $this->postJson('/api/v1/auth/switch-role', ['role' => 'kader'], $this->bearer($token))
            ->assertForbidden()
            ->assertJsonPath('error_code', 'FORBIDDEN_RESOURCE');

        $this->getJson('/api/v1/kader/dashboard?wilayah=Posyandu%20Melati', $this->bearer($token))
            ->assertForbidden();

        $this->assertSame($parent->id, User::where('role', 'orang_tua')->value('id'));
    }

    public function test_hanya_kader_tidak_mendapat_akses_orang_tua(): void
    {
        User::factory()->kader()->create([
            'email' => 'malik@gmail.com',
            'password' => 'Rahasia123',
            'wilayah_posyandu' => 'Posyandu Melati',
        ]);

        $res = $this->login('malik@gmail.com', 'Rahasia123', 'kader')
            ->assertOk()
            ->assertJsonPath('data.role', 'kader')
            ->assertJsonPath('data.can_switch_role', false)
            ->assertJsonPath('data.switch_role', null);

        $token = $res->json('data.token');

        $this->getJson('/api/v1/me', $this->bearer($token))
            ->assertOk()
            ->assertJsonPath('data.can_switch_role', false);

        $this->postJson('/api/v1/auth/switch-role', ['role' => 'orang_tua'], $this->bearer($token))
            ->assertForbidden()
            ->assertJsonPath('error_code', 'FORBIDDEN_RESOURCE');
    }

    public function test_email_sama_dua_peran_password_sama_bisa_berpindah_bolak_balik(): void
    {
        $parent = User::factory()->create([
            'email' => 'malik@gmail.com',
            'password' => 'Rahasia123',
        ]);
        $kader = User::factory()->kader()->create([
            'email' => 'malik@gmail.com',
            'password' => 'Rahasia123',
            'wilayah_posyandu' => 'Posyandu Melati',
        ]);

        $res = $this->login('malik@gmail.com', 'Rahasia123', 'orang_tua')
            ->assertOk()
            ->assertJsonPath('data.user_id', $parent->id)
            ->assertJsonPath('data.role', 'orang_tua')
            ->assertJsonPath('data.can_switch_role', true)
            ->assertJsonPath('data.switch_role', 'kader');

        $tokenOrtu = $res->json('data.token');
        $tokenOrtuId = $parent->tokens()->value('id');

        $this->getJson('/api/v1/me', $this->bearer($tokenOrtu))
            ->assertOk()
            ->assertJsonPath('data.role', 'orang_tua')
            ->assertJsonPath('data.can_switch_role', true)
            ->assertJsonPath('data.switch_role', 'kader');

        $switch = $this->postJson('/api/v1/auth/switch-role', ['role' => 'kader'], $this->bearer($tokenOrtu))
            ->assertOk()
            ->assertJsonPath('data.user_id', $kader->id)
            ->assertJsonPath('data.role', 'kader')
            ->assertJsonPath('data.can_switch_role', true)
            ->assertJsonPath('data.switch_role', 'orang_tua');

        $tokenKader = $switch->json('data.token');
        $this->assertNotSame($tokenOrtu, $tokenKader);
        $this->assertDatabaseMissing('personal_access_tokens', ['id' => $tokenOrtuId]);
        $this->assertDatabaseCount('personal_access_tokens', 1);

        $this->app['auth']->forgetGuards();

        $this->getJson('/api/v1/me', $this->bearer($tokenKader))
            ->assertOk()
            ->assertJsonPath('data.role', 'kader')
            ->assertJsonPath('data.can_switch_role', true)
            ->assertJsonPath('data.switch_role', 'orang_tua');

        $this->getJson('/api/v1/kader/dashboard?wilayah=Posyandu%20Melati', $this->bearer($tokenKader))
            ->assertOk();

        $kembali = $this->postJson('/api/v1/auth/switch-role', ['role' => 'orang_tua'], $this->bearer($tokenKader))
            ->assertOk()
            ->assertJsonPath('data.user_id', $parent->id)
            ->assertJsonPath('data.role', 'orang_tua');

        $this->app['auth']->forgetGuards();

        $this->getJson('/api/v1/me', $this->bearer($kembali->json('data.token')))
            ->assertOk()
            ->assertJsonPath('data.user_id', $parent->id)
            ->assertJsonPath('data.role', 'orang_tua');

        $this->assertDatabaseHas('audit_logs', ['aksi' => 'switch_role']);
    }

    public function test_email_sama_password_berbeda_tidak_digabung_otomatis(): void
    {
        User::factory()->create([
            'email' => 'malik@gmail.com',
            'password' => 'Ortu12345',
        ]);
        User::factory()->kader()->create([
            'email' => 'malik@gmail.com',
            'password' => 'Kader12345',
            'wilayah_posyandu' => 'Posyandu Melati',
        ]);

        $res = $this->login('malik@gmail.com', 'Ortu12345', 'orang_tua')
            ->assertOk()
            ->assertJsonPath('data.role', 'orang_tua')
            ->assertJsonPath('data.can_switch_role', false)
            ->assertJsonPath('data.switch_role', null);

        $token = $res->json('data.token');

        $this->getJson('/api/v1/me', $this->bearer($token))
            ->assertOk()
            ->assertJsonPath('data.can_switch_role', false);

        $this->postJson('/api/v1/auth/switch-role', ['role' => 'kader'], $this->bearer($token))
            ->assertForbidden()
            ->assertJsonPath('error_code', 'FORBIDDEN_RESOURCE');

        $this->login('malik@gmail.com', 'Kader12345', 'orang_tua')
            ->assertUnauthorized()
            ->assertJsonPath('error_code', 'INVALID_CREDENTIALS');

        $this->login('malik@gmail.com', 'Ortu12345', 'kader')
            ->assertUnauthorized()
            ->assertJsonPath('error_code', 'INVALID_CREDENTIALS');

        $this->login('malik@gmail.com', 'Kader12345', 'kader')
            ->assertOk()
            ->assertJsonPath('data.role', 'kader')
            ->assertJsonPath('data.can_switch_role', false);
    }

    public function test_kader_belum_terverifikasi_tidak_bisa_dipakai_berpindah(): void
    {
        User::factory()->create([
            'email' => 'malik@gmail.com',
            'password' => 'Rahasia123',
        ]);
        User::factory()->kader()->unverified()->create([
            'email' => 'malik@gmail.com',
            'password' => 'Rahasia123',
            'wilayah_posyandu' => 'Posyandu Melati',
        ]);

        $res = $this->login('malik@gmail.com', 'Rahasia123', 'orang_tua')
            ->assertOk()
            ->assertJsonPath('data.can_switch_role', false)
            ->assertJsonPath('data.switch_role', null);

        $token = $res->json('data.token');

        $this->postJson('/api/v1/auth/switch-role', ['role' => 'kader'], $this->bearer($token))
            ->assertForbidden();

        $this->login('malik@gmail.com', 'Rahasia123', 'kader')
            ->assertStatus(403)
            ->assertJsonPath('error_code', 'EMAIL_NOT_VERIFIED');
    }

    public function test_login_peran_tidak_sesuai_ditolak_walau_password_benar(): void
    {
        User::factory()->create([
            'email' => 'malik@gmail.com',
            'password' => 'Rahasia123',
        ]);

        $this->login('malik@gmail.com', 'Rahasia123', 'kader')
            ->assertUnauthorized()
            ->assertJsonPath('error_code', 'INVALID_CREDENTIALS');
    }

    public function test_pengguna_tidak_bisa_mengakses_data_anak_pengguna_lain(): void
    {
        $pemilik = User::factory()->create(['email' => 'a@gmail.com']);
        $lain = User::factory()->create(['email' => 'b@gmail.com']);
        $anakLain = Anak::create([
            'user_id' => $lain->id,
            'nama' => 'Anak Lain',
            'tanggal_lahir' => '2024-01-15',
            'jenis_kelamin' => 'L',
        ]);

        $token = $this->login('a@gmail.com', 'password', 'orang_tua')->json('data.token');

        $this->getJson("/api/v1/anak/{$anakLain->id}", $this->bearer($token))
            ->assertForbidden()
            ->assertJsonPath('error_code', 'FORBIDDEN_RESOURCE');

        $this->assertDatabaseMissing('anaks', ['user_id' => $pemilik->id, 'nama' => 'Anak Lain']);
    }

    public function test_admin_tetap_login_dan_tidak_bisa_berpindah_peran(): void
    {
        $admin = User::factory()->admin()->create([
            'email' => 'admin@gmail.com',
            'password' => 'Rahasia123',
        ]);

        $res = $this->login('admin@gmail.com', 'Rahasia123')
            ->assertOk()
            ->assertJsonPath('data.user_id', $admin->id)
            ->assertJsonPath('data.role', 'admin')
            ->assertJsonPath('data.can_switch_role', false)
            ->assertJsonPath('data.switch_role', null);

        $token = $res->json('data.token');

        $this->getJson('/api/v1/me', $this->bearer($token))
            ->assertOk()
            ->assertJsonPath('data.role', 'admin')
            ->assertJsonPath('data.can_switch_role', false);

        $this->postJson('/api/v1/auth/switch-role', ['role' => 'kader'], $this->bearer($token))
            ->assertForbidden()
            ->assertJsonPath('error_code', 'FORBIDDEN_RESOURCE');
    }

    public function test_email_lama_dengan_kapitalisasi_dan_spasi_tetap_bisa_login_dan_switch(): void
    {
        User::factory()->create([
            'email' => ' Malik@Gmail.com ',
            'password' => 'Rahasia123',
        ]);
        User::factory()->kader()->create([
            'email' => 'MALIK@gmail.com',
            'password' => 'Rahasia123',
        ]);

        $res = $this->login('malik@gmail.com', 'Rahasia123', 'orang_tua')
            ->assertOk()
            ->assertJsonPath('data.role', 'orang_tua')
            ->assertJsonPath('data.can_switch_role', true)
            ->assertJsonPath('data.switch_role', 'kader');

        $this->postJson(
            '/api/v1/auth/switch-role',
            ['role' => 'kader'],
            $this->bearer($res->json('data.token')),
        )
            ->assertOk()
            ->assertJsonPath('data.role', 'kader');
    }

    public function test_token_lama_tidak_dapat_digunakan_setelah_switch(): void
    {
        User::factory()->create([
            'email' => 'malik@gmail.com',
            'password' => 'Rahasia123',
        ]);
        User::factory()->kader()->create([
            'email' => 'malik@gmail.com',
            'password' => 'Rahasia123',
        ]);

        $oldToken = $this->login('malik@gmail.com', 'Rahasia123', 'orang_tua')
            ->assertOk()
            ->json('data.token');

        $newToken = $this->postJson(
            '/api/v1/auth/switch-role',
            ['role' => 'kader'],
            $this->bearer($oldToken),
        )
            ->assertOk()
            ->json('data.token');

        $this->assertDatabaseCount('personal_access_tokens', 1);

        $this->app['auth']->forgetGuards();

        $this->getJson('/api/v1/me', $this->bearer($oldToken))
            ->assertUnauthorized();

        $this->app['auth']->forgetGuards();

        $this->getJson('/api/v1/me', $this->bearer($newToken))
            ->assertOk()
            ->assertJsonPath('data.role', 'kader');
    }

    public function test_registrasi_email_sama_boleh_untuk_role_berbeda_tetapi_tidak_untuk_role_sama(): void
    {
        $base = [
            'nama' => 'Malik',
            'email' => 'Malik@Gmail.com',
            'password' => 'Rahasia123',
            'wilayah_posyandu' => 'Posyandu Melati',
            'consent_approved' => true,
        ];

        $this->postJson('/api/v1/auth/register', [...$base, 'role' => 'orang_tua'])
            ->assertCreated();

        $this->postJson('/api/v1/auth/register', [...$base, 'role' => 'kader'])
            ->assertCreated();

        $this->assertDatabaseCount('users', 2);
        $this->assertDatabaseHas('users', ['email' => 'malik@gmail.com', 'role' => 'orang_tua']);
        $this->assertDatabaseHas('users', ['email' => 'malik@gmail.com', 'role' => 'kader']);

        $this->postJson('/api/v1/auth/register', [
            ...$base,
            'email' => 'MALIK@gmail.com',
            'role' => 'orang_tua',
        ])
            ->assertBadRequest()
            ->assertJsonPath('error_code', 'VALIDATION_ERROR')
            ->assertJsonPath('errors.email.0', 'Email sudah digunakan.');

        $this->assertDatabaseCount('users', 2);
    }
}
