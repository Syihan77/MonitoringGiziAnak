<?php

namespace App\Providers;

use App\Models\Anak;
use App\Policies\AnakPolicy;
use Illuminate\Auth\Notifications\ResetPassword;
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

        // BUG-16/TC-109: limiter reset password terpisah, 10 permintaan/menit
        // berdasarkan kombinasi IP + email. Email di-hash agar tidak tersimpan
        // mentah di cache; email kosong/tidak valid dibatasi per IP saja.
        RateLimiter::for('reset-password', function (Request $request) {
            $rawEmail = $request->input('email');
            $email = is_string($rawEmail) ? strtolower(trim($rawEmail)) : '';
            $ip = (string) $request->ip();

            if ($email === '' || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
                return Limit::perMinute(10)->by('reset-password|ip:'.$ip);
            }

            return Limit::perMinute(10)->by(
                'reset-password|ip:'.$ip.'|email:'.hash('sha256', $email),
            );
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
    }
}
