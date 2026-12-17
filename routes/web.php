<?php

use App\Http\Controllers\Auth\EmailVerificationController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// NutriTumbuh — halaman statis (hasil migrasi frontend vanilla).
// Proteksi auth menyusul setelah API Sanctum (Fase 1) jadi.
Route::view('/', 'index');
Route::view('/daftar', 'daftar');
Route::view('/login', 'login')->name('login');
Route::view('/forgot-password', 'forgot-password')->name('password.request');
Route::get('/reset-password/{token}', function (Request $request, string $token) {
    return view('reset-password', [
        'token' => $token,
        'email' => (string) $request->query('email', ''),
    ]);
})->name('password.reset');
Route::view('/kebijakan', 'kebijakan');
Route::view('/panduan', 'panduan');

// Verifikasi email: notice, tautan bertanda tangan, sukses, dan kedaluwarsa.
Route::view('/verifikasi-email', 'verifikasi-email')->name('verification.notice');
Route::get('/email/verify/{id}/{hash}', [EmailVerificationController::class, 'verify'])
    ->middleware('throttle:6,1')
    ->name('verification.verify');
Route::view('/email/verified', 'email-verified')->name('verification.verified');
Route::view('/email/verification-expired', 'verifikasi-email-kedaluwarsa')->name('verification.expired');

Route::view('/admin-referensi', 'admin-referensi');

// Alur Kader
Route::view('/data-kader', 'data-kader');
Route::view('/review-kader', 'review-kader');
Route::view('/db-kader', 'db-kader');
Route::view('/perhatian-kader', 'perhatian-kader');
Route::view('/riwayat-kader', 'riwayat-kader');
Route::view('/ukur-kader', 'ukur-kader');

// Alur Orang Tua
Route::view('/data-ortu', 'data-ortu');
Route::view('/data-dirianak', 'data-dirianak');
Route::view('/data-pertumbuhan', 'data-pertumbuhan');
Route::view('/review-ortu', 'review-ortu');
Route::view('/db-ortu', 'db-ortu');
Route::view('/input-ortu', 'input-ortu');
Route::view('/history-ortu', 'history-ortu');
Route::view('/anak-saya', 'anak-saya');
Route::view('/resep-detail', 'resep-detail');
