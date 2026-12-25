<!DOCTYPE html>
<html lang="id">
<head>
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta charset="utf-8">
<meta name="description" content="Masuk ke akun NutriTumbuh">
<title>Masuk | NutriTumbuh</title>
    @vite(['resources/css/globals.css', 'resources/css/styleguide.css', 'resources/css/login.css'])
    @vite(['resources/js/api.js'])
</head>
<body>
<main class="login" aria-labelledby="page-title">
  <section class="login-card" aria-label="Form masuk NutriTumbuh">
    <img
      class="login-logo"
      src="/img/NutrisiTumbuh-Logo.png"
      alt="Logo NutriTumbuh"
      width="449"
      height="170"
    >

    <header class="login-header">
      <h1 class="login-title" id="page-title">Selamat Datang</h1>
      <p class="login-subtitle">Silakan masuk ke akun NutriTumbuh Anda.</p>
    </header>

    <form class="login-form" id="login-form" action="" method="post" novalidate>
      <div class="role-field" role="group" aria-labelledby="login-role-label">
        <span class="field-label" id="login-role-label">Masuk sebagai</span>
        <div class="role-toggle">
          <button
            type="button"
            class="role-login-option"
            data-login-role="orang_tua"
            aria-pressed="false"
          >Orang Tua</button>
          <button
            type="button"
            class="role-login-option"
            data-login-role="kader"
            aria-pressed="false"
          >Kader</button>
        </div>
        <input type="hidden" id="login-role" name="role" value="">
      </div>

      <div class="form-field">
        <label class="field-label" for="input-1">Email atau No. Telepon</label>
        <div class="input-shell">
          <span class="input-icon input-icon-email" aria-hidden="true">
            <img src="/img/Email.png" alt="" width="20" height="16">
          </span>
          <input
            class="field-control"
            placeholder="contoh@email.com"
            type="email"
            id="input-1"
            name="email"
            autocomplete="username"
            required
          >
        </div>
      </div>

      <div class="form-field">
        <div class="field-row">
          <label class="field-label" for="password">Kata Sandi</label>
          <a class="forgot-link" href="/forgot-password">Lupa sandi?</a>
        </div>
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
            autocomplete="current-password"
            minlength="8"
            required
          >
          <button
            class="password-toggle"
            type="button"
            aria-label="Tampilkan kata sandi"
            aria-controls="password"
            aria-pressed="false"
          >
            <img src="/img/Eye.png" alt="" width="22" height="16">
          </button>
        </div>
      </div>

      <button class="submit-button" type="submit" id="btn-masuk">Masuk</button>

      <p id="login-error" class="form-message form-message-error" style="display:none;" role="alert"></p>

      <div id="login-resend" class="resend-box" style="display:none;">
        <button type="button" id="btn-resend-verification" class="resend-button">
          Kirim ulang email verifikasi
        </button>
        <p id="login-resend-status" class="form-message" style="display:none;" role="status"></p>
      </div>
    </form>

    <footer class="login-footer">
      <p>Belum memiliki akun? <a href="/daftar">Daftar sekarang</a></p>
      <p>Belum tahu cara pakai? <a href="/panduan">Baca panduan penggunaan</a></p>
    </footer>
  </section>
</main>
<script>
    const passwordInput = document.getElementById("password");
    const passwordToggle = document.querySelector(".password-toggle");

    passwordToggle.addEventListener("click", () => {
      const isVisible = passwordInput.type === "text";
      passwordInput.type = isVisible ? "password" : "text";
      passwordToggle.setAttribute("aria-pressed", String(!isVisible));
      passwordToggle.setAttribute(
        "aria-label",
        isVisible ? "Tampilkan kata sandi" : "Sembunyikan kata sandi"
      );
    });

    const loginForm = document.getElementById("login-form");
    const loginError = document.getElementById("login-error");
    const btnMasuk = document.getElementById("btn-masuk");
    const resendBox = document.getElementById("login-resend");
    const btnResend = document.getElementById("btn-resend-verification");
    const resendStatus = document.getElementById("login-resend-status");
    const loginRoleInput = document.getElementById("login-role");
    const loginRoleButtons = document.querySelectorAll(".role-login-option");
    let emailBelumVerifikasi = "";

    function setLoginRole(role) {
      loginRoleInput.value = role;
      loginRoleButtons.forEach((option) => {
        option.setAttribute(
          "aria-pressed",
          String(option.dataset.loginRole === role)
        );
      });
    }

    loginRoleButtons.forEach((button) => {
      button.addEventListener("click", () => {
        const aktif = button.getAttribute("aria-pressed") === "true";
        setLoginRole(aktif ? "" : button.dataset.loginRole);
      });
    });

    btnResend.addEventListener("click", async () => {
      const email = (emailBelumVerifikasi || document.getElementById("input-1").value.trim());

      resendStatus.classList.remove("form-message-error", "form-message-success");

      if (!email) {
        resendStatus.textContent = "Masukkan email terlebih dahulu.";
        resendStatus.classList.add("form-message-error");
        resendStatus.style.display = "block";
        return;
      }

      const original = btnResend.innerHTML;
      btnResend.innerHTML = "Mengirim...";
      btnResend.disabled = true;
      resendStatus.style.display = "none";

      try {
        await window.NutriApi.resendVerification(email);
        localStorage.setItem("regEmail", email);
        resendStatus.textContent = "Jika email terdaftar dan belum terverifikasi, tautan baru telah dikirim. Periksa kotak masuk dan folder spam.";
        resendStatus.classList.add("form-message-success");
        resendStatus.style.display = "block";
      } catch (err) {
        if (err && err.error_code === "RATE_LIMIT_EXCEEDED") {
          resendStatus.textContent = "Terlalu banyak permintaan. Coba lagi beberapa saat lagi.";
        } else {
          resendStatus.textContent = (err && err.message) || "Gagal mengirim ulang email. Coba lagi.";
        }
        resendStatus.classList.add("form-message-error");
        resendStatus.style.display = "block";
      } finally {
        btnResend.innerHTML = original;
        btnResend.disabled = false;
      }
    });

    loginForm.addEventListener("submit", async (e) => {
      e.preventDefault();
      loginError.style.display = "none";
      resendBox.style.display = "none";
      resendStatus.style.display = "none";

      const email = document.getElementById("input-1").value.trim();
      const password = passwordInput.value;

      if (!email || !password) {
        loginError.textContent = "Email dan kata sandi wajib diisi.";
        loginError.style.display = "block";
        return;
      }

      const original = btnMasuk.innerHTML;
      btnMasuk.innerHTML = "Memeriksa...";
      btnMasuk.disabled = true;

      try {
        const data = await window.NutriApi.login(email, password, loginRoleInput.value || undefined);

        try {
          await window.NutriApi.flushPendingOnboarding(email);
        } catch (flushErr) {
          console.warn("Data onboarding tertunda belum tersimpan:", flushErr && flushErr.message);
        }

        if (data.role === "admin") window.location.href = "/admin-referensi";
        else window.location.href = data.role === "kader" ? "/db-kader" : "/db-ortu";
      } catch (err) {
        if (err && err.error_code === "EMAIL_NOT_VERIFIED") {
          loginError.textContent = "Email Anda belum diverifikasi. Silakan periksa kotak masuk atau kirim ulang email verifikasi.";
          emailBelumVerifikasi = email;
          resendBox.style.display = "block";
        } else if (err && err.error_code === "INVALID_CREDENTIALS") {
          loginError.textContent = "Email atau kata sandi salah, atau peran yang dipilih tidak sesuai.";
        } else if (err && err.error_code === "VALIDATION_ERROR") {
          loginError.textContent = "Periksa kembali format email dan kata sandi.";
        } else {
          loginError.textContent = (err && err.message) || "Login gagal. Coba lagi.";
        }
        loginError.style.display = "block";
        btnMasuk.innerHTML = original;
        btnMasuk.disabled = false;
      }
    });
</script>
</body>
</html>
