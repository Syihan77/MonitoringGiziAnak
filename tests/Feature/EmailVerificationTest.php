<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\WilayahSeeder;
use DateTimeInterface;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class EmailVerificationTest extends TestCase
{
    use RefreshDatabase;

    private const GENERIC_MESSAGE = 'Jika email terdaftar dan belum terverifikasi, tautan verifikasi telah dikirim.';

    protected function setUp(): void
    {
        parent::setUp();

        // Master wilayah untuk validasi exists pada registrasi.
        $this->seed(WilayahSeeder::class);
    }

    /**
     * @return array<string, mixed>
     */
    private function validPayload(array $overrides = []): array
    {
        return array_merge([
            'nama' => 'Ibu Ratna',
            'email' => 'ratna@example.com',
            'password' => 'Rahasia123',
            'role' => 'orang_tua',
            'wilayah_posyandu' => 'Posyandu Melati',
            'no_telp' => '081234567890',
            'consent_approved' => true,
        ], $overrides);
    }

    private function signedVerificationUrl(
        User $user,
        ?string $hash = null,
        ?DateTimeInterface $expires = null,
    ): string {
        return URL::temporarySignedRoute(
            'verification.verify',
            $expires ?? now()->addMinutes(60),
            [
                'id' => $user->getKey(),
                'hash' => $hash ?? sha1($user->getEmailForVerification()),
            ],
        );
    }

    public function test_register_mengirim_email_verifikasi_dan_akun_belum_terverifikasi(): void
    {
        Notification::fake();

        $this->postJson('/api/v1/auth/register', $this->validPayload())
            ->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.role', 'orang_tua');

        $user = User::where('email', 'ratna@example.com')->firstOrFail();

        $this->assertNull($user->email_verified_at);
        Notification::assertSentTo($user, VerifyEmail::class);
    }

    public function test_login_ditolak_jika_email_belum_terverifikasi(): void
    {
        $user = User::factory()->unverified()->create([
            'email' => 'ratna@example.com',
            'password' => 'Rahasia123',
        ]);

        $this->postJson('/api/v1/auth/login', [
            'email' => 'ratna@example.com',
            'password' => 'Rahasia123',
        ])
            ->assertStatus(403)
            ->assertJsonPath('success', false)
            ->assertJsonPath('error_code', 'EMAIL_NOT_VERIFIED')
            ->assertJsonMissingPath('data.token');

        $this->assertDatabaseCount('personal_access_tokens', 0);
        $this->assertNull($user->fresh()->email_verified_at);
    }

    public function test_tautan_verifikasi_valid_menandai_email_terverifikasi(): void
    {
        $user = User::factory()->unverified()->create();

        $this->get($this->signedVerificationUrl($user))
            ->assertRedirect(route('verification.verified'));

        $this->assertNotNull($user->fresh()->email_verified_at);
    }

    public function test_login_berhasil_setelah_email_terverifikasi(): void
    {
        $user = User::factory()->unverified()->create([
            'email' => 'ratna@example.com',
            'password' => 'Rahasia123',
        ]);

        $this->get($this->signedVerificationUrl($user))
            ->assertRedirect(route('verification.verified'));

        $this->postJson('/api/v1/auth/login', [
            'email' => 'ratna@example.com',
            'password' => 'Rahasia123',
        ])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonStructure(['data' => ['token', 'role', 'user_id']]);

        $this->assertDatabaseCount('personal_access_tokens', 1);
    }

    public function test_tautan_kedaluwarsa_tidak_memverifikasi_email(): void
    {
        $user = User::factory()->unverified()->create();

        $url = $this->signedVerificationUrl($user, null, now()->subMinute());

        $this->get($url)
            ->assertRedirect(route('verification.expired'));

        $this->assertNull($user->fresh()->email_verified_at);
    }

    public function test_tautan_dengan_hash_tidak_cocok_tidak_memverifikasi_email(): void
    {
        $user = User::factory()->unverified()->create();

        // Tanda tangan valid, tetapi hash bukan milik email user.
        $url = $this->signedVerificationUrl($user, sha1('email-lain@example.com'));

        $this->get($url)
            ->assertRedirect(route('verification.expired'));

        $this->assertNull($user->fresh()->email_verified_at);
    }

    public function test_tautan_tidak_dapat_dipakai_untuk_akun_lain(): void
    {
        $userA = User::factory()->unverified()->create();
        $userB = User::factory()->unverified()->create();

        // Ubah id pada URL tanpa menandatangani ulang -> signature tidak valid.
        $url = str_replace(
            '/email/verify/'.$userA->getKey().'/',
            '/email/verify/'.$userB->getKey().'/',
            $this->signedVerificationUrl($userA),
        );

        $this->get($url)
            ->assertRedirect(route('verification.expired'));

        $this->assertNull($userA->fresh()->email_verified_at);
        $this->assertNull($userB->fresh()->email_verified_at);
    }

    public function test_akun_terverifikasi_tidak_perlu_verifikasi_ulang(): void
    {
        $user = User::factory()->create();
        $verifiedAt = $user->email_verified_at;

        $this->get($this->signedVerificationUrl($user))
            ->assertRedirect(route('verification.verified'));

        $this->assertEquals($verifiedAt, $user->fresh()->email_verified_at);
    }

    public function test_resend_mengirim_ulang_untuk_akun_belum_terverifikasi(): void
    {
        Notification::fake();
        $user = User::factory()->unverified()->create(['email' => 'ratna@example.com']);

        $this->postJson('/api/v1/auth/email/verification-notification', [
            'email' => 'ratna@example.com',
        ])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('message', self::GENERIC_MESSAGE);

        Notification::assertSentTo($user, VerifyEmail::class);
    }

    public function test_resend_tidak_mengungkap_email_tidak_terdaftar(): void
    {
        Notification::fake();

        $this->postJson('/api/v1/auth/email/verification-notification', [
            'email' => 'tidak@example.com',
        ])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('message', self::GENERIC_MESSAGE);

        Notification::assertNothingSent();
    }

    public function test_resend_untuk_akun_terverifikasi_tidak_mengirim_email(): void
    {
        Notification::fake();
        $user = User::factory()->create(['email' => 'ratna@example.com']);

        $this->postJson('/api/v1/auth/email/verification-notification', [
            'email' => 'ratna@example.com',
        ])
            ->assertOk()
            ->assertJsonPath('message', self::GENERIC_MESSAGE);

        Notification::assertNotSentTo($user, VerifyEmail::class);
    }

    public function test_resend_rate_limit_429(): void
    {
        Notification::fake();
        User::factory()->unverified()->create(['email' => 'ratna@example.com']);

        $payload = ['email' => 'ratna@example.com'];

        // Batas akun default 3 -> permintaan ke-4 ditolak.
        $this->postJson('/api/v1/auth/email/verification-notification', $payload)->assertOk();
        $this->postJson('/api/v1/auth/email/verification-notification', $payload)->assertOk();
        $this->postJson('/api/v1/auth/email/verification-notification', $payload)->assertOk();

        $this->postJson('/api/v1/auth/email/verification-notification', $payload)
            ->assertStatus(429)
            ->assertJsonPath('success', false)
            ->assertJsonPath('error_code', 'RATE_LIMIT_EXCEEDED');
    }

    public function test_akun_lama_terverifikasi_tetap_bisa_login(): void
    {
        User::factory()->create([
            'email' => 'lama@example.com',
            'password' => 'Rahasia123',
        ]);

        $this->postJson('/api/v1/auth/login', [
            'email' => 'lama@example.com',
            'password' => 'Rahasia123',
        ])
            ->assertOk()
            ->assertJsonStructure(['data' => ['token', 'role', 'user_id']]);
    }
}
