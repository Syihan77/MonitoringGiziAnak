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
<div class="rectangle" aria-hidden="true"></div>
<section class="container" aria-label="Form masuk NutriTumbuh">
<img
        class="whatsapp-image"
        src="/img/NutrisiTumbuh-Logo.png"
        alt="Logo NutriTumbuh"
        width="449"
        height="170"
      >
<header class="desktop-welcome">
<div class="div">
<h1 class="text-wrapper" id="page-title">Selamat Datang</h1>
</div>
<div class="div">
<p class="p">Silakan masuk ke akun NutriTumbuh Anda.</p>
</div>
</header>
<form class="form" id="login-form" action="" method="post" novalidate>
<fieldset class="email-field" style="border:0;padding:0;margin:0;">
<div class="div">
<label class="label">Masuk sebagai</label>
</div>
<div class="div" style="display:flex;gap:12px;" role="group" aria-label="Pilih peran masuk">
<button type="button" class="role-login-option" data-login-role="orang_tua" aria-pressed="false" style="flex:1;height:44px;border-radius:8px;border:1px solid #ccd6cb;background:#f6fbf3;color:#000;font-weight:600;cursor:pointer;">Orang Tua</button>
<button type="button" class="role-login-option" data-login-role="kader" aria-pressed="false" style="flex:1;height:44px;border-radius:8px;border:1px solid #ccd6cb;background:#f6fbf3;color:#000;font-weight:600;cursor:pointer;">Kader</button>
</div>
<input type="hidden" id="login-role" name="role" value="">
</fieldset>
<div class="email-field">
<div class="div">
<label class="label" for="input-1">Email atau No. Telepon</label>
</div>
<div class="div">
<div class="input">
<input
                class="container-2"
                placeholder="contoh@email.com"
                type="email"
                id="input-1"
                name="email"
                autocomplete="username"
                required
              >
</div>
<div class="icon-wrapper" aria-hidden="true">
<img class="icon" src="/img/Email.png" alt="" width="20" height="16">
</div>
</div>
</div>
<div class="password-field">
<div class="container-3">
<div class="div-wrapper">
<label class="text" for="password">Kata Sandi</label>
</div>
<div class="div-wrapper">
<a class="text-2" href="/forgot-password">Lupa sandi?</a>
</div>
</div>
<div class="div">
<div class="container-wrapper">
<div class="container-4">
<input
                  class="div-2"
                  placeholder="••••••••"
                  type="password"
                  id="password"
                  name="password"
                  autocomplete="current-password"
                  minlength="8"
                  required
                >
</div>
</div>
<div class="icon-wrapper" aria-hidden="true">
<img class="img" src="/img/Gembok.png" alt="" width="16" height="21">
</div>
<button
              class="button"
              type="button"
              aria-label="Tampilkan kata sandi"
              aria-controls="password"
              aria-pressed="false"
            >
<span class="img-wrapper" aria-hidden="true">
<img class="icon-2" src="/img/Eye.png" alt="" width="22" height="16">
</span>
</button>
</div>
</div>
<button class="submit-button-button" type="submit" id="btn-masuk">
<span class="text-3">Masuk</span>
</button>
<p id="login-error" style="display:none;color:#b91c1c;font-size:14px;margin-top:12px;" role="alert"></p>
<div id="login-resend" style="display:none;margin-top:8px;">
  <button type="button" id="btn-resend-verification" style="border:1px solid #0b7a3e;background:#fff;color:#0b7a3e;font-size:14px;font-weight:600;border-radius:10px;padding:10px 14px;cursor:pointer;">
    Kirim ulang email verifikasi
  </button>
  <p id="login-resend-status" style="display:none;font-size:13px;margin:8px 0 0;" role="status"></p>
</div>
</form>
<div class="divider" role="separator" aria-label="Pilihan lainnya">
<div class="horizontal-divider-wrapper">
<div class="horizontal-divider"></div>
</div>
<div class="background-wrapper">
<div class="background">
<span class="text-4">atau</span>
</div>
</div>
</div>
<footer class="register-link">
<p class="belum-memiliki-akun">
<span class="span">Belum memiliki akun? </span>
<a class="text-wrapper-2" href="/daftar">Daftar sekarang</a>
</p>
<p class="belum-memiliki-akun" style="margin-top:10px;">
<span class="span">Belum tahu cara pakai? </span>
<a class="text-wrapper-2" href="/panduan">Baca panduan penggunaan</a>
</p>
</footer>
</section>
</main>
<script>
const passwordInput = document.getElementById("password");
    const passwordToggle = document.querySelector(".button");

    passwordToggle.addEventListener("click", () => {
      const isVisible = passwordInput.type === "text";
      passwordInput.type = isVisible ? "password" : "text";
      passwordToggle.setAttribute("aria-pressed", String(!isVisible));
      passwordToggle.setAttribute(
        "aria-label",
        isVisible ? "Tampilkan kata sandi" : "Sembunyikan kata sandi"
      );
    });

    // Login via API Sanctum (Tahap D).
    const loginForm = document.getElementById("login-form");
    const loginError = document.getElementById("login-error");
    const btnMasuk = document.getElementById("btn-masuk");
    const resendBox = document.getElementById("login-resend");
    const btnResend = document.getElementById("btn-resend-verification");
    const resendStatus = document.getElementById("login-resend-status");
    const loginRoleInput = document.getElementById("login-role");
    const loginRoleButtons = document.querySelectorAll(".role-login-option");
    let emailBelumVerifikasi = "";

    loginRoleButtons.forEach((button) => {
      button.addEventListener("click", () => {
        const aktif = button.getAttribute("aria-pressed") === "true";
        loginRoleButtons.forEach((other) => {
          other.setAttribute("aria-pressed", "false");
          other.style.borderColor = "#ccd6cb";
          other.style.background = "#f6fbf3";
        });
        if (aktif) {
          loginRoleInput.value = "";
          return;
        }
        button.setAttribute("aria-pressed", "true");
        button.style.borderColor = "#0b7a3e";
        button.style.background = "#dcfce7";
        loginRoleInput.value = button.dataset.loginRole;
      });
    });

    btnResend.addEventListener("click", async () => {
      const email = (emailBelumVerifikasi || document.getElementById("input-1").value.trim());

      if (!email) {
        resendStatus.textContent = "Masukkan email terlebih dahulu.";
        resendStatus.style.color = "#b91c1c";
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
        resendStatus.style.color = "#166534";
        resendStatus.style.display = "block";
      } catch (err) {
        if (err && err.error_code === "RATE_LIMIT_EXCEEDED") {
          resendStatus.textContent = "Terlalu banyak permintaan. Coba lagi beberapa saat lagi.";
        } else {
          resendStatus.textContent = (err && err.message) || "Gagal mengirim ulang email. Coba lagi.";
        }
        resendStatus.style.color = "#b91c1c";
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

        // Simpan data onboarding yang tertunda (jika ada) dengan token yang baru.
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
