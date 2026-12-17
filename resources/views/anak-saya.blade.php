<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Anak Saya - NutriTumbuh</title>

  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">

  @vite(['resources/css/globals.css', 'resources/css/anak-saya.css'])
</head>
<body>
  <header class="navbar-ortu" data-nav-drawer>
    <div class="nav-container-ortu">
      <div class="brand-ortu">
        <img src="/img/only-logo.png" alt="Logo NutriTumbuh" class="brand-logo-ortu">
        <span class="brand-text-ortu">NutriTumbuh</span>
      </div>

      <nav class="nav-links-ortu">
        <a href="/db-ortu" class="nav-item-ortu">
          <x-icon name="grid" /> Dashboard
        </a>
        <a href="/input-ortu" class="nav-item-ortu">
          <span class="nav-icon-plus"><x-icon name="plus" /></span> Input
        </a>
        <a href="/history-ortu" class="nav-item-ortu">
          <x-icon name="history" /> History
        </a>
        <a href="/anak-saya" class="nav-item-ortu active" aria-current="page">
          <x-icon name="user" /> Anak Saya
        </a>
      </nav>

      <div class="profile-ortu profile-account">
        <button type="button" class="avatar-initial avatar-sm profile-avatar-btn" id="avatar-ortu" data-profile-trigger aria-label="Buka informasi profil akun">?</button>
        <button type="button" class="btn-logout" data-logout title="Keluar" aria-label="Keluar dari akun"><x-icon name="logout" /></button>
      </div>
    </div>
  </header>

  <main class="anak-saya-content">
    <section class="anak-saya-header">
      <div>
        <p class="anak-saya-eyebrow">Pengelolaan Data Anak</p>
        <h1 class="anak-saya-title">Anak Saya</h1>
        <p class="anak-saya-subtitle">Kelola seluruh profil anak dalam satu akun, lalu pilih anak yang ingin dipantau di dashboard.</p>
      </div>
      <button type="button" class="btn-tambah-anak" id="btn-tambah-anak">
        <x-icon name="plus" /> Tambah Anak
      </button>
    </section>

    <div id="anak-saya-alert" class="anak-saya-alert" role="status" aria-live="polite" hidden></div>

    <section id="anak-saya-loading" class="anak-saya-state">
      <p>Memuat data anak...</p>
    </section>

    <section id="anak-saya-error" class="anak-saya-state anak-saya-state-error" hidden>
      <h2>Gagal memuat data anak</h2>
      <p id="anak-saya-error-text">Periksa koneksi lalu coba lagi.</p>
      <button type="button" class="btn-empty-primary" id="btn-retry-anak">Coba Lagi</button>
    </section>

    <section id="anak-saya-empty" class="ortu-empty-state" hidden>
      <h2>Belum ada data anak</h2>
      <p>Tambahkan profil anak pertama agar Anda dapat mulai memantau pertumbuhan, konsumsi, dan rekomendasi menu.</p>
      <button type="button" class="btn-empty-primary" id="btn-empty-tambah">
        <x-icon name="plus" /> Tambah Anak
      </button>
    </section>

    <section id="anak-saya-grid" class="anak-grid" aria-live="polite"></section>
  </main>

  <div id="modal-form-anak" class="anak-modal-overlay" hidden>
    <div class="anak-modal-card" role="dialog" aria-modal="true" aria-labelledby="modal-anak-title">
      <div class="anak-modal-header">
        <div>
          <h2 id="modal-anak-title">Tambah Anak</h2>
          <p id="modal-anak-subtitle">Isi data anak sesuai dokumen resmi.</p>
        </div>
        <button type="button" class="anak-modal-close" id="btn-tutup-modal" aria-label="Tutup formulir">&times;</button>
      </div>

      <form id="form-anak" novalidate>
        <input type="hidden" id="anak-id">

        <div class="anak-form-field">
          <label for="nama-anak">Nama Lengkap <span class="anak-required">*</span></label>
          <input type="text" id="nama-anak" name="nama" maxlength="100" required placeholder="Contoh: Budi Santoso" autocomplete="off">
        </div>

        <div class="anak-form-row">
          <div class="anak-form-field">
            <label for="tanggal-lahir-anak">Tanggal Lahir <span class="anak-required">*</span></label>
            <input type="date" id="tanggal-lahir-anak" name="tanggal_lahir" required>
            <span class="anak-field-hint">Usia maksimal 60 bulan (5 tahun).</span>
          </div>

          <div class="anak-form-field">
            <label>Jenis Kelamin <span class="anak-required">*</span></label>
            <div class="anak-radio-group">
              <label class="anak-radio-option">
                <input type="radio" name="jenis_kelamin" value="L" required>
                <span>Laki-laki</span>
              </label>
              <label class="anak-radio-option">
                <input type="radio" name="jenis_kelamin" value="P" required>
                <span>Perempuan</span>
              </label>
            </div>
          </div>
        </div>

        <div class="anak-form-field">
          <label for="alamat-anak">Alamat Tempat Tinggal</label>
          <textarea id="alamat-anak" name="alamat" maxlength="500" rows="3" placeholder="Masukkan alamat, RT/RW, kelurahan, kecamatan, kota"></textarea>
        </div>

        <fieldset class="anak-form-field anak-pantangan-field">
          <legend>Alergi / Pantangan Makanan</legend>
          <p class="anak-field-hint">Opsional. Pilih makanan yang harus dihindari anak.</p>
          <div class="anak-pantangan-grid">
            <label class="anak-check-option"><input type="checkbox" name="alergi" value="telur"><span>Telur</span></label>
            <label class="anak-check-option"><input type="checkbox" name="alergi" value="ikan"><span>Ikan</span></label>
            <label class="anak-check-option"><input type="checkbox" name="alergi" value="udang/ebi"><span>Udang / Ebi</span></label>
            <label class="anak-check-option"><input type="checkbox" name="alergi" value="susu sapi/olahannya"><span>Susu Sapi</span></label>
            <label class="anak-check-option"><input type="checkbox" name="alergi" value="kedelai"><span>Kedelai</span></label>
            <label class="anak-check-option"><input type="checkbox" name="alergi" value="gluten"><span>Gluten</span></label>
            <label class="anak-check-option"><input type="checkbox" name="alergi" value="wijen"><span>Wijen</span></label>
            <label class="anak-check-option"><input type="checkbox" name="alergi" value="kacang-kacangan"><span>Kacang-kacangan</span></label>
          </div>
        </fieldset>

        <p id="form-anak-error" class="anak-form-error" role="alert" hidden></p>

        <div class="anak-modal-footer">
          <button type="button" class="anak-btn-secondary" id="btn-batal-modal">Batal</button>
          <button type="submit" class="anak-btn-primary" id="btn-simpan-anak">Simpan</button>
        </div>
      </form>
    </div>
  </div>

  @vite(['resources/js/api.js'])
  @vite(['resources/js/profile-menu.js'])
  @vite(['resources/js/nav-drawer.js'])
  @vite(['resources/js/anak-saya.js'])
</body>
</html>
