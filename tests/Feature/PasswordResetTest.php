<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    private const GENERIC_MESSAGE = 'Jika email terdaftar, tautan reset kata sandi telah dikirim.';

    private function requestReset(string $email)
    {
        return $this->postJson('/api/v1/auth/forgot-password', ['email' => $email]);
    }

    private function captureToken(User $user): string
    {
        $token = null;

        Notification::assertSentTo($user, ResetPassword::class, function ($notification) use (&$token) {
            $token = $notification->token;

            return true;
        });

        return (string) $token;
    }

    /**
     * @return array<string, string>
     */
    private function resetPayload(string $email, string $token, string $password = 'Baru12345'): array
    {
        return [
            'email' => $email,
            'token' => $token,
            'password' => $password,
            'password_confirmation' => $password,
        ];
    }

    public function test_forgot_password_known_email_mengirim_notifikasi_dan_token_ter_hash(): void
    {
        Notification::fake();
        $user = User::factory()->create(['email' => 'ratna@example.com']);

        $this->requestReset('ratna@example.com')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('message', self::GENERIC_MESSAGE);

        $raw = $this->captureToken($user);
        $this->assertNotSame('', $raw);

        $row = DB::table('password_reset_tokens')->where('email', 'ratna@example.com')->first();
        $this->assertNotNull($row);
        $this->assertNotSame($raw, $row->token);
        $this->assertTrue(Hash::check($raw, $row->token));
    }

    public function test_forgot_password_unknown_email_memberi_respons_sama_dan_tidak_mengirim(): void
    {
        Notification::fake();

        $this->requestReset('tidak@example.com')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('message', self::GENERIC_MESSAGE);

        Notification::assertNothingSent();
        $this->assertDatabaseCount('password_reset_tokens', 0);
    }

    public function test_forgot_password_known_dan_unknown_memberi_respons_identik(): void
    {
        Notification::fake();
        User::factory()->create(['email' => 'ratna@example.com']);

        $known = $this->requestReset('ratna@example.com');
        $unknown = $this->requestReset('tidak@example.com');

        $known->assertOk();
        $unknown->assertOk();
        $this->assertSame($known->json(), $unknown->json());
    }

    public function test_reset_valid_memperbarui_password_dan_mencabut_token(): void
    {
        Notification::fake();
        $user = User::factory()->create([
            'email' => 'ratna@example.com',
            'password' => 'Rahasia123',
        ]);
        $user->createToken('api', ['*'], now()->addHours(24));

        $this->requestReset('ratna@example.com')->assertOk();
        $raw = $this->captureToken($user);

        $this->postJson('/api/v1/auth/reset-password', $this->resetPayload('ratna@example.com', $raw))
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('message', 'Kata sandi berhasil diperbarui. Silakan masuk kembali.');

        $this->assertTrue(Hash::check('Baru12345', $user->fresh()->password));
        $this->assertDatabaseMissing('password_reset_tokens', ['email' => 'ratna@example.com']);
        $this->assertDatabaseCount('personal_access_tokens', 0);

        $this->postJson('/api/v1/auth/login', [
            'email' => 'ratna@example.com',
            'password' => 'Rahasia123',
        ])->assertUnauthorized();

        $this->postJson('/api/v1/auth/login', [
            'email' => 'ratna@example.com',
            'password' => 'Baru12345',
        ])->assertOk();
    }

    public function test_reset_token_kedaluwarsa_ditolak(): void
    {
        Notification::fake();
        $user = User::factory()->create([
            'email' => 'ratna@example.com',
            'password' => 'Rahasia123',
        ]);

        $this->requestReset('ratna@example.com')->assertOk();
        $raw = $this->captureToken($user);

        DB::table('password_reset_tokens')
            ->where('email', 'ratna@example.com')
            ->update(['created_at' => now()->subMinutes(61)]);

        $this->postJson('/api/v1/auth/reset-password', $this->resetPayload('ratna@example.com', $raw))
            ->assertStatus(400)
            ->assertJsonPath('error_code', 'INVALID_RESET_TOKEN');

        $this->assertTrue(Hash::check('Rahasia123', $user->fresh()->password));
    }

    public function test_reset_token_tidak_bisa_dipakai_ulang(): void
    {
        Notification::fake();
        $user = User::factory()->create([
            'email' => 'ratna@example.com',
            'password' => 'Rahasia123',
        ]);

        $this->requestReset('ratna@example.com')->assertOk();
        $raw = $this->captureToken($user);

        $this->postJson('/api/v1/auth/reset-password', $this->resetPayload('ratna@example.com', $raw))
            ->assertOk();

        $this->postJson('/api/v1/auth/reset-password', $this->resetPayload('ratna@example.com', $raw))
            ->assertStatus(400)
            ->assertJsonPath('error_code', 'INVALID_RESET_TOKEN');

        $this->assertTrue(Hash::check('Baru12345', $user->fresh()->password));
    }

    public function test_reset_password_lemah_ditolak_dengan_aturan_registrasi(): void
    {
        Notification::fake();
        $user = User::factory()->create([
            'email' => 'ratna@example.com',
            'password' => 'Rahasia123',
        ]);

        $this->requestReset('ratna@example.com')->assertOk();
        $raw = $this->captureToken($user);

        $this->postJson('/api/v1/auth/reset-password', $this->resetPayload('ratna@example.com', $raw, 'lemah'))
            ->assertBadRequest()
            ->assertJsonPath('error_code', 'VALIDATION_ERROR');

        $this->assertTrue(Hash::check('Rahasia123', $user->fresh()->password));
        $this->assertDatabaseHas('password_reset_tokens', ['email' => 'ratna@example.com']);
    }

    public function test_reset_dengan_email_tidak_dikenal_ditolak_generik(): void
    {
        $this->postJson('/api/v1/auth/reset-password', $this->resetPayload('tidak@example.com', 'token-palsu'))
            ->assertStatus(400)
            ->assertJsonPath('error_code', 'INVALID_RESET_TOKEN');
    }

    public function test_forgot_password_email_duplikat_mengirim_satu_notifikasi_dan_reset_semua_akun(): void
    {
        Notification::fake();

        $parent = User::factory()->create([
            'email' => 'ratna@example.com',
            'password' => 'Lama12345',
        ]);
        $kader = User::factory()->kader()->create([
            'email' => 'ratna@example.com',
            'password' => 'Lama12345',
        ]);

        $parent->createToken('api', ['*'], now()->addHours(24));
        $kader->createToken('api', ['*'], now()->addHours(24));

        DB::table('sessions')->insert([
            [
                'id' => 'sesi-ortu',
                'user_id' => $parent->id,
                'ip_address' => '127.0.0.1',
                'user_agent' => 'test',
                'payload' => '',
                'last_activity' => now()->timestamp,
            ],
            [
                'id' => 'sesi-kader',
                'user_id' => $kader->id,
                'ip_address' => '127.0.0.1',
                'user_agent' => 'test',
                'payload' => '',
                'last_activity' => now()->timestamp,
            ],
        ]);

        $this->requestReset(' RATNA@Example.com ')->assertOk();

        Notification::assertSentTimes(ResetPassword::class, 1);
        $notification = Notification::sent($parent, ResetPassword::class)
            ->merge(Notification::sent($kader, ResetPassword::class))
            ->first();
        $this->assertNotNull($notification);

        $raw = (string) $notification->token;
        $this->assertDatabaseHas('password_reset_tokens', ['email' => 'ratna@example.com']);

        $this->postJson(
            '/api/v1/auth/reset-password',
            $this->resetPayload('RATNA@EXAMPLE.COM', $raw),
        )
            ->assertOk()
            ->assertJsonPath('message', 'Kata sandi berhasil diperbarui. Silakan masuk kembali.');

        $this->assertTrue(Hash::check('Baru12345', $parent->fresh()->password));
        $this->assertTrue(Hash::check('Baru12345', $kader->fresh()->password));
        $this->assertDatabaseCount('personal_access_tokens', 0);
        $this->assertDatabaseCount('sessions', 0);
        $this->assertDatabaseCount('password_reset_tokens', 0);
        $this->assertSame(2, DB::table('audit_logs')->where('aksi', 'reset_password')->count());

        $this->postJson('/api/v1/auth/login', [
            'email' => 'ratna@example.com',
            'password' => 'Baru12345',
            'role' => 'orang_tua',
        ])->assertOk();

        $this->postJson('/api/v1/auth/login', [
            'email' => 'ratna@example.com',
            'password' => 'Baru12345',
            'role' => 'kader',
        ])->assertOk();
    }

    public function test_forgot_dan_reset_password_menormalisasi_email_lama_uppercase(): void
    {
        Notification::fake();
        $user = User::factory()->create([
            'email' => 'Ratna@Example.COM',
            'password' => 'Rahasia123',
        ]);

        $this->requestReset(' ratna@example.com ')
            ->assertOk()
            ->assertJsonPath('message', self::GENERIC_MESSAGE);

        Notification::assertSentTo($user, ResetPassword::class);
        $raw = $this->captureToken($user);

        $this->assertDatabaseHas('password_reset_tokens', ['email' => 'ratna@example.com']);

        $this->postJson(
            '/api/v1/auth/reset-password',
            $this->resetPayload(' RATNA@Example.com ', $raw),
        )->assertOk();

        $this->assertTrue(Hash::check('Baru12345', $user->fresh()->password));

        $this->postJson('/api/v1/auth/login', [
            'email' => 'RATNA@EXAMPLE.COM',
            'password' => 'Baru12345',
        ])->assertOk();
    }

    public function test_forgot_password_dibatasi_per_akun(): void
    {
        Notification::fake();
        User::factory()->create(['email' => 'ratna@example.com']);

        for ($i = 0; $i < 3; $i++) {
            $this->requestReset('ratna@example.com')->assertOk();
        }

        $this->requestReset('ratna@example.com')
            ->assertStatus(429)
            ->assertJsonPath('error_code', 'RATE_LIMIT_EXCEEDED');
    }

    public function test_forgot_password_dibatasi_per_ip(): void
    {
        Notification::fake();

        for ($i = 0; $i < 5; $i++) {
            $this->requestReset("user{$i}@example.com")->assertOk();
        }

        $this->requestReset('user5@example.com')
            ->assertStatus(429)
            ->assertJsonPath('error_code', 'RATE_LIMIT_EXCEEDED');
    }

    public function test_email_reset_memakai_url_halaman_reset(): void
    {
        $user = User::factory()->make([
            'email' => 'ratna@example.com',
            'nama' => 'Ratna',
        ]);

        $mail = (new ResetPassword('token-uji'))->toMail($user);

        $this->assertSame('Reset Kata Sandi NutriTumbuh', $mail->subject);
        $this->assertStringContainsString('/reset-password/token-uji', $mail->actionUrl);
        $this->assertStringContainsString('email=ratna%40example.com', $mail->actionUrl);
    }

    public function test_halaman_forgot_dan_reset_dapat_dibuka(): void
    {
        $this->withoutVite();

        $this->get('/forgot-password')
            ->assertOk()
            ->assertSee('Lupa Kata Sandi');

        $this->get('/reset-password/contoh-token?email=ratna@example.com')
            ->assertOk()
            ->assertSee('contoh-token')
            ->assertSee('ratna@example.com');
    }
}
