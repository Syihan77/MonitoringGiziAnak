<?php

namespace App\Providers;

use App\Models\Anak;
use App\Policies\AnakPolicy;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Facades\Gate;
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
