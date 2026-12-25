<!DOCTYPE html>
<html lang="id">
<head>
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta charset="utf-8">
<meta name="description" content="Minta tautan reset kata sandi NutriTumbuh">
<title>Lupa Kata Sandi | NutriTumbuh</title>
    @vite(['resources/css/globals.css', 'resources/css/styleguide.css', 'resources/css/login.css'])
    @vite(['resources/js/api.js'])
</head>
<body>
<main class="login" aria-labelledby="page-title">
  <section class="login-card" aria-label="Form lupa kata sandi NutriTumbuh">
    <img
      class="login-logo"
      src="/img/NutrisiTumbuh-Logo.png"
      alt="Logo NutriTumbuh"
      width="449"
      height="170"
    >

    <header class="login-header">
      <h1 class="login-title" id="page-title">Lupa Kata Sandi</h1>
      <p class="login-subtitle">Masukkan email akun Anda. Kami akan mengirim tautan reset jika email terdaftar.</p>
    </header>

    <form class="login-form" id="forgot-form" novalidate>
      <div class="form-field">
        <label class="field-label" for="email">Email</label>
        <div class="input-shell">
          <span class="input-icon input-icon-email" aria-hidden="true">
            <img src="/img/Email.png" alt="" width="20" height="16">
          </span>
          <input
            class="field-control"
            placeholder="contoh@email.com"
            type="email"
            id="email"
            name="email"
            autocomplete="email"
            required
          >
        </div>
      </div>

      <button class="submit-button" type="submit" id="btn-kirim">Kirim Tautan Reset</button>

      <p class="form-message" id="forgot-message" style="display:none;" role="status"></p>
    </form>

    <footer class="login-footer">
      <p><a href="/login">Kembali ke halaman masuk</a></p>
    </footer>
  </section>
</main>
<script>
    const forgotForm = document.getElementById("forgot-form");
    const forgotMessage = document.getElementById("forgot-message");
    const btnKirim = document.getElementById("btn-kirim");

    const tampilPesan = (pesan, sukses) => {
      forgotMessage.textContent = pesan;
      forgotMessage.classList.remove("form-message-error", "form-message-success");
      forgotMessage.classList.add(sukses ? "form-message-success" : "form-message-error");
      forgotMessage.style.display = "block";
    };

    forgotForm.addEventListener("submit", async (e) => {
      e.preventDefault();
      forgotMessage.style.display = "none";

      const email = document.getElementById("email").value.trim();

      if (!email) {
        tampilPesan("Email wajib diisi.", false);
        return;
      }

      const original = btnKirim.innerHTML;
      btnKirim.innerHTML = "Mengirim...";
      btnKirim.disabled = true;

      try {
        await window.NutriApi.forgotPassword(email);
        tampilPesan("Jika email terdaftar, tautan reset kata sandi telah dikirim. Periksa kotak masuk dan folder spam.", true);
        forgotForm.reset();
      } catch (err) {
        if (err && err.error_code === "RATE_LIMIT_EXCEEDED") {
          tampilPesan("Terlalu banyak permintaan. Coba lagi beberapa saat lagi.", false);
        } else if (err && err.error_code === "VALIDATION_ERROR") {
          tampilPesan("Format email tidak valid.", false);
        } else {
          tampilPesan((err && err.message) || "Gagal mengirim tautan reset. Coba lagi.", false);
        }
      } finally {
        btnKirim.innerHTML = original;
        btnKirim.disabled = false;
      }
    });
</script>
</body>
</html>
