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
<div class="rectangle" aria-hidden="true"></div>
<section class="container" aria-label="Form reset kata sandi NutriTumbuh">
<img
        class="whatsapp-image"
        src="/img/NutrisiTumbuh-Logo.png"
        alt="Logo NutriTumbuh"
        width="449"
        height="170"
      >
<header class="desktop-welcome">
<div class="div">
<h1 class="text-wrapper" id="page-title">Reset Kata Sandi</h1>
</div>
<div class="div">
<p class="p">Buat kata sandi baru untuk akun Anda.</p>
</div>
</header>
<form class="form" id="reset-form" novalidate>
<input type="hidden" id="token" name="token" value="{{ $token }}">

<div class="email-field">
<div class="div">
<label class="label" for="email">Email</label>
</div>
<div class="div">
<div class="input">
<input
                class="container-2"
                placeholder="contoh@email.com"
                type="email"
                id="email"
                name="email"
                autocomplete="email"
                value="{{ $email }}"
                required
              >
</div>
<div class="icon-wrapper" aria-hidden="true">
<img class="icon" src="/img/Email.png" alt="" width="20" height="16">
</div>
</div>
</div>

<div class="email-field">
<div class="div">
<label class="label" for="password">Kata Sandi Baru</label>
</div>
<div class="div">
<div class="input">
<input
                class="container-2"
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
              class="button"
              type="button"
              data-target="password"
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
<p style="font-size:12px;color:#6b7280;margin:6px 0 0;">Minimal 8 karakter dengan kombinasi huruf dan angka.</p>
</div>

<div class="email-field">
<div class="div">
<label class="label" for="password_confirmation">Konfirmasi Kata Sandi Baru</label>
</div>
<div class="div">
<div class="input">
<input
                class="container-2"
                placeholder="••••••••"
                type="password"
                id="password_confirmation"
                name="password_confirmation"
                autocomplete="new-password"
                minlength="8"
                required
              >
<button
              class="button"
              type="button"
              data-target="password_confirmation"
              aria-label="Tampilkan kata sandi"
              aria-controls="password_confirmation"
              aria-pressed="false"
            >
<span class="img-wrapper" aria-hidden="true">
<img class="icon-2" src="/img/Eye.png" alt="" width="22" height="16">
</span>
</button>
</div>
</div>
</div>

<button class="submit-button-button" type="submit" id="btn-simpan">
<span class="text-3">Simpan Kata Sandi</span>
</button>
<p id="reset-message" style="display:none;font-size:14px;margin-top:12px;" role="status"></p>
<p id="reset-login-link" style="display:none;font-size:14px;margin-top:8px;">
<a class="text-wrapper-2" href="/login">Masuk ke akun</a>
</p>
</form>
<footer class="register-link">
<p class="belum-memiliki-akun">
<span class="span"><a class="text-wrapper-2" href="/forgot-password">Minta tautan reset baru</a></span>
</p>
</footer>
</section>
</main>
<script>
const resetForm = document.getElementById("reset-form");
    const resetMessage = document.getElementById("reset-message");
    const resetLoginLink = document.getElementById("reset-login-link");
    const btnSimpan = document.getElementById("btn-simpan");
    
    document.querySelectorAll("button[data-target]").forEach((btn) => {
      btn.addEventListener("click", () => {
        const input = document.getElementById(btn.dataset.target);
        const tampil = input.type === "password";
        input.type = tampil ? "text" : "password";
        btn.setAttribute("aria-pressed", String(tampil));
        btn.setAttribute("aria-label", tampil ? "Sembunyikan kata sandi" : "Tampilkan kata sandi") 
      })
    })

    resetForm.addEventListener("submit", async (e) => {
      e.preventDefault();
      resetMessage.style.display = "none";
      resetLoginLink.style.display = "none";

      const token = document.getElementById("token").value;
      const email = document.getElementById("email").value.trim();
      const password = document.getElementById("password").value;
      const passwordConfirmation = document.getElementById("password_confirmation").value;

      if (!email || !password || !passwordConfirmation) {
        resetMessage.textContent = "Email, kata sandi baru, dan konfirmasi wajib diisi.";
        resetMessage.style.color = "#b91c1c";
        resetMessage.style.display = "block";
        return;
      }

      if (!/^(?=.*[A-Za-z])(?=.*\d).{8,}$/.test(password)) {
        resetMessage.textContent = "Kata sandi minimal 8 karakter dengan kombinasi huruf dan angka.";
        resetMessage.style.color = "#b91c1c";
        resetMessage.style.display = "block";
        return;
      }

      if (password !== passwordConfirmation) {
        resetMessage.textContent = "Konfirmasi kata sandi tidak cocok.";
        resetMessage.style.color = "#b91c1c";
        resetMessage.style.display = "block";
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
        resetMessage.textContent = "Kata sandi berhasil diperbarui. Silakan masuk kembali.";
        resetMessage.style.color = "#166534";
        resetMessage.style.display = "block";
        resetLoginLink.style.display = "block";
        resetForm.querySelectorAll("input").forEach((input) => {
          if (input.type !== "hidden") input.disabled = true;
        });
        btnSimpan.style.display = "none";
      } catch (err) {
        if (err && err.error_code === "INVALID_RESET_TOKEN") {
          resetMessage.textContent = "Tautan reset tidak valid atau sudah kedaluwarsa. Minta tautan baru.";
        } else if (err && err.error_code === "VALIDATION_ERROR") {
          resetMessage.textContent = (err.errors && err.errors.password && err.errors.password[0])
            || "Periksa kembali data yang Anda masukkan.";
        } else if (err && err.error_code === "RATE_LIMIT_EXCEEDED") {
          resetMessage.textContent = "Terlalu banyak permintaan. Coba lagi beberapa saat lagi.";
        } else {
          resetMessage.textContent = (err && err.message) || "Gagal memperbarui kata sandi. Coba lagi.";
        }
        resetMessage.style.color = "#b91c1c";
        resetMessage.style.display = "block";
        btnSimpan.innerHTML = original;
        btnSimpan.disabled = false;
      }
    });
  </script>
</body>
</html>
