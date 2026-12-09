<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class ResetPasswordRateLimitTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();
    }

    /**
     * @return array<string, string>
     */
    private function resetPayload(string $email, string $token = 'token-palsu'): array
    {
        return [
            'email' => $email,
            'token' => $token,
            'password' => 'Baru12345',
            'password_confirmation' => 'Baru12345',
        ];
    }

    private function requestReset(string $email, string $ip = '127.0.0.1')
    {
        return $this->withServerVariables(['REMOTE_ADDR' => $ip])
            ->postJson('/api/v1/auth/reset-password', $this->resetPayload($email));
    }

    public function test_kurang_dari_batas_tidak_ditolak_rate_limiter(): void
    {
        $this->requestReset('ratna@example.com')
            ->assertStatus(400)
            ->assertJsonPath('error_code', 'INVALID_RESET_TOKEN');
    }

    public function test_sepuluh_request_diizinkan_dan_kesebelas_429(): void
    {
        for ($i = 0; $i < 10; $i++) {
            $this->requestReset('ratna@example.com')
                ->assertStatus(400)
                ->assertJsonPath('error_code', 'INVALID_RESET_TOKEN');
        }

        $res = $this->requestReset('ratna@example.com');

        $res->assertStatus(429)
            ->assertJsonPath('success', false)
            ->assertJsonPath('error_code', 'RATE_LIMIT_EXCEEDED')
            ->assertJsonStructure(['success', 'error_code', 'message'])
            ->assertHeader('Retry-After')
            ->assertHeader('X-RateLimit-Limit', '10');

        $this->assertStringContainsString('Terlalu banyak permintaan', (string) $res->json('message'));
    }

    public function test_aktivitas_api_lain_tidak_mengurangi_kuota_reset_password(): void
    {
        for ($i = 0; $i < 121; $i++) {
            $ping = $this->getJson('/api/v1/ping');
        }

        $ping->assertStatus(429)
            ->assertJsonPath('error_code', 'RATE_LIMIT_EXCEEDED');

        $this->requestReset('ratna@example.com')
            ->assertStatus(400)
            ->assertJsonPath('error_code', 'INVALID_RESET_TOKEN');
    }

    public function test_ip_sama_email_berbeda_penghitung_terpisah(): void
    {
        for ($i = 0; $i < 10; $i++) {
            $this->requestReset('ratna@example.com')->assertStatus(400);
        }

        $this->requestReset('ratna@example.com')
            ->assertStatus(429)
            ->assertJsonPath('error_code', 'RATE_LIMIT_EXCEEDED');

        $this->requestReset('budi@example.com')
            ->assertStatus(400)
            ->assertJsonPath('error_code', 'INVALID_RESET_TOKEN');
    }

    public function test_ip_berbeda_email_sama_penghitung_terpisah(): void
    {
        for ($i = 0; $i < 10; $i++) {
            $this->requestReset('ratna@example.com', '10.0.1.1')->assertStatus(400);
        }

        $this->requestReset('ratna@example.com', '10.0.1.1')
            ->assertStatus(429);

        $this->requestReset('ratna@example.com', '10.0.1.2')
            ->assertStatus(400)
            ->assertJsonPath('error_code', 'INVALID_RESET_TOKEN');
    }

    public function test_email_kosong_atau_invalid_tetap_dibatasi_per_ip(): void
    {
        $emails = ['', 'bukan-email', '', 'bukan-email', '', 'bukan-email', '', 'bukan-email', '', 'bukan-email'];

        foreach ($emails as $email) {
            $this->requestReset($email)
                ->assertStatus(400)
                ->assertJsonPath('error_code', 'VALIDATION_ERROR');
        }

        $this->requestReset('bukan-email-lagi')
            ->assertStatus(429)
            ->assertJsonPath('error_code', 'RATE_LIMIT_EXCEEDED');
    }

    public function test_setelah_periode_limiter_berakhir_dapat_request_lagi(): void
    {
        for ($i = 0; $i < 10; $i++) {
            $this->requestReset('ratna@example.com')->assertStatus(400);
        }

        $this->requestReset('ratna@example.com')->assertStatus(429);

        $this->travel(61)->seconds();

        $this->requestReset('ratna@example.com')
            ->assertStatus(400)
            ->assertJsonPath('error_code', 'INVALID_RESET_TOKEN');
    }

    public function test_email_berbeda_dari_ip_sama_dibatasi_total_60_per_menit(): void
    {
        for ($i = 1; $i <= 60; $i++) {
            $this->requestReset("pengguna{$i}@example.com")
                ->assertStatus(400)
                ->assertJsonPath('error_code', 'INVALID_RESET_TOKEN');
        }

        $res = $this->requestReset('pengguna61@example.com');

        $res->assertStatus(429)
            ->assertJsonPath('success', false)
            ->assertJsonPath('error_code', 'RATE_LIMIT_EXCEEDED')
            ->assertJsonStructure(['success', 'error_code', 'message'])
            ->assertHeader('Retry-After')
            ->assertHeader('X-RateLimit-Limit', '60');

        $this->assertStringContainsString('Terlalu banyak permintaan', (string) $res->json('message'));
    }

    public function test_ip_berbeda_memiliki_penghitung_total_terpisah(): void
    {
        for ($i = 1; $i <= 60; $i++) {
            $this->requestReset("pengguna{$i}@example.com", '10.2.0.1')->assertStatus(400);
        }

        $this->requestReset('pengguna61@example.com', '10.2.0.1')->assertStatus(429);

        $this->requestReset('pengguna61@example.com', '10.2.0.2')
            ->assertStatus(400)
            ->assertJsonPath('error_code', 'INVALID_RESET_TOKEN');
    }

    public function test_total_per_ip_pulih_setelah_periode_limiter_berakhir(): void
    {
        for ($i = 1; $i <= 60; $i++) {
            $this->requestReset("pengguna{$i}@example.com", '10.3.0.1')->assertStatus(400);
        }

        $this->requestReset('pengguna61@example.com', '10.3.0.1')->assertStatus(429);

        $this->travel(61)->seconds();

        $this->requestReset('pengguna61@example.com', '10.3.0.1')
            ->assertStatus(400)
            ->assertJsonPath('error_code', 'INVALID_RESET_TOKEN');
    }
}
