<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class PasswordResetService
{
    /**
     * @return list<User>
     */
    public function send(string $email): array
    {
        $email = User::normalizeEmail($email);
        $users = $this->accountsByEmail($email);

        if ($users === []) {
            return [];
        }

        $token = Str::random(64);

        DB::transaction(function () use ($email, $token): void {
            DB::table('password_reset_tokens')
                ->whereRaw('LOWER(TRIM(email)) = ?', [$email])
                ->delete();

            DB::table('password_reset_tokens')->updateOrInsert(
                ['email' => $email],
                ['token' => Hash::make($token), 'created_at' => now()],
            );
        });

        $users[0]->notify(new ResetPassword($token));

        return $users;
    }

    /**
     * @return list<User>
     */
    public function reset(string $email, string $token, string $password): array
    {
        $email = User::normalizeEmail($email);

        return DB::transaction(function () use ($email, $token, $password): array {
            $rows = DB::table('password_reset_tokens')
                ->whereRaw('LOWER(TRIM(email)) = ?', [$email])
                ->orderByDesc('created_at')
                ->lockForUpdate()
                ->get();

            $validRow = $rows->first(fn (object $row): bool => $this->tokenIsValid($row, $token));

            if ($validRow === null) {
                return [];
            }

            $users = $this->accountsByEmail($email, lockForUpdate: true);

            if ($users === []) {
                DB::table('password_reset_tokens')
                    ->whereRaw('LOWER(TRIM(email)) = ?', [$email])
                    ->delete();

                return [];
            }

            foreach ($users as $user) {
                $user->forceFill([
                    'password' => $password,
                    'remember_token' => Str::random(60),
                ])->save();

                $user->tokens()->delete();
                DB::table('sessions')->where('user_id', $user->id)->delete();
            }

            DB::table('password_reset_tokens')
                ->whereRaw('LOWER(TRIM(email)) = ?', [$email])
                ->delete();

            return $users;
        });
    }

    /**
     * @return list<User>
     */
    private function accountsByEmail(string $email, bool $lockForUpdate = false): array
    {
        return User::query()
            ->whereNormalizedEmail($email)
            ->orderBy('created_at')
            ->orderBy('id')
            ->when($lockForUpdate, fn ($query) => $query->lockForUpdate())
            ->get()
            ->all();
    }

    private function tokenIsValid(object $row, string $token): bool
    {
        if (! is_string($row->token) || blank($row->created_at)) {
            return false;
        }

        $expiresInSeconds = (int) config('auth.passwords.users.expire', 60) * 60;

        if (Carbon::parse($row->created_at)->addSeconds($expiresInSeconds)->isPast()) {
            return false;
        }

        return Hash::check($token, $row->token);
    }
}
