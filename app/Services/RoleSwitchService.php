<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\PersonalAccessToken;

class RoleSwitchService
{
    public const ABILITY_PREFIX = 'switch_role:';

    public function normalizeEmail(string $email): string
    {
        return User::normalizeEmail($email);
    }

    /**
     * @return list<User>
     */
    public function accountsByEmail(string $email, ?string $role = null): array
    {
        return User::query()
            ->whereNormalizedEmail($email)
            ->when($role !== null && $role !== '', fn ($query) => $query->where('role', $role))
            ->orderBy('created_at')
            ->orderBy('id')
            ->get()
            ->all();
    }

    public function findAccountForLogin(string $email, string $password, ?string $role = null): ?User
    {
        foreach ($this->accountsByEmail($email, $role) as $candidate) {
            if (Hash::check($password, $candidate->password)) {
                return $candidate;
            }
        }

        return null;
    }

    public function findAlternateForLogin(User $user, string $plainPassword): ?User
    {
        if (! $this->isSwitchableRole($user->role)) {
            return null;
        }

        $target = $this->findAlternateAccount($user, $this->oppositeRole($user->role));

        if ($target === null) {
            return null;
        }

        if (! Hash::check($plainPassword, $target->password)) {
            return null;
        }

        return $target;
    }

    public function switchAbility(User $target): string
    {
        return self::ABILITY_PREFIX.$target->id.':'.hash('sha256', (string) $target->password);
    }

    public function hasSwitchAbility(mixed $token, User $target): bool
    {
        if (! $token instanceof PersonalAccessToken) {
            return false;
        }

        $abilities = is_array($token->abilities) ? $token->abilities : [];

        return in_array($this->switchAbility($target), $abilities, true);
    }

    public function switchTargetForToken(User $user, mixed $token, ?string $requestedRole = null): ?User
    {
        if (! $this->isSwitchableRole($user->role)) {
            return null;
        }

        $targetRole = $requestedRole ?? $this->oppositeRole($user->role);

        if (! $this->isSwitchableRole($targetRole) || $targetRole === $user->role) {
            return null;
        }

        $target = $this->findAlternateAccount($user, $targetRole);

        if ($target === null || ! $this->hasSwitchAbility($token, $target)) {
            return null;
        }

        return $target;
    }

    public function isSwitchableRole(string $role): bool
    {
        return in_array($role, [User::ROLE_ORANG_TUA, User::ROLE_KADER], true);
    }

    public function oppositeRole(string $role): string
    {
        return $role === User::ROLE_ORANG_TUA ? User::ROLE_KADER : User::ROLE_ORANG_TUA;
    }

    private function findAlternateAccount(User $user, string $targetRole): ?User
    {
        return User::query()
            ->whereNormalizedEmail((string) $user->email)
            ->where('role', $targetRole)
            ->whereKeyNot($user->getKey())
            ->whereNotNull('email_verified_at')
            ->first();
    }
}
