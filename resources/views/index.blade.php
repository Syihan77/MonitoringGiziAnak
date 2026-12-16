<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="description" content="NutriTumbuh — platform pemantauan gizi dan tumbuh kembang balita untuk mencegah stunting, dari posyandu untuk keluarga Indonesia.">
  <title>NutriTumbuh — Monitoring Gizi Anak</title>
  @vite(['resources/css/globals.css', 'resources/css/styleguide.css', 'resources/css/landing.css'])
</head>
<body class="landing">
  <header class="site-header" data-nav-drawer>
    <div class="wrap nav">
      <a class="brand" href="/" aria-label="Beranda NutriTumbuh">
        <img src="/img/NutrisiTumbuh-Logo.png" alt="Logo NutriTumbuh" width="449" height="170">
      </a>
      <nav class="nav-links" aria-label="Navigasi utama">
        <a href="#fitur">Fitur</a>
        <a href="#peran">Untuk Siapa</a>
        <a href="#cara-kerja">Cara Kerja</a>
        <a href="/panduan">Panduan</a>
      </nav>
      <div class="nav-actions">
        <a class="btn btn-ghost" href="/login">Masuk</a>
        <a class="btn btn-primary" href="/daftar">Daftar</a>
      </div>
    </div>
  </header>

  <main>
    <section class="hero" aria-labelledby="hero-title">
      <div class="wrap hero-grid">
        <div class="hero-copy">
          <span class="eyebrow"><x-icon name="sprout" /> Pendamping Posyandu</span>
          <h1 id="hero-title">Pantau gizi anak, <span>cegah stunting</span> sejak dini.</h1>
          <p class="hero-lead">
            NutriTumbuh membantu orang tua, kader posyandu, dan tenaga kesehatan memantau
            pertumbuhan balita, mencatat konsumsi harian, dan mendapatkan rekomendasi menu
            bergizi dalam satu tempat.
          </p>
          <div class="hero-cta">
            <a class="btn btn-primary btn-lg" href="/daftar">Mulai Sekarang</a>
            <a class="btn btn-ghost btn-lg" href="#fitur">Lihat Fitur</a>
          </div>
          <ul class="hero-points">
            <li><span class="ico"><x-icon name="check" /></span> Standar WHO &amp; Kemenkes</li>
            <li><span class="ico"><x-icon name="check" /></span> Tiga peran pengguna</li>
            <li><span class="ico"><x-icon name="check" /></span> Data terlindungi</li>
          </ul>
        </div>
        <aside class="hero-card" aria-label="Ringkasan fitur NutriTumbuh">
          <div class="hero-card-top">
            <span>Ringkasan Pemantauan</span>
            <span class="hero-card-badge">Harian</span>
          </div>
          <div class="metric-list">
            <div class="metric">
              <span class="metric-label">
                <span class="metric-icon"><x-icon name="ruler" /></span>
                Status pertumbuhan
              </span>
              <span class="metric-value">Z-score<small>BB/U · TB/U · BB/TB</small></span>
            </div>
            <div class="metric">
              <span class="metric-label">
                <span class="metric-icon"><x-icon name="fork" /></span>
                Asupan gizi harian
              </span>
              <span class="metric-value">% AKG<small>Energi &amp; 7 zat gizi</small></span>
            </div>
            <div class="metric">
              <span class="metric-label">
                <span class="metric-icon"><x-icon name="sparkle" /></span>
                Rekomendasi menu
              </span>
              <span class="metric-value">Resep lokal<small>Terverifikasi gizi</small></span>
            </div>
            <div class="metric">
              <span class="metric-label">
                <span class="metric-icon"><x-icon name="calendar" /></span>
                Riwayat &amp; logbook
              </span>
              <span class="metric-value">Kader wilayah<small>Pemantauan berkala</small></span>
            </div>
          </div>
          <p class="hero-card-foot">Semua data anak tersimpan rapi dan mudah dipantau kapan saja.</p>
        </aside>
      </div>
    </section>

    <section class="section section-alt" id="fitur" aria-labelledby="fitur-title">
      <div class="wrap">
        <div class="section-head">
          <span class="eyebrow"><x-icon name="grid" /> Fitur Unggulan</span>
          <h2 id="fitur-title">Semua yang dibutuhkan untuk monitoring gizi anak</h2>
          <p>Dirancang mengikuti alur kerja posyandu, mulai dari pengukuran sampai tindak lanjut gizi.</p>
        </div>
        <div class="feature-grid">
          <article class="feature">
            <span class="feature-icon"><x-icon name="ruler" /></span>
            <h3>Pemantauan Pertumbuhan</h3>
            <p>Hitung Z-score berat badan dan tinggi badan terhadap umur serta BB/TB mengacu standar WHO/Kemenkes, lengkap dengan kategori status gizi.</p>
          </article>
          <article class="feature">
            <span class="feature-icon"><x-icon name="fork" /></span>
            <h3>Pencatatan Konsumsi Harian</h3>
            <p>Catat makanan dan bahan masakan anak, lalu lihat analisis kecukupan gizi terhadap Angka Kecukupan Gizi (AKG) harian.</p>
          </article>
          <article class="feature">
            <span class="feature-icon"><x-icon name="sparkle" /></span>
            <h3>Rekomendasi Menu Cerdas</h3>
            <p>Dapatkan saran resep terverifikasi yang disesuaikan dengan kekurangan zat gizi anak, menggunakan bahan pangan lokal yang mudah didapat.</p>
          </article>
          <article class="feature">
            <span class="feature-icon"><x-icon name="chart" /></span>
            <h3>Dashboard Kader</h3>
            <p>Kader melihat daftar anak binaan, grafik pertumbuhan, anak yang perlu perhatian khusus, serta riwayat pengukuran dalam satu layar.</p>
          </article>
          <article class="feature">
            <span class="feature-icon"><x-icon name="memo" /></span>
            <h3>Logbook &amp; Riwayat Lengkap</h3>
            <p>Setiap pengukuran dan catatan konsumsi tersimpan sebagai riwayat yang bisa ditelusuri, sehingga tren pertumbuhan anak mudah dievaluasi.</p>
          </article>
          <article class="feature">
            <span class="feature-icon"><x-icon name="pin" /></span>
            <h3>Data Referensi Wilayah</h3>
            <p>Master wilayah posyandu dan bahan makanan terkelola rapi. Admin dapat memperbarui referensi gizi dan mengimpor data secara massal.</p>
          </article>
          <article class="feature">
            <span class="feature-icon"><x-icon name="scale" /></span>
            <h3>Kalkulasi Gizi Akurat</h3>
            <p>Perhitungan Z-score dan AKG dilakukan konsisten oleh layanan terpusat, dengan koreksi posisi ukur dan rentang usia balita 0–60 bulan.</p>
          </article>
          <article class="feature">
            <span class="feature-icon"><x-icon name="warn" /></span>
            <h3>Deteksi Dini Perlu Perhatian</h3>
            <p>Anak dengan status pertumbuhan atau asupan yang kurang otomatis ditandai agar kader dan orang tua bisa segera menindaklanjuti.</p>
          </article>
          <article class="feature">
            <span class="feature-icon"><x-icon name="check-box" /></span>
            <h3>Keamanan &amp; Hak Akses</h3>
            <p>Verifikasi email, pemulihan kata sandi, serta pembatasan akses berbasis peran menjaga privasi data anak dan keluarga.</p>
          </article>
        </div>
      </div>
    </section>

    <section class="section" id="peran" aria-labelledby="peran-title">
      <div class="wrap">
        <div class="section-head">
          <span class="eyebrow"><x-icon name="user" /> Untuk Siapa</span>
          <h2 id="peran-title">Satu aplikasi, tiga peran yang saling melengkapi</h2>
          <p>Setiap pengguna mendapat tampilan dan kebutuhan sesuai perannya.</p>
        </div>
        <div class="role-grid">
          <article class="role-card">
            <h3>Orang Tua</h3>
            <p>Pantau tumbuh kembang anak secara mandiri di rumah.</p>
            <ul class="role-list">
              <li><span class="ico"><x-icon name="check" /></span> Mendaftarkan dan mengelola data anak</li>
              <li><span class="ico"><x-icon name="check" /></span> Mencatat asupan makanan harian</li>
              <li><span class="ico"><x-icon name="check" /></span> Melihat riwayat pertumbuhan dan gizi</li>
              <li><span class="ico"><x-icon name="check" /></span> Mendapat rekomendasi menu sesuai kebutuhan</li>
            </ul>
          </article>
          <article class="role-card highlight">
            <h3>Kader Posyandu</h3>
            <p>Kelola pemantauan balita di wilayah binaan dengan mudah.</p>
            <ul class="role-list">
              <li><span class="ico"><x-icon name="check" /></span> Melihat data anak sewilayah posyandu</li>
              <li><span class="ico"><x-icon name="check" /></span> Mencatat hasil pengukuran bulanan</li>
              <li><span class="ico"><x-icon name="check" /></span> Memantau anak yang perlu perhatian</li>
              <li><span class="ico"><x-icon name="check" /></span> Meninjau logbook dan riwayat warga binaan</li>
            </ul>
          </article>
          <article class="role-card">
            <h3>Admin</h3>
            <p>Menjaga kualitas data referensi dan sistem.</p>
            <ul class="role-list">
              <li><span class="ico"><x-icon name="check" /></span> Mengelola data wilayah dan bahan makanan</li>
              <li><span class="ico"><x-icon name="check" /></span> Memverifikasi resep dan data gizi</li>
              <li><span class="ico"><x-icon name="check" /></span> Mengimpor data referensi massal</li>
              <li><span class="ico"><x-icon name="check" /></span> Memantau data anak secara baca-saja</li>
            </ul>
          </article>
        </div>
      </div>
    </section>

    <section class="section section-alt" id="cara-kerja" aria-labelledby="cara-title">
      <div class="wrap">
        <div class="section-head">
          <span class="eyebrow"><x-icon name="bars" /> Cara Kerja</span>
          <h2 id="cara-title">Mulai memantau dalam tiga langkah</h2>
          <p>Sederhana untuk dipakai sehari-hari, baik di rumah maupun di posyandu.</p>
        </div>
        <div class="steps">
          <article class="step">
            <span class="step-num">1</span>
            <h3>Buat Akun &amp; Data Anak</h3>
            <p>Daftar sebagai orang tua atau kader, verifikasi email, lalu lengkapi profil anak beserta tanggal lahirnya.</p>
          </article>
          <article class="step">
            <span class="step-num">2</span>
            <h3>Catat Ukur &amp; Konsumsi</h3>
            <p>Masukkan berat badan, tinggi badan, dan makanan harian anak. Sistem menghitung status gizi secara otomatis.</p>
          </article>
          <article class="step">
            <span class="step-num">3</span>
            <h3>Pantau &amp; Tindak Lanjuti</h3>
            <p>Lihat grafik pertumbuhan, status kecukupan gizi, dan rekomendasi menu untuk menjaga anak tetap tumbuh sehat.</p>
          </article>
        </div>
      </div>
    </section>

    <section class="cta-band" aria-labelledby="cta-title">
      <div class="wrap">
        <div class="cta-inner">
          <div>
            <h2 id="cta-title">Siap mendampingi tumbuh kembang si kecil?</h2>
            <p>Gabung bersama NutriTumbuh dan jadikan pemantauan gizi anak lebih terarah.</p>
          </div>
          <div class="cta-actions">
            <a class="btn btn-primary btn-lg" href="/daftar">Daftar Sekarang</a>
            <a class="btn btn-ghost btn-lg" href="/login">Sudah Punya Akun</a>
          </div>
        </div>
      </div>
    </section>
  </main>

  <footer class="site-footer">
    <div class="wrap footer-grid">
      <div class="footer-brand">
        <img src="/img/only-logo.png" alt="" width="40" height="40">
        <span>NutriTumbuh</span>
      </div>
      <div class="footer-links">
        <a href="#fitur">Fitur</a>
        <a href="#peran">Untuk Siapa</a>
        <a href="/panduan">Panduan</a>
        <a href="/kebijakan">Kebijakan Privasi</a>
        <a href="/login">Masuk</a>
      </div>
      <span>&copy; {{ date('Y') }} NutriTumbuh. Monitoring gizi anak untuk Indonesia sehat.</span>
    </div>
  </footer>
  @vite(['resources/js/nav-drawer.js'])
</body>
</html>
