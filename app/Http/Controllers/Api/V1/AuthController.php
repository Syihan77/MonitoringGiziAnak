<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\ForgotPasswordRequest;
use App\Http\Requests\LoginRequest;
use App\Http\Requests\RegisterRequest;
use App\Http\Requests\ResetPasswordRequest;
use App\Models\User;
use App\Services\OnboardingService;
use App\Support\ApiResponse;
use App\Support\AuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Throwable;

class AuthController extends Controller
{
    public function __construct(private readonly OnboardingService $onboarding) {}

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
        $user = User::where('email', $request->string('email')->toString())->first();

        if ($user === null || ! Hash::check($request->string('password')->toString(), $user->password)) {
            AuditLogger::log(null, 'login_gagal', ['email' => $request->string('email')->toString()]);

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

        $token = $user->createToken('api', ['*'], now()->addHours(24));

        AuditLogger::log($user, 'login');

        return ApiResponse::success(
            [
                'token' => $token->plainTextToken,
                'role' => $user->role,
                'user_id' => $user->id,
            ],
            'Login berhasil',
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

        $email = (string) $validated['email'];
        $ipKey = 'verification-resend:ip:'.$request->ip();
        $accountKey = 'verification-resend:account:'.Str::lower($email);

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

        $user = User::where('email', $email)->first();

        if ($user !== null && ! $user->hasVerifiedEmail()) {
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
        $accountKey = 'forgot-password:account:'.Str::lower($email);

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

        try {
            Password::sendResetLink(['email' => $email]);
        } catch (Throwable $e) {
            report($e);
        }

        AuditLogger::log(User::where('email', $email)->first(), 'reset_password_request');

        return ApiResponse::success(
            [],
            'Jika email terdaftar, tautan reset kata sandi telah dikirim.',
        );
    }

    /**
     * Selesaikan reset; token dihapus broker setelah berhasil.
     */
    public function resetPassword(ResetPasswordRequest $request): JsonResponse
    {
        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (User $user, string $password): void {
                $user->forceFill([
                    'password' => $password,
                    'remember_token' => Str::random(60),
                ])->save();

                $user->tokens()->delete();
                DB::table('sessions')->where('user_id', $user->id)->delete();

                AuditLogger::log($user, 'reset_password');
            },
        );

        if ($status === Password::PASSWORD_RESET) {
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

        return ApiResponse::success(
            [
                'user_id' => $user->id,
                'nama' => $user->nama,
                'email' => $user->email,
                'role' => $user->role,
                'wilayah_posyandu' => $user->wilayah_posyandu,
                'no_telp' => $user->no_telp,
            ],
            'Profil pengguna',
        );
    }
}
