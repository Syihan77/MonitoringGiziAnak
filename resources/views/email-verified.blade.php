<!DOCTYPE html>
<html lang="id">
<head>
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta charset="utf-8">
<meta name="description" content="Email berhasil diverifikasi">
<title>Email Terverifikasi | NutriTumbuh</title>
    @vite(['resources/css/globals.css', 'resources/css/styleguide.css', 'resources/css/login.css'])
    <style>
      .verif-main .container { top: calc(50.00% - 300px); }
      .verif-success-icon { display: flex; align-items: center; justify-content: center; width: 72px; height: 72px; border-radius: 50%; background: #dcfce7; color: #15803d; font-size: 36px; font-weight: 700; }
      .verif-success-text { font-size: 14px; line-height: 1.6; color: #4b5563; margin: 0; }
      .verif-login-button { display: flex; align-items: center; justify-content: center; width: 100%; text-decoration: none; }
      .verif-footer { display: flex; flex-direction: column; gap: 6px; width: 100%; font-size: 14px; }
      .verif-footer a { color: #0b7a3e; font-weight: 600; }
    </style>
</head>
<body>
<main class="login verif-main" aria-labelledby="page-title">
<div class="rectangle" aria-hidden="true"></div>
<section class="container" aria-label="Email berhasil diverifikasi">
<img
        class="whatsapp-image"
        src="/img/NutrisiTumbuh-Logo.png"
        alt="Logo NutriTumbuh"
        width="449"
        height="170"
      >
<div class="verif-success-icon" aria-hidden="true">&#10003;</div>
<header class="desktop-welcome">
<div class="div">
<h1 class="text-wrapper" id="page-title">Email Berhasil Diverifikasi</h1>
</div>
<div class="div">
<p class="p">Alamat email Anda sudah terverifikasi. Akun NutriTumbuh Anda sekarang dapat digunakan.</p>
</div>
</header>

<p class="verif-success-text">
  Silakan masuk untuk melanjutkan. Jika Anda mendaftar sebagai Orang Tua, data anak yang telah diisi akan disimpan setelah login.
</p>

<a class="submit-button-button verif-login-button" href="/login">
  <span class="text-3">Masuk ke Akun</span>
</a>

<footer class="verif-footer">
  <a href="/">Kembali ke halaman utama</a>
</footer>
</section>
</main>
</body>
</html>
