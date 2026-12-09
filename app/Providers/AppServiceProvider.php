<?php

namespace App\Providers;

use App\Models\Anak;
use App\Policies\AnakPolicy;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::policy(Anak::class, AnakPolicy::class);

        // BUG-16/TC-109: limiter reset password berlapis. Lapisan pertama 10
        // permintaan/menit per kombinasi IP + email (email di-hash agar tidak
        // tersimpan mentah di cache; email kosong/tidak valid dibatasi per IP).
        // Lapisan kedua 60 permintaan/menit per IP agar email berbeda dari IP
        // yang sama tetap dibatasi. Keduanya dikembalikan bersama sehingga
        // dievaluasi sebelum kuota mana pun dinaikkan (tanpa double counting).
        RateLimiter::for('reset-password', function (Request $request) {
            $rawEmail = $request->input('email');
            $email = is_string($rawEmail) ? strtolower(trim($rawEmail)) : '';
            $ip = (string) $request->ip();

            $limits = [];

            if ($email === '' || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
                $limits[] = Limit::perMinute(10)->by('reset-password|ip:'.$ip);
            } else {
                $limits[] = Limit::perMinute(10)->by(
                    'reset-password|ip:'.$ip.'|email:'.hash('sha256', $email),
                );
            }

            $limits[] = Limit::perMinute(60)->by('reset-password|ip-total:'.$ip);

            return $limits;
        });

        ResetPassword::toMailUsing(function ($notifiable, string $token): MailMessage {
            $url = url(route('password.reset', [
                'token' => $token,
                'email' => $notifiable->getEmailForPasswordReset(),
            ], false));

            return (new MailMessage)
                ->subject('Reset Kata Sandi NutriTumbuh')
                ->greeting('Halo '.$notifiable->nama.',')
                ->line('Kami menerima permintaan untuk mereset kata sandi akun NutriTumbuh Anda.')
                ->action('Reset Kata Sandi', $url)
                ->line('Tautan ini berlaku '.(int) config('auth.passwords.users.expire').' menit.')
                ->line('Jika Anda tidak meminta reset, abaikan email ini.');
        });

        VerifyEmail::toMailUsing(function ($notifiable, string $url): MailMessage {
            return (new MailMessage)
                ->subject('Verifikasi Email NutriTumbuh')
                ->greeting('Halo '.$notifiable->nama.',')
                ->line('Terima kasih telah mendaftar di NutriTumbuh.')
                ->line('Klik tombol di bawah untuk memverifikasi alamat email Anda.')
                ->action('Verifikasi Email', $url)
                ->line('Tautan ini berlaku '.(int) config('auth.verification.expire', 60).' menit.')
                ->line('Jika Anda tidak membuat akun, abaikan email ini.');
        });
    }
}
