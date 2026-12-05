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
<div class="rectangle" aria-hidden="true"></div>
<section class="container" aria-label="Form lupa kata sandi NutriTumbuh">
<img
        class="whatsapp-image"
        src="/img/NutrisiTumbuh-Logo.png"
        alt="Logo NutriTumbuh"
        width="449"
        height="170"
      >
<header class="desktop-welcome">
<div class="div">
<h1 class="text-wrapper" id="page-title">Lupa Kata Sandi</h1>
</div>
<div class="div">
<p class="p">Masukkan email akun Anda. Kami akan mengirim tautan reset jika email terdaftar.</p>
</div>
</header>
<form class="form" id="forgot-form" novalidate>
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
                required
              >
</div>
<div class="icon-wrapper" aria-hidden="true">
<img class="icon" src="/img/Email.png" alt="" width="20" height="16">
</div>
</div>
</div>
<button class="submit-button-button" type="submit" id="btn-kirim">
<span class="text-3">Kirim Tautan Reset</span>
</button>
<p id="forgot-message" style="display:none;font-size:14px;margin-top:12px;" role="status"></p>
</form>
<footer class="register-link">
<p class="belum-memiliki-akun">
<span class="span"><a class="text-wrapper-2" href="/login">Kembali ke halaman masuk</a></span>
</p>
</footer>
</section>
</main>
<script>
const forgotForm = document.getElementById("forgot-form");
    const forgotMessage = document.getElementById("forgot-message");
    const btnKirim = document.getElementById("btn-kirim");

    forgotForm.addEventListener("submit", async (e) => {
      e.preventDefault();
      forgotMessage.style.display = "none";

      const email = document.getElementById("email").value.trim();

      if (!email) {
        forgotMessage.textContent = "Email wajib diisi.";
        forgotMessage.style.color = "#b91c1c";
        forgotMessage.style.display = "block";
        return;
      }

      const original = btnKirim.innerHTML;
      btnKirim.innerHTML = "Mengirim...";
      btnKirim.disabled = true;

      try {
        await window.NutriApi.forgotPassword(email);
        forgotMessage.textContent = "Jika email terdaftar, tautan reset kata sandi telah dikirim. Periksa kotak masuk dan folder spam.";
        forgotMessage.style.color = "#166534";
        forgotMessage.style.display = "block";
        forgotForm.reset();
      } catch (err) {
        if (err && err.error_code === "RATE_LIMIT_EXCEEDED") {
          forgotMessage.textContent = "Terlalu banyak permintaan. Coba lagi beberapa saat lagi.";
        } else if (err && err.error_code === "VALIDATION_ERROR") {
          forgotMessage.textContent = "Format email tidak valid.";
        } else {
          forgotMessage.textContent = (err && err.message) || "Gagal mengirim tautan reset. Coba lagi.";
        }
        forgotMessage.style.color = "#b91c1c";
        forgotMessage.style.display = "block";
      } finally {
        btnKirim.innerHTML = original;
        btnKirim.disabled = false;
      }
    });
  </script>
</body>
</html>
