<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="description" content="Panduan penggunaan NutriTumbuh untuk orang tua, wali, dan kader Posyandu: cara mencatat data anak, memantau pertumbuhan, mencatat makanan, melihat analisis gizi, dan memilih rekomendasi menu.">
  <title>Panduan Penggunaan - NutriTumbuh</title>

  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">

  @vite(['resources/css/globals.css', 'resources/css/styleguide.css', 'resources/css/landing.css', 'resources/css/panduan.css'])
</head>
<body class="landing panduan-page">
  <header class="site-header" data-nav-drawer>
    <div class="wrap nav">
      <a class="brand" href="/" aria-label="Beranda NutriTumbuh">
        <img src="/img/NutrisiTumbuh-Logo.png" alt="Logo NutriTumbuh" width="449" height="170">
      </a>
      <nav class="nav-links" aria-label="Navigasi utama">
        <a href="/#fitur">Fitur</a>
        <a href="/#peran">Untuk Siapa</a>
        <a href="/#cara-kerja">Cara Kerja</a>
        <a href="/panduan" aria-current="page">Panduan</a>
      </nav>
      <div class="nav-actions">
        <a class="btn btn-ghost" href="/login">Masuk</a>
        <a class="btn btn-primary" href="/daftar">Daftar</a>
      </div>
    </div>
  </header>

  <main>
    <section class="hero panduan-hero" aria-labelledby="panduan-title">
      <div class="wrap hero-grid">
        <div class="hero-copy">
          <span class="eyebrow"><x-icon name="memo" /> Panduan Penggunaan</span>
          <h1 id="panduan-title">Cara mudah memantau gizi anak dengan <span>NutriTumbuh</span>.</h1>
          <p class="hero-lead">
            Panduan ini menjelaskan apa saja yang bisa dilakukan di NutriTumbuh, cara memakainya
            langkah demi langkah, dan hal-hal yang perlu diketahui sebelum mulai. Cocok untuk
            orang tua, wali anak, dan kader Posyandu.
          </p>
          <div class="hero-cta">
            <a class="btn btn-primary btn-lg" href="/daftar">Mulai Sekarang</a>
            <a class="btn btn-ghost btn-lg" href="#alur">Lihat Alur Penggunaan</a>
          </div>
          <ul class="hero-points">
            <li><span class="ico"><x-icon name="check" /></span> Bahasa sederhana</li>
            <li><span class="ico"><x-icon name="check" /></span> Untuk orang tua &amp; kader</li>
            <li><span class="ico"><x-icon name="check" /></span> Langkah demi langkah</li>
          </ul>
        </div>

        <aside class="hero-card" aria-label="Ringkasan fitur NutriTumbuh">
          <div class="hero-card-top">
            <span>Yang Bisa Anda Lakukan</span>
            <span class="hero-card-badge">Panduan</span>
          </div>
          <div class="metric-list">
            <div class="metric">
              <span class="metric-label">
                <span class="metric-icon"><x-icon name="user" /></span>
                Catat data anak
              </span>
              <span class="metric-value">Identitas &amp; Ukuran<small>BB dan TB awal</small></span>
            </div>
            <div class="metric">
              <span class="metric-label">
                <span class="metric-icon"><x-icon name="ruler" /></span>
                Pantau pertumbuhan
              </span>
              <span class="metric-value">Status Gizi<small>Grafik berat &amp; tinggi</small></span>
            </div>
            <div class="metric">
              <span class="metric-label">
                <span class="metric-icon"><x-icon name="fork" /></span>
                Catat makanan
              </span>
              <span class="metric-value">Asupan Harian<small>Energi, protein, dan lainnya</small></span>
            </div>
            <div class="metric">
              <span class="metric-label">
                <span class="metric-icon"><x-icon name="sparkle" /></span>
                Lihat saran menu
              </span>
              <span class="metric-value">Resep Pilihan<small>Dari bahan di rumah</small></span>
            </div>
          </div>
          <p class="hero-card-foot">Semua fitur bisa dibuka dari satu akun, kapan saja.</p>
        </aside>
      </div>
    </section>

    <section class="section section-alt" id="fitur" aria-labelledby="fitur-title">
      <div class="wrap">
        <div class="section-head">
          <span class="eyebrow"><x-icon name="grid" /> Fitur Utama</span>
          <h2 id="fitur-title">Apa saja yang bisa dilakukan di NutriTumbuh?</h2>
          <p>Setiap fitur membantu Anda mencatat dan memahami kondisi gizi anak dengan cara yang mudah.</p>
        </div>

        <div class="feature-grid">
          <article class="feature">
            <span class="feature-icon"><x-icon name="user" /></span>
            <h3>Pencatatan Data Anak</h3>
            <p>
              Masukkan identitas anak, tanggal lahir, jenis kelamin, berat badan, dan tinggi badan.
              Anda juga dapat mencatat alergi atau pantangan makanan anak agar saran menu lebih sesuai.
            </p>
          </article>

          <article class="feature">
            <span class="feature-icon"><x-icon name="ruler" /></span>
            <h3>Pemantauan Pertumbuhan</h3>
            <p>
              Catat berat dan tinggi badan anak secara berkala. Aplikasi membantu melihat gambaran
              status gizi anak, menampilkan kategori pemantauan, serta menampilkan grafik pertumbuhan
              berat dan tinggi badan dari waktu ke waktu.
            </p>
          </article>

          <article class="feature">
            <span class="feature-icon"><x-icon name="fork" /></span>
            <h3>Analisis Asupan Gizi</h3>
            <p>
              Catat makanan yang dikonsumsi anak, lalu lihat kandungan energi, protein, lemak,
              karbohidrat, zat besi, dan seng. Aplikasi menunjukkan seberapa banyak kebutuhan gizi
              harian anak yang sudah terpenuhi.
            </p>
          </article>

          <article class="feature">
            <span class="feature-icon"><x-icon name="history" /></span>
            <h3>Riwayat Konsumsi</h3>
            <p>
              Catat beberapa menu dalam satu hari. Setiap menu disimpan sebagai catatan tersendiri
              dan digunakan untuk menghitung total asupan harian. Di menu History, Anda bisa melihat
              riwayat, mencari nama makanan, memilih tampilan per bulan, dan mencetak riwayat.
            </p>
          </article>

          <article class="feature">
            <span class="feature-icon"><x-icon name="sparkle" /></span>
            <h3>Rekomendasi Menu</h3>
            <p>
              Pilih bahan yang ada di rumah, lalu minta saran menu. Aplikasi menampilkan pilihan
              resep beserta bahan, informasi gizi per porsi, dan cara memasak. Saran menu
              mempertimbangkan kebutuhan gizi anak serta alergi atau pantangan yang tercatat.
            </p>
          </article>
        </div>
      </div>
    </section>

    <section class="section" id="alur" aria-labelledby="alur-title">
      <div class="wrap">
        <div class="section-head">
          <span class="eyebrow"><x-icon name="bars" /> Alur Penggunaan</span>
          <h2 id="alur-title">Langkah demi langkah untuk mulai memakai</h2>
          <p>Ikuti urutan berikut agar data anak mudah dibaca dan hasil pemantauan tidak terlewat.</p>
        </div>

        <div class="guide-steps">
          <article class="guide-step">
            <span class="guide-step-num">1</span>
            <div class="guide-step-body">
              <h3>Buat akun dan lengkapi data anak</h3>
              <p>
                Buka halaman Daftar, pilih peran sebagai Orang Tua, lalu isi email dan kata sandi.
                Setelah mendaftar, periksa email untuk melakukan verifikasi. Saat pertama kali memakai
                aplikasi, isi data diri orang tua/wali, lalu data anak: nama, tanggal lahir, jenis
                kelamin, alamat, dan alergi atau pantangan makanan. Terakhir, masukkan berat dan tinggi
                badan awal anak.
              </p>
              <span class="guide-where"><x-icon name="pin" /> Di aplikasi: Daftar → Data Diri Orang Tua → Data Diri Anak → Data Pertumbuhan → Tinjauan</span>
            </div>
          </article>

          <article class="guide-step">
            <span class="guide-step-num">2</span>
            <div class="guide-step-body">
              <h3>Catat pertumbuhan anak secara berkala</h3>
              <p>
                Setelah masuk ke Dashboard, buka bagian <strong>Perkembangan Fisik</strong> lalu tekan
                <strong>+ Catat Pengukuran</strong>. Isi tinggi badan, berat badan, posisi ukur
                (terlentang atau berdiri), dan tanggal pengukuran. Setelah disimpan, angka terbaru dan
                status pemantauan anak akan diperbarui. Grafik pertumbuhan dapat dilihat di menu History.
              </p>
              <span class="guide-where"><x-icon name="pin" /> Di aplikasi: Dashboard → Perkembangan Fisik → + Catat Pengukuran</span>
            </div>
          </article>

          <article class="guide-step">
            <span class="guide-step-num">3</span>
            <div class="guide-step-body">
              <h3>Catat makanan dan minuman harian</h3>
              <p>
                Di Dashboard, buka bagian <strong>Catat Nutrisi</strong>. Pilih
                <strong>Input dari Resep</strong> untuk memilih resep, jumlah porsi, dan bahan yang
                benar-benar dimakan anak. Atau pilih <strong>Input Bahan Manual</strong> untuk mengetik
                nama bahan beserta porsinya dalam gram. Tekan <strong>Hitung Makanan Hari Ini</strong>,
                lalu pilih kondisi anak: <strong>Anak Tidak Sedang Sakit</strong> atau
                <strong>Anak Sedang Sakit</strong>. Untuk menu berikutnya di hari yang sama, ulangi
                langkah ini. Setiap catatan disimpan terpisah dan total asupan harian dihitung dari
                semua catatan tersebut.
              </p>
              <span class="guide-where"><x-icon name="pin" /> Di aplikasi: Dashboard → Catat Nutrisi → Input dari Resep / Input Bahan Manual</span>
            </div>
          </article>

          <article class="guide-step">
            <span class="guide-step-num">4</span>
            <div class="guide-step-body">
              <h3>Lihat hasil analisis dan riwayat</h3>
              <p>
                Saat anak dicatat tidak sedang sakit, aplikasi menampilkan hasil analisis asupan hari
                ini: kandungan energi, protein, lemak, karbohidrat, zat besi, seng, dan zat gizi lain,
                beserta gambaran kecukupannya. Buka menu <strong>History</strong> untuk melihat makanan
                yang tercatat, mencari riwayat makanan, memilih bulan untuk tampilan bulanan, melihat
                grafik pertumbuhan, dan mencetak riwayat.
              </p>
              <span class="guide-where"><x-icon name="pin" /> Di aplikasi: Dashboard → Hasil Analisis Asupan → menu History</span>
            </div>
          </article>

          <article class="guide-step">
            <span class="guide-step-num">5</span>
            <div class="guide-step-body">
              <h3>Lihat rekomendasi menu dari bahan di rumah</h3>
              <p>
                Buka menu <strong>Input</strong> di navigasi atas. Pilih bahan yang tersedia di rumah
                (bisa lebih dari satu, atau ketik namanya untuk mencari), lalu tekan
                <strong>Buat Rekomendasi Makanan</strong>. Aplikasi akan menampilkan beberapa pilihan
                menu. Tekan <strong>Lihat Resep</strong> untuk melihat bahan yang dibutuhkan, informasi
                gizi per porsi, dan cara memasak.
              </p>
              <span class="guide-where"><x-icon name="pin" /> Di aplikasi: menu Input → pilih bahan → Buat Rekomendasi Makanan → Lihat Resep</span>
            </div>
          </article>
        </div>

        <div class="panduan-callout" role="note">
          <span class="panduan-callout-icon"><x-icon name="info" /></span>
          <p>
            <strong>Ingat perbedaannya:</strong> pencatatan makanan harian ada di
            <strong>Dashboard → Catat Nutrisi</strong>, sedangkan menu <strong>Input</strong> di
            navigasi atas dipakai untuk melihat rekomendasi menu dari bahan yang ada di rumah.
          </p>
        </div>
      </div>
    </section>

    <section class="section section-alt" id="batasan" aria-labelledby="batasan-title">
      <div class="wrap">
        <div class="section-head">
          <span class="eyebrow"><x-icon name="info" /> Yang Perlu Diketahui</span>
          <h2 id="batasan-title">Batasan dan catatan penting</h2>
          <p>NutriTumbuh membantu memantau, tetapi ada beberapa hal yang perlu dipahami.</p>
        </div>

        <div class="note-grid">
          <article class="note-card">
            <span class="feature-icon"><x-icon name="fork" /></span>
            <h3>Resep untuk anak 12 bulan ke atas</h3>
            <p>
              Saat ini, pilihan resep yang tersedia di NutriTumbuh ditujukan untuk anak berusia
              12 bulan ke atas. Untuk anak di bawah usia tersebut, konsultasikan kebutuhan
              makanannya dengan tenaga kesehatan.
            </p>
          </article>

          <article class="note-card important">
            <span class="feature-icon note-warn"><x-icon name="warn" /></span>
            <h3>Saat anak sedang sakit</h3>
            <p>
              Anak yang sedang sakit tetap dapat memiliki catatan makanan dan minuman. Namun, catatan
              pada tanggal sakit tidak digunakan dalam analisis kecukupan gizi dan tidak dipakai untuk
              menyesuaikan rekomendasi menu. Catatan tersebut tetap tersimpan di riwayat.
            </p>
          </article>

          <article class="note-card">
            <span class="feature-icon"><x-icon name="info" /></span>
            <h3>Bukan alat diagnosis</h3>
            <p>
              NutriTumbuh adalah alat bantu pemantauan. Hasil status gizi dan saran menu bukan
              diagnosis medis dan bukan pengganti konsultasi dengan kader Posyandu, dokter, atau
              tenaga kesehatan.
            </p>
          </article>
        </div>
      </div>
    </section>

    <section class="section" id="tanya-jawab" aria-labelledby="faq-title">
      <div class="wrap">
        <div class="section-head">
          <span class="eyebrow"><x-icon name="smile" /> Tanya Jawab</span>
          <h2 id="faq-title">Pertanyaan yang sering diajukan</h2>
          <p>Beberapa hal yang mungkin ingin Anda ketahui sebelum mulai memakai NutriTumbuh.</p>
        </div>

        <div class="faq-list">
          <details class="faq-item">
            <summary>Apakah saya bisa mencatat lebih dari satu menu dalam sehari?</summary>
            <p>
              Bisa. Setiap menu yang Anda simpan menjadi catatan tersendiri. Saat melihat analisis
              harian, aplikasi menggabungkan semua catatan makanan pada hari tersebut untuk menghitung
              total asupan harian anak.
            </p>
          </details>

          <details class="faq-item">
            <summary>Mengapa makanan yang dicatat saat anak sakit tidak dianalisis?</summary>
            <p>
              Saat anak sakit, pola makan bisa berbeda dari biasanya. Karena itu, catatan makanan pada
              tanggal sakit tetap disimpan sebagai riwayat, tetapi tidak digunakan dalam analisis
              kecukupan gizi dan tidak dipakai untuk menyesuaikan rekomendasi menu.
            </p>
          </details>

          <details class="faq-item">
            <summary>Di mana saya bisa melihat grafik pertumbuhan anak?</summary>
            <p>
              Buka menu <strong>History</strong> di akun orang tua. Di bagian grafik pertumbuhan Anda
              dapat memilih tampilan berat badan menurut umur (BB/U) atau tinggi badan menurut umur
              (TB/U). Grafik akan terisi setelah ada data pengukuran yang dicatat.
            </p>
          </details>

          <details class="faq-item">
            <summary>Apakah rekomendasi menu mempertimbangkan alergi anak?</summary>
            <p>
              Ya. Lengkapi alergi atau pantangan anak di data anak atau melalui tombol
              <strong>Kelola Alergi</strong> di Dashboard. Jika data alergi belum diisi, aplikasi akan
              memberi tahu bahwa penyaringan bahan alergen tidak dilakukan.
            </p>
          </details>

          <details class="faq-item">
            <summary>Apakah aplikasi ini bisa memastikan diagnosis stunting?</summary>
            <p>
              Tidak. NutriTumbuh hanya membantu memantau pertumbuhan dan asupan gizi anak. Penentuan
              status kesehatan tetap dilakukan oleh kader Posyandu atau tenaga kesehatan melalui
              pemeriksaan langsung.
            </p>
          </details>

          <details class="faq-item">
            <summary>Saya kader Posyandu, apakah panduan ini juga bisa saya gunakan?</summary>
            <p>
              Bisa. Kader dapat memakai panduan ini saat mendampingi orang tua. Setelah masuk dengan
              akun kader, Anda dapat melihat ringkasan data anak binaan, memantau anak yang perlu
              perhatian, mencatat hasil pengukuran, dan membuka riwayat anak di wilayah Posyandu.
            </p>
          </details>
        </div>
      </div>
    </section>

    <section class="cta-band" aria-labelledby="cta-title">
      <div class="wrap">
        <div class="cta-inner">
          <div>
            <h2 id="cta-title">Siap mulai memantau tumbuh kembang si kecil?</h2>
            <p>Daftarkan akun, lengkapi data anak, lalu mulai catat pertumbuhan dan makanannya hari ini.</p>
          </div>
          <div class="cta-actions">
            <a class="btn btn-primary btn-lg" href="/daftar">Daftar Sekarang</a>
            <a class="btn btn-ghost btn-lg" href="/">Kembali ke Beranda</a>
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
        <a href="/#fitur">Fitur</a>
        <a href="/#peran">Untuk Siapa</a>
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
