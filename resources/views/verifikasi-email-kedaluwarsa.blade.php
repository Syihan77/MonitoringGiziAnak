<!DOCTYPE html>
<html lang="id">
<head>
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta charset="utf-8">
<meta name="description" content="Tautan verifikasi kedaluwarsa atau tidak valid">
<title>Tautan Verifikasi Kedaluwarsa | NutriTumbuh</title>
    @vite(['resources/css/globals.css', 'resources/css/styleguide.css', 'resources/css/login.css'])
    @vite(['resources/js/api.js'])
    <style>
      .verif-main .container { top: calc(50.00% - 340px); }
      .verif-warning-box { width: 100%; padding: 14px 16px; border: 1px solid #fecaca; background: #fef2f2; border-radius: 12px; color: #991b1b; font-size: 14px; line-height: 1.5; }
      .verif-note { font-size: 13px; color: #4b5563; line-height: 1.6; margin: 0; }
      .verif-status { display: none; font-size: 14px; line-height: 1.5; margin: 0; }
      .verif-email-row { display: flex; flex-direction: column; gap: 6px; width: 100%; }
      .verif-email-row input { width: 100%; padding: 12px 14px; border: 1px solid #d1d5db; border-radius: 10px; font-size: 14px; }
      .verif-footer { display: flex; flex-direction: column; gap: 6px; width: 100%; font-size: 14px; }
      .verif-footer a { color: #0b7a3e; font-weight: 600; }
    </style>
</head>
<body>
<main class="login verif-main" aria-labelledby="page-title">
<div class="rectangle" aria-hidden="true"></div>
<section class="container" aria-label="Tautan verifikasi kedaluwarsa atau tidak valid">
<img
        class="whatsapp-image"
        src="/img/NutrisiTumbuh-Logo.png"
        alt="Logo NutriTumbuh"
        width="449"
        height="170"
      >
<header class="desktop-welcome">
<div class="div">
<h1 class="text-wrapper" id="page-title">Tautan Tidak Valid</h1>
</div>
<div class="div">
<p class="p">Tautan verifikasi sudah kedaluwarsa atau tidak valid.</p>
</div>
</header>

<div class="verif-warning-box">
  Jangan khawatir. Anda dapat meminta tautan verifikasi baru menggunakan email yang Anda daftarkan.
</div>

<div class="verif-email-row">
  <label class="label" for="verif-email">Email terdaftar</label>
  <input id="verif-email" type="email" placeholder="contoh@email.com" autocomplete="email">
</div>

<button class="submit-button-button" type="button" id="btn-resend">
  <span class="text-3">Kirim Tautan Verifikasi Baru</span>
</button>

<p class="verif-status" id="verif-status" role="status"></p>

<p class="verif-note">
  Demi keamanan, kami tidak memberi tahu apakah suatu email terdaftar. Periksa kotak masuk dan folder spam setelah meminta tautan baru.
</p>

<footer class="verif-footer">
  <a href="/login">Kembali ke halaman masuk</a>
  <a href="/">Kembali ke halaman utama</a>
</footer>
</section>
</main>
<script>
  document.addEventListener('DOMContentLoaded', () => {
    const emailInput = document.getElementById('verif-email');
    const btnResend = document.getElementById('btn-resend');
    const status = document.getElementById('verif-status');

    const emailTersimpan = (localStorage.getItem('regEmail') || '').trim();
    if (emailTersimpan) emailInput.value = emailTersimpan;

    const tampilStatus = (pesan, warna) => {
      status.textContent = pesan;
      status.style.color = warna;
      status.style.display = 'block';
    };

    btnResend.addEventListener('click', async () => {
      const email = (emailInput.value || '').trim();

      if (!email) {
        tampilStatus('Masukkan alamat email terlebih dahulu.', '#b91c1c');
        emailInput.focus();
        return;
      }

      const original = btnResend.innerHTML;
      btnResend.innerHTML = 'Mengirim...';
      btnResend.disabled = true;
      status.style.display = 'none';

      try {
        await window.NutriApi.resendVerification(email);
        localStorage.setItem('regEmail', email);
        tampilStatus(
          'Jika email terdaftar dan belum terverifikasi, tautan baru telah dikirim. Periksa kotak masuk dan folder spam.',
          '#166534'
        );
      } catch (err) {
        if (err && err.error_code === 'RATE_LIMIT_EXCEEDED') {
          tampilStatus('Terlalu banyak permintaan. Coba lagi beberapa saat lagi.', '#b91c1c');
        } else if (err && err.error_code === 'VALIDATION_ERROR') {
          tampilStatus('Format email tidak valid.', '#b91c1c');
        } else {
          tampilStatus((err && err.message) || 'Gagal mengirim tautan baru. Coba lagi.', '#b91c1c');
        }
      } finally {
        btnResend.innerHTML = original;
        btnResend.disabled = false;
      }
    });
  });
</script>
</body>
</html>
