<!DOCTYPE html>
<html lang="id">
<head>
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta charset="utf-8">
<meta name="description" content="Verifikasi email akun NutriTumbuh">
<title>Verifikasi Email | NutriTumbuh</title>
    @vite(['resources/css/globals.css', 'resources/css/styleguide.css', 'resources/css/login.css'])
    @vite(['resources/js/api.js'])
    <style>
      .verif-main .container { top: calc(50.00% - 360px); }
      .verif-box { width: 100%; padding: 14px 16px; border: 1px solid #bbf7d0; background: #f0fdf4; border-radius: 12px; color: #14532d; font-size: 14px; line-height: 1.5; overflow-wrap: anywhere; }
      .verif-box strong { font-weight: 700; }
      .verif-note { font-size: 13px; color: #4b5563; line-height: 1.6; margin: 0; }
      .verif-status { display: none; font-size: 14px; line-height: 1.5; margin: 0; }
      .verif-footer { display: flex; flex-direction: column; gap: 6px; width: 100%; font-size: 14px; }
      .verif-footer a { color: #0b7a3e; font-weight: 600; }
      .verif-email-row { display: flex; flex-direction: column; gap: 6px; width: 100%; }
      .verif-email-row input { width: 100%; padding: 12px 14px; border: 1px solid #d1d5db; border-radius: 10px; font-size: 14px; }
    </style>
</head>
<body>
<main class="login verif-main" aria-labelledby="page-title">
<div class="rectangle" aria-hidden="true"></div>
<section class="container" aria-label="Pemberitahuan verifikasi email NutriTumbuh">
<img
        class="whatsapp-image"
        src="/img/NutrisiTumbuh-Logo.png"
        alt="Logo NutriTumbuh"
        width="449"
        height="170"
      >
<header class="desktop-welcome">
<div class="div">
<h1 class="text-wrapper" id="page-title">Verifikasi Email</h1>
</div>
<div class="div">
<p class="p">Registrasi berhasil. Kami telah mengirim tautan verifikasi ke email Anda.</p>
</div>
</header>

<div class="verif-box">
  Tautan dikirim ke: <strong id="verif-email-text">-</strong>
</div>

<p class="verif-note">
  Periksa kotak masuk dan folder <strong>spam</strong>. Tautan verifikasi berlaku terbatas.
  Akun baru dapat digunakan untuk masuk setelah email diverifikasi.
</p>

<div class="verif-email-row" id="verif-email-row" hidden>
  <label class="label" for="verif-email">Email terdaftar</label>
  <input id="verif-email" type="email" placeholder="contoh@email.com" autocomplete="email">
</div>

<button class="submit-button-button" type="button" id="btn-resend">
  <span class="text-3">Kirim Ulang Email Verifikasi</span>
</button>

<p class="verif-status" id="verif-status" role="status"></p>

<footer class="verif-footer">
  <a href="/login">Sudah verifikasi? Masuk ke akun</a>
  <a href="/daftar">Kembali ke halaman daftar</a>
</footer>
</section>
</main>
<script>
  document.addEventListener('DOMContentLoaded', () => {
    const emailText = document.getElementById('verif-email-text');
    const emailRow = document.getElementById('verif-email-row');
    const emailInput = document.getElementById('verif-email');
    const btnResend = document.getElementById('btn-resend');
    const status = document.getElementById('verif-status');

    const emailTersimpan = (localStorage.getItem('regEmail') || '').trim();
    let email = emailTersimpan;

    if (email) {
      emailText.textContent = email;
      emailInput.value = email;
    } else {
      emailText.textContent = 'email yang Anda daftarkan';
      emailRow.hidden = false;
    }

    const tampilStatus = (pesan, warna) => {
      status.textContent = pesan;
      status.style.color = warna;
      status.style.display = 'block';
    };

    btnResend.addEventListener('click', async () => {
      const target = (email || emailInput.value || '').trim();

      if (!target) {
        tampilStatus('Masukkan alamat email terlebih dahulu.', '#b91c1c');
        emailInput.focus();
        return;
      }

      email = target;
      emailText.textContent = email;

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
          tampilStatus((err && err.message) || 'Gagal mengirim ulang email. Coba lagi.', '#b91c1c');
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
