<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\ForgotPasswordRequest;
use App\Http\Requests\LoginRequest;
use App\Http\Requests\RegisterRequest;
use App\Http\Requests\ResetPasswordRequest;
use App\Models\User;
use App\Services\OnboardingService;
use App\Services\PasswordResetService;
use App\Services\RoleSwitchService;
use App\Support\ApiResponse;
use App\Support\AuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Laravel\Sanctum\PersonalAccessToken;
use Throwable;

class AuthController extends Controller
{
    public function __construct(
        private readonly OnboardingService $onboarding,
        private readonly RoleSwitchService $roleSwitch,
        private readonly PasswordResetService $passwordReset,
    ) {}

    /**
     * SKPL-F-01: registrasi akun orang tua / kader.
     */
    public function register(RegisterRequest $request): JsonResponse
    {
        // Consent dicek eksplisit agar selalu 400 CONSENT_REQUIRED (SKPL §5.4.11).
        if (! $request->boolean('consent_approved')) {
            return ApiResponse::error(
                'CONSENT_REQUIRED',
                'Registrasi ditolak karena persetujuan pengolahan data belum diberikan.',
                400,
            );
        }

        $data = $request->validated();
        $anak = $data['anak'] ?? null;
        $pertumbuhan = $data['pertumbuhan'] ?? null;
        unset($data['anak'], $data['pertumbuhan']);

        $user = DB::transaction(function () use ($data, $anak, $pertumbuhan) {
            $user = User::create($data);

            // Simpan onboarding sementara di server. Materialisasi dilakukan
            // setelah email terverifikasi atau saat login berikutnya.
            if ($user->isOrangTua() && is_array($anak) && $anak !== []) {
                $this->onboarding->simpan(
                    $user,
                    $anak,
                    is_array($pertumbuhan) ? $pertumbuhan : null,
                );
            }

            return $user;
        });

        // Kirim setelah akun tersimpan; kegagalan pengiriman tidak membatalkan akun.
        try {
            $user->sendEmailVerificationNotification();
        } catch (Throwable $e) {
            report($e);
        }

        AuditLogger::log($user, 'register', ['role' => $user->role]);

        return ApiResponse::success(
            ['user_id' => $user->id, 'role' => $user->role],
            'Registrasi berhasil',
            201,
        );
    }

    /**
     * SKPL-F-02: login, terbitkan token Sanctum 24 jam.
     */
    public function login(LoginRequest $request): JsonResponse
    {
        $email = User::normalizeEmail($request->string('email')->toString());
        $password = $request->string('password')->toString();
        $role = $request->input('role');

        $user = $this->roleSwitch->findAccountForLogin(
            $email,
            $password,
            is_string($role) && $role !== '' ? $role : null,
        );

        if ($user === null) {
            AuditLogger::log(null, 'login_gagal', ['email' => $email]);

            return ApiResponse::error(
                'INVALID_CREDENTIALS',
                'Email atau password salah',
                401,
            );
        }

        // Akun belum terverifikasi tidak memperoleh token autentikasi.
        if (! $user->hasVerifiedEmail()) {
            AuditLogger::log($user, 'login_email_belum_verifikasi');

            return ApiResponse::error(
                'EMAIL_NOT_VERIFIED',
                'Email Anda belum terverifikasi. Silakan periksa kotak masuk atau minta tautan verifikasi baru.',
                403,
            );
        }

        // Retry materialisasi onboarding bila verifikasi sempat gagal.
        try {
            $this->onboarding->materialisasi($user);
        } catch (Throwable $e) {
            report($e);
        }

        $switchTarget = $this->roleSwitch->findAlternateForLogin($user, $password);
        $abilities = ['*'];

        if ($switchTarget !== null) {
            $abilities[] = $this->roleSwitch->switchAbility($switchTarget);
        }

        $token = $user->createToken('api', $abilities, now()->addHours(24));

        AuditLogger::log($user, 'login');

        return ApiResponse::success(
            [
                'token' => $token->plainTextToken,
                'role' => $user->role,
                'user_id' => $user->id,
                'can_switch_role' => $switchTarget !== null,
                'switch_role' => $switchTarget?->role,
            ],
            'Login berhasil',
        );
    }

    /**
     * Berpindah peran tanpa login ulang hanya jika token membawa bukti
     * verifikasi akun lain dengan email sama, role target, terverifikasi,
     * dan password yang sama saat login.
     */
    public function switchRole(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'role' => ['required', 'in:orang_tua,kader'],
        ]);

        $user = $request->user();
        $targetRole = (string) $validated['role'];

        if (! $this->roleSwitch->isSwitchableRole($user->role)) {
            return ApiResponse::error(
                'FORBIDDEN_RESOURCE',
                'Akses peran tersebut tidak tersedia untuk akun ini.',
                403,
            );
        }

        $currentToken = $user->currentAccessToken();

        if (! $currentToken instanceof PersonalAccessToken) {
            return ApiResponse::error(
                'FORBIDDEN_RESOURCE',
                'Akses peran tersebut tidak tersedia untuk akun ini.',
                403,
            );
        }

        $rotated = DB::transaction(function () use ($user, $currentToken, $targetRole): ?array {
            $lockedToken = PersonalAccessToken::query()
                ->whereKey($currentToken->getKey())
                ->where('tokenable_type', $user->getMorphClass())
                ->where('tokenable_id', $user->getKey())
                ->lockForUpdate()
                ->first();

            if ($lockedToken === null) {
                return null;
            }

            $target = $this->roleSwitch->switchTargetForToken($user, $lockedToken, $targetRole);

            if ($target === null) {
                return null;
            }

            $newToken = $target->createToken(
                'api',
                ['*', $this->roleSwitch->switchAbility($user)],
                now()->addHours(24),
            );

            $lockedToken->delete();

            AuditLogger::log($target, 'switch_role', [
                'dari_user_id' => $user->id,
                'dari_role' => $user->role,
                'ke_role' => $target->role,
            ]);

            return [$target, $newToken];
        });

        if ($rotated === null) {
            return ApiResponse::error(
                'FORBIDDEN_RESOURCE',
                'Akses peran tersebut tidak tersedia untuk akun ini.',
                403,
            );
        }

        [$target, $newToken] = $rotated;

        return ApiResponse::success(
            [
                'token' => $newToken->plainTextToken,
                'role' => $target->role,
                'user_id' => $target->id,
                'can_switch_role' => true,
                'switch_role' => $user->role,
            ],
            'Berpindah peran berhasil',
        );
    }

    /**
     * Kirim ulang tautan verifikasi tanpa membocorkan keberadaan akun.
     */
    public function resendVerificationEmail(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email:rfc', 'max:100'],
        ]);

        $email = User::normalizeEmail((string) $validated['email']);
        $ipKey = 'verification-resend:ip:'.$request->ip();
        $accountKey = 'verification-resend:account:'.$email;

        $ipLimit = (int) config('auth.verification.resend_ip_limit', 5);
        $accountLimit = (int) config('auth.verification.resend_account_limit', 3);

        if (RateLimiter::tooManyAttempts($ipKey, $ipLimit)
            || RateLimiter::tooManyAttempts($accountKey, $accountLimit)) {
            return ApiResponse::error(
                'RATE_LIMIT_EXCEEDED',
                'Terlalu banyak permintaan. Coba lagi nanti.',
                429,
            );
        }

        RateLimiter::hit($ipKey, (int) config('auth.verification.resend_ip_decay', 60));
        RateLimiter::hit($accountKey, (int) config('auth.verification.resend_account_decay', 900));

        $users = User::query()
            ->whereNormalizedEmail($email)
            ->whereNull('email_verified_at')
            ->orderBy('created_at')
            ->orderBy('id')
            ->get();

        foreach ($users as $user) {
            try {
                $user->sendEmailVerificationNotification();
            } catch (Throwable $e) {
                report($e);
            }

            AuditLogger::log($user, 'email_verification_resend');
        }

        return ApiResponse::success(
            [],
            'Jika email terdaftar dan belum terverifikasi, tautan verifikasi telah dikirim.',
        );
    }

    /**
     * Kirim tautan reset tanpa membocorkan keberadaan akun.
     */
    public function forgotPassword(ForgotPasswordRequest $request): JsonResponse
    {
        $email = $request->string('email')->toString();
        $ipKey = 'forgot-password:ip:'.$request->ip();
        $accountKey = 'forgot-password:account:'.$email;

        $ipLimit = (int) config('auth.passwords.users.reset_ip_limit', 5);
        $accountLimit = (int) config('auth.passwords.users.reset_account_limit', 3);

        if (RateLimiter::tooManyAttempts($ipKey, $ipLimit)
            || RateLimiter::tooManyAttempts($accountKey, $accountLimit)) {
            return ApiResponse::error(
                'RATE_LIMIT_EXCEEDED',
                'Terlalu banyak permintaan reset. Coba lagi nanti.',
                429,
            );
        }

        RateLimiter::hit($ipKey, (int) config('auth.passwords.users.reset_ip_decay', 60));
        RateLimiter::hit($accountKey, (int) config('auth.passwords.users.reset_account_decay', 900));

        $users = [];

        try {
            $users = $this->passwordReset->send($email);
        } catch (Throwable $e) {
            report($e);
        }

        if ($users === []) {
            $users = User::query()->whereNormalizedEmail($email)->get()->all();
        }

        if ($users === []) {
            AuditLogger::log(null, 'reset_password_request');
        }

        foreach ($users as $user) {
            AuditLogger::log($user, 'reset_password_request');
        }

        return ApiResponse::success(
            [],
            'Jika email terdaftar, tautan reset kata sandi telah dikirim.',
        );
    }

    /**
     * Selesaikan reset untuk seluruh akun dengan email yang sama.
     */
    public function resetPassword(ResetPasswordRequest $request): JsonResponse
    {
        $data = $request->validated();
        $users = $this->passwordReset->reset(
            (string) $data['email'],
            (string) $data['token'],
            (string) $data['password'],
        );

        if ($users !== []) {
            foreach ($users as $user) {
                AuditLogger::log($user, 'reset_password');
            }

            return ApiResponse::success(
                [],
                'Kata sandi berhasil diperbarui. Silakan masuk kembali.',
            );
        }

        return ApiResponse::error(
            'INVALID_RESET_TOKEN',
            'Tautan reset tidak valid atau sudah kedaluwarsa. Minta tautan baru.',
            400,
        );
    }

    public function logout(Request $request): JsonResponse
    {
        $user = $request->user();
        $request->user()->currentAccessToken()->delete();

        AuditLogger::log($user, 'logout');

        return ApiResponse::success([], 'Logout berhasil');
    }

    public function me(Request $request): JsonResponse
    {
        $user = $request->user();
        $switchTarget = $this->roleSwitch->switchTargetForToken(
            $user,
            $user->currentAccessToken(),
        );

        return ApiResponse::success(
            [
                'user_id' => $user->id,
                'nama' => $user->nama,
                'email' => $user->email,
                'role' => $user->role,
                'wilayah_posyandu' => $user->wilayah_posyandu,
                'no_telp' => $user->no_telp,
                'can_switch_role' => $switchTarget !== null,
                'switch_role' => $switchTarget?->role,
            ],
            'Profil pengguna',
        );
    }
}
