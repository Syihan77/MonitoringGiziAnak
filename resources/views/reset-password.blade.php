<!DOCTYPE html>
<html lang="id">
<head>
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta charset="utf-8">
<meta name="description" content="Buat kata sandi baru NutriTumbuh">
<title>Reset Kata Sandi | NutriTumbuh</title>
    @vite(['resources/css/globals.css', 'resources/css/styleguide.css', 'resources/css/login.css'])
    @vite(['resources/js/api.js'])
</head>
<body>
<main class="login" aria-labelledby="page-title">
  <section class="login-card" aria-label="Form reset kata sandi NutriTumbuh">
    <img
      class="login-logo"
      src="/img/NutrisiTumbuh-Logo.png"
      alt="Logo NutriTumbuh"
      width="449"
      height="170"
    >

    <header class="login-header">
      <h1 class="login-title" id="page-title">Reset Kata Sandi</h1>
      <p class="login-subtitle">Buat kata sandi baru untuk akun Anda.</p>
    </header>

    <form class="login-form" id="reset-form" novalidate>
      <input type="hidden" id="token" name="token" value="{{ $token }}">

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
            value="{{ $email }}"
            required
          >
        </div>
      </div>

      <div class="form-field">
        <label class="field-label" for="password">Kata Sandi Baru</label>
        <div class="input-shell input-shell-password">
          <span class="input-icon input-icon-password" aria-hidden="true">
            <img src="/img/Gembok.png" alt="" width="16" height="21">
          </span>
          <input
            class="field-control"
            placeholder="••••••••"
            type="password"
            id="password"
            name="password"
            autocomplete="new-password"
            minlength="8"
            pattern="(?=.*[A-Za-z])(?=.*\d).{8,}"
            title="Minimal 8 karakter dengan kombinasi huruf dan angka"
            required
          >
          <button
            class="password-toggle"
            type="button"
            data-target="password"
            aria-label="Tampilkan kata sandi"
            aria-controls="password"
            aria-pressed="false"
          >
            <img src="/img/Eye.png" alt="" width="22" height="16">
          </button>
        </div>
        <p class="password-hint">Minimal 8 karakter dengan kombinasi huruf dan angka.</p>
      </div>

      <div class="form-field">
        <label class="field-label" for="password_confirmation">Konfirmasi Kata Sandi Baru</label>
        <div class="input-shell input-shell-password">
          <span class="input-icon input-icon-password" aria-hidden="true">
            <img src="/img/Gembok.png" alt="" width="16" height="21">
          </span>
          <input
            class="field-control"
            placeholder="••••••••"
            type="password"
            id="password_confirmation"
            name="password_confirmation"
            autocomplete="new-password"
            minlength="8"
            required
          >
          <button
            class="password-toggle"
            type="button"
            data-target="password_confirmation"
            aria-label="Tampilkan kata sandi"
            aria-controls="password_confirmation"
            aria-pressed="false"
          >
            <img src="/img/Eye.png" alt="" width="22" height="16">
          </button>
        </div>
      </div>

      <button class="submit-button" type="submit" id="btn-simpan">Simpan Kata Sandi</button>

      <p class="form-message" id="reset-message" style="display:none;" role="status"></p>
      <p class="form-link" id="reset-login-link" style="display:none;"><a href="/login">Masuk ke akun</a></p>
    </form>

    <footer class="login-footer">
      <p><a href="/forgot-password">Minta tautan reset baru</a></p>
    </footer>
  </section>
</main>
<script>
    const resetForm = document.getElementById("reset-form");
    const resetMessage = document.getElementById("reset-message");
    const resetLoginLink = document.getElementById("reset-login-link");
    const btnSimpan = document.getElementById("btn-simpan");

    const tampilPesan = (pesan, sukses) => {
      resetMessage.textContent = pesan;
      resetMessage.classList.remove("form-message-error", "form-message-success");
      resetMessage.classList.add(sukses ? "form-message-success" : "form-message-error");
      resetMessage.style.display = "block";
    };

    document.querySelectorAll("button[data-target]").forEach((btn) => {
      btn.addEventListener("click", () => {
        const input = document.getElementById(btn.dataset.target);
        const tampil = input.type === "password";
        input.type = tampil ? "text" : "password";
        btn.setAttribute("aria-pressed", String(tampil));
        btn.setAttribute("aria-label", tampil ? "Sembunyikan kata sandi" : "Tampilkan kata sandi");
      });
    });

    resetForm.addEventListener("submit", async (e) => {
      e.preventDefault();
      resetMessage.style.display = "none";
      resetLoginLink.style.display = "none";

      const token = document.getElementById("token").value;
      const email = document.getElementById("email").value.trim();
      const password = document.getElementById("password").value;
      const passwordConfirmation = document.getElementById("password_confirmation").value;

      if (!email || !password || !passwordConfirmation) {
        tampilPesan("Email, kata sandi baru, dan konfirmasi wajib diisi.", false);
        return;
      }

      if (!/^(?=.*[A-Za-z])(?=.*\d).{8,}$/.test(password)) {
        tampilPesan("Kata sandi minimal 8 karakter dengan kombinasi huruf dan angka.", false);
        return;
      }

      if (password !== passwordConfirmation) {
        tampilPesan("Konfirmasi kata sandi tidak cocok.", false);
        return;
      }

      const original = btnSimpan.innerHTML;
      btnSimpan.innerHTML = "Menyimpan...";
      btnSimpan.disabled = true;

      try {
        await window.NutriApi.resetPassword({
          email,
          token,
          password,
          password_confirmation: passwordConfirmation,
        });
        tampilPesan("Kata sandi berhasil diperbarui. Silakan masuk kembali.", true);
        resetLoginLink.style.display = "block";
        resetForm.querySelectorAll("input").forEach((input) => {
          if (input.type !== "hidden") input.disabled = true;
        });
        btnSimpan.style.display = "none";
      } catch (err) {
        if (err && err.error_code === "INVALID_RESET_TOKEN") {
          tampilPesan("Tautan reset tidak valid atau sudah kedaluwarsa. Minta tautan baru.", false);
        } else if (err && err.error_code === "VALIDATION_ERROR") {
          tampilPesan(
            (err.errors && err.errors.password && err.errors.password[0])
              || "Periksa kembali data yang Anda masukkan.",
            false
          );
        } else if (err && err.error_code === "RATE_LIMIT_EXCEEDED") {
          tampilPesan("Terlalu banyak permintaan. Coba lagi beberapa saat lagi.", false);
        } else {
          tampilPesan((err && err.message) || "Gagal memperbarui kata sandi. Coba lagi.", false);
        }
        btnSimpan.innerHTML = original;
        btnSimpan.disabled = false;
      }
    });
</script>
</body>
</html>
