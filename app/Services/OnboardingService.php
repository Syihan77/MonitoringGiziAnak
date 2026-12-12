<?php

namespace App\Services;

use App\Models\Anak;
use App\Models\PendingOnboarding;
use App\Models\User;
use App\Support\AuditLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

class OnboardingService
{
    public function __construct(
        private readonly AnakService $anakService,
        private readonly PertumbuhanService $pertumbuhanService,
    ) {}

    /**
     * @param  array<string, mixed>  $anak
     * @param  array<string, mixed>|null  $pertumbuhan
     */
    public function simpan(User $user, array $anak, ?array $pertumbuhan): PendingOnboarding
    {
        return PendingOnboarding::updateOrCreate(
            ['user_id' => $user->id],
            ['anak' => $anak, 'pertumbuhan' => $pertumbuhan],
        );
    }

    public function materialisasi(User $user): ?Anak
    {
        return DB::transaction(function () use ($user) {
            $pending = PendingOnboarding::query()
                ->where('user_id', $user->id)
                ->lockForUpdate()
                ->first();

            if ($pending === null) {
                return null;
            }

            $data = $pending->anak;
            $pantangan = is_array($data['pantangan'] ?? null) ? $data['pantangan'] : [];
            unset($data['pantangan']);

            $anak = Anak::create([
                'user_id' => $user->id,
                'nama' => $data['nama'],
                'tanggal_lahir' => $data['tanggal_lahir'],
                'jenis_kelamin' => $data['jenis_kelamin'],
                'alamat' => $data['alamat'] ?? null,
            ]);

            $this->anakService->simpanPantangan($anak, $pantangan);

            if (is_array($pending->pertumbuhan) && $pending->pertumbuhan !== []) {
                try {
                    $this->pertumbuhanService->catat($anak, $pending->pertumbuhan, $user);
                } catch (InvalidArgumentException|ValidationException $e) {
                    report($e);
                }
            }

            AuditLogger::log($user, 'anak_create', [
                'anak_id' => $anak->id,
                'sumber' => 'onboarding',
            ]);

            $pending->delete();

            return $anak;
        });
    }
}
