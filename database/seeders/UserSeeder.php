<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    /**
     * Akun admin awal (registrasi publik hanya untuk orang_tua/kader).
     * Password admin HANYA dari environment (tidak ada default di repo).
     * Set ADMIN_PASSWORD di .env sebelum menjalankan db:seed.
     */
    public function run(): void
    {
        $pw = env('ADMIN_PASSWORD');

        if (! $pw) {
            throw new \RuntimeException('Set ADMIN_PASSWORD di .env sebelum db:seed.');
        }

        $admin = User::firstOrCreate(
            ['email' => 'admin@gizi.local'],
            [
                'nama' => 'Administrator',
                'password' => $pw,
                'role' => User::ROLE_ADMIN,
                'wilayah_posyandu' => null,
                'no_telp' => null,
                'consent_approved' => true,
            ],
        );

        // Akun admin lama/baru selalu dianggap sudah terverifikasi.
        if ($admin->email_verified_at === null) {
            $admin->forceFill(['email_verified_at' => now()])->save();
        }
    }
}
