<!DOCTYPE html>
<html lang="id">
<head>
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta charset="utf-8">
<meta name="description" content="Tautan verifikasi kedaluwarsa atau tidak valid">
<title>Tautan Verifikasi Kedaluwarsa | NutriTumbuh</title>
    @vite(['resources/css/globals.css', 'resources/css/styleguide.css', 'resources/css/login.css'])
    @vite(['resources/js/api.js'])
</head>
<body>
<main class="login" aria-labelledby="page-title">
  <section class="login-card" aria-label="Tautan verifikasi kedaluwarsa atau tidak valid">
    <img
      class="login-logo"
      src="/img/NutrisiTumbuh-Logo.png"
      alt="Logo NutriTumbuh"
      width="449"
      height="170"
    >

    <header class="login-header">
      <h1 class="login-title" id="page-title">Tautan Tidak Valid</h1>
      <p class="login-subtitle">Tautan verifikasi sudah kedaluwarsa atau tidak valid.</p>
    </header>

    <div class="verif-body">
      <div class="verif-box verif-box-warning">
        Jangan khawatir. Anda dapat meminta tautan verifikasi baru menggunakan email yang Anda daftarkan.
      </div>

      <div class="verif-email-row">
        <label class="field-label" for="verif-email">Email terdaftar</label>
        <div class="input-shell">
          <input
            class="field-control verif-email-control"
            id="verif-email"
            type="email"
            placeholder="contoh@email.com"
            autocomplete="email"
          >
        </div>
      </div>

      <button class="submit-button" type="button" id="btn-resend">
        Kirim Tautan Verifikasi Baru
      </button>

      <p class="form-message" id="verif-status" style="display:none;" role="status"></p>

      <p class="verif-note">
        Demi keamanan, kami tidak memberi tahu apakah suatu email terdaftar. Periksa kotak masuk dan folder spam setelah meminta tautan baru.
      </p>
    </div>

    <footer class="login-footer">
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

    const tampilStatus = (pesan, sukses) => {
      status.textContent = pesan;
      status.classList.remove('form-message-error', 'form-message-success');
      status.classList.add(sukses ? 'form-message-success' : 'form-message-error');
      status.style.display = 'block';
    };

    btnResend.addEventListener('click', async () => {
      const email = (emailInput.value || '').trim();

      if (!email) {
        tampilStatus('Masukkan alamat email terlebih dahulu.', false);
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
          true
        );
      } catch (err) {
        if (err && err.error_code === 'RATE_LIMIT_EXCEEDED') {
          tampilStatus('Terlalu banyak permintaan. Coba lagi beberapa saat lagi.', false);
        } else if (err && err.error_code === 'VALIDATION_ERROR') {
          tampilStatus('Format email tidak valid.', false);
        } else {
          tampilStatus((err && err.message) || 'Gagal mengirim tautan baru. Coba lagi.', false);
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
