<!DOCTYPE html>
<html lang="id">
<head>
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta charset="utf-8">
<meta name="description" content="Verifikasi email akun NutriTumbuh">
<title>Verifikasi Email | NutriTumbuh</title>
    @vite(['resources/css/globals.css', 'resources/css/styleguide.css', 'resources/css/login.css'])
    @vite(['resources/js/api.js'])
</head>
<body>
<main class="login" aria-labelledby="page-title">
  <section class="login-card" aria-label="Pemberitahuan verifikasi email NutriTumbuh">
    <img
      class="login-logo"
      src="/img/NutrisiTumbuh-Logo.png"
      alt="Logo NutriTumbuh"
      width="449"
      height="170"
    >

    <header class="login-header">
      <h1 class="login-title" id="page-title">Verifikasi Email</h1>
      <p class="login-subtitle">Registrasi berhasil. Kami telah mengirim tautan verifikasi ke email Anda.</p>
    </header>

    <div class="verif-body">
      <div class="verif-box">
        Tautan dikirim ke: <strong id="verif-email-text">-</strong>
      </div>

      <p class="verif-note">
        Periksa kotak masuk dan folder <strong>spam</strong>. Tautan verifikasi berlaku terbatas.
        Akun baru dapat digunakan untuk masuk setelah email diverifikasi.
      </p>

      <div class="verif-email-row" id="verif-email-row" hidden>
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
        Kirim Ulang Email Verifikasi
      </button>

      <p class="form-message" id="verif-status" style="display:none;" role="status"></p>
    </div>

    <footer class="login-footer">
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

    const tampilStatus = (pesan, sukses) => {
      status.textContent = pesan;
      status.classList.remove('form-message-error', 'form-message-success');
      status.classList.add(sukses ? 'form-message-success' : 'form-message-error');
      status.style.display = 'block';
    };

    btnResend.addEventListener('click', async () => {
      const target = (email || emailInput.value || '').trim();

      if (!target) {
        tampilStatus('Masukkan alamat email terlebih dahulu.', false);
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
          true
        );
      } catch (err) {
        if (err && err.error_code === 'RATE_LIMIT_EXCEEDED') {
          tampilStatus('Terlalu banyak permintaan. Coba lagi beberapa saat lagi.', false);
        } else if (err && err.error_code === 'VALIDATION_ERROR') {
          tampilStatus('Format email tidak valid.', false);
        } else {
          tampilStatus((err && err.message) || 'Gagal mengirim ulang email. Coba lagi.', false);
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
