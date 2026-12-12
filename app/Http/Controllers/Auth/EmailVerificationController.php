<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\OnboardingService;
use App\Support\AuditLogger;
use Illuminate\Auth\Events\Verified;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Throwable;

class EmailVerificationController extends Controller
{
    /**
     * Verifikasi email melalui tautan bertanda tangan dari notifikasi Laravel.
     */
    public function verify(
        Request $request,
        string $id,
        string $hash,
        OnboardingService $onboarding,
    ): RedirectResponse {
        if (! $request->hasValidSignature()) {
            return redirect()->route('verification.expired');
        }

        $user = User::find($id);

        if ($user === null || ! hash_equals(sha1($user->getEmailForVerification()), $hash)) {
            return redirect()->route('verification.expired');
        }

        if (! $user->hasVerifiedEmail()) {
            $user->markEmailAsVerified();

            event(new Verified($user));

            AuditLogger::log($user, 'email_verified');
        }

        // Buat data anak/pertumbuhan dari onboarding server. Aman dipanggil
        // berulang: pending dihapus setelah berhasil dimaterialisasi.
        try {
            $onboarding->materialisasi($user);
        } catch (Throwable $e) {
            report($e);
        }

        return redirect()->route('verification.verified');
    }
}
