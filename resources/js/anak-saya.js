import {
  adalahGalatSesi,
  formatTanggalIndonesia,
  formatUsiaAnak,
  idAnak,
  labelJenisKelamin,
} from './anak-utils.js';

document.addEventListener('DOMContentLoaded', () => {
  const ALERGEN_DIKENAL = new Set([
    'telur',
    'ikan',
    'udang/ebi',
    'susu sapi/olahannya',
    'kedelai',
    'gluten',
    'wijen',
    'kacang-kacangan',
  ]);

  const loadingEl = document.getElementById('anak-saya-loading');
  const errorEl = document.getElementById('anak-saya-error');
  const errorTextEl = document.getElementById('anak-saya-error-text');
  const emptyEl = document.getElementById('anak-saya-empty');
  const gridEl = document.getElementById('anak-saya-grid');
  const alertEl = document.getElementById('anak-saya-alert');
  const btnTambah = document.getElementById('btn-tambah-anak');
  const btnEmptyTambah = document.getElementById('btn-empty-tambah');
  const btnRetry = document.getElementById('btn-retry-anak');

  const modal = document.getElementById('modal-form-anak');
  const modalTitle = document.getElementById('modal-anak-title');
  const modalSubtitle = document.getElementById('modal-anak-subtitle');
  const form = document.getElementById('form-anak');
  const formError = document.getElementById('form-anak-error');
  const inputId = document.getElementById('anak-id');
  const inputNama = document.getElementById('nama-anak');
  const inputTanggal = document.getElementById('tanggal-lahir-anak');
  const inputAlamat = document.getElementById('alamat-anak');
  const btnSimpan = document.getElementById('btn-simpan-anak');
  const btnTutup = document.getElementById('btn-tutup-modal');
  const btnBatal = document.getElementById('btn-batal-modal');

  let daftarAnak = [];
  let anakAktifId = null;
  let editingId = null;
  let editingDetail = null;
  let submitting = false;
  let alertTimer = null;

  function inisial(nama) {
    if (!nama) return '?';
    return nama.trim().split(/\s+/).slice(0, 2).map((w) => w[0]).join('').toUpperCase();
  }

  function tampilAlert(pesan, jenis = 'success') {
    if (!alertEl) return;
    if (alertTimer) clearTimeout(alertTimer);
    alertEl.hidden = false;
    alertEl.textContent = pesan;
    alertEl.className = `anak-saya-alert anak-saya-alert-${jenis}`;
    alertTimer = setTimeout(() => {
      alertEl.hidden = true;
    }, 5000);
  }

  function pesanGalat(err) {
    if (err && err.errors && typeof err.errors === 'object') {
      const pesan = Object.values(err.errors)
        .flat()
        .filter(Boolean)
        .join(' ');
      if (pesan) return pesan;
    }
    return (err && err.message) || 'Terjadi kesalahan. Coba lagi.';
  }

  function usiaBulanDariTanggal(tanggal) {
    if (!tanggal) return null;
    const lahir = new Date(`${String(tanggal).slice(0, 10)}T00:00:00`);
    if (Number.isNaN(lahir.getTime())) return null;
    const sekarang = new Date();
    let bulan = (sekarang.getFullYear() - lahir.getFullYear()) * 12
      + (sekarang.getMonth() - lahir.getMonth());
    if (sekarang.getDate() < lahir.getDate()) bulan -= 1;
    return Math.max(bulan, 0);
  }

  function infoUsia(item) {
    if (item && item.usia_bulan !== undefined && item.usia_bulan !== null) {
      return formatUsiaAnak(item.usia_bulan);
    }
    return formatUsiaAnak(usiaBulanDariTanggal(item && item.tanggal_lahir));
  }

  function buat(tag, className, text) {
    const el = document.createElement(tag);
    if (className) el.className = className;
    if (text !== undefined) el.textContent = text;
    return el;
  }

  function kartuAnak(item) {
    const itemId = idAnak(item);
    const aktif = itemId === anakAktifId;
    const card = buat('article', `anak-card${aktif ? ' active' : ''}`);
    card.dataset.anakId = itemId;

    const top = buat('div', 'anak-card-top');
    const avatar = buat('div', 'avatar-initial anak-card-avatar', inisial(item.nama));
    const identity = buat('div', 'anak-card-identity');

    const nameRow = buat('div', 'anak-card-name-row');
    nameRow.appendChild(buat('h2', 'anak-card-name', item.nama || 'Tanpa Nama'));
    if (aktif) {
      const badge = buat('span', 'anak-active-badge', 'Anak Aktif');
      nameRow.appendChild(badge);
    }
    identity.appendChild(nameRow);
    identity.appendChild(buat(
      'p',
      'anak-card-meta',
      `${labelJenisKelamin(item.jenis_kelamin)} · ${infoUsia(item)}`
    ));
    top.append(avatar, identity);

    const details = buat('div', 'anak-card-details');
    const tanggal = buat('div', 'anak-card-detail');
    tanggal.append(
      buat('span', 'anak-card-detail-label', 'Tanggal lahir'),
      buat('strong', '', formatTanggalIndonesia(item.tanggal_lahir))
    );
    details.appendChild(tanggal);

    const actions = buat('div', 'anak-card-actions');

    const btnPilih = buat(
      'button',
      `anak-action-btn anak-action-select${aktif ? ' is-active' : ''}`,
      aktif ? 'Sedang Dipantau' : 'Pilih Anak'
    );
    btnPilih.type = 'button';
    btnPilih.disabled = aktif;
    btnPilih.addEventListener('click', () => {
      window.NutriApi.selectActiveAnak(itemId);
      anakAktifId = itemId;
      renderDaftar();
      tampilAlert(`Anak aktif diganti ke ${item.nama || 'anak terpilih'}.`);
    });

    const btnEdit = buat('button', 'anak-action-btn anak-action-edit', 'Ubah');
    btnEdit.type = 'button';
    btnEdit.addEventListener('click', () => bukaModalEdit(itemId));

    const btnHapus = buat('button', 'anak-action-btn anak-action-delete', 'Hapus');
    btnHapus.type = 'button';
    btnHapus.addEventListener('click', () => hapusAnak(item));

    actions.append(btnPilih, btnEdit, btnHapus);
    card.append(top, details, actions);
    return card;
  }

  function renderDaftar() {
    if (!gridEl) return;
    gridEl.innerHTML = '';

    if (daftarAnak.length === 0) {
      emptyEl.hidden = false;
      gridEl.hidden = true;
      return;
    }

    emptyEl.hidden = true;
    gridEl.hidden = false;
    daftarAnak.forEach((item) => gridEl.appendChild(kartuAnak(item)));
  }

  function tampilkanLoading() {
    loadingEl.hidden = false;
    errorEl.hidden = true;
    emptyEl.hidden = true;
    gridEl.hidden = true;
  }

  function tampilkanError(err) {
    loadingEl.hidden = true;
    gridEl.hidden = true;
    emptyEl.hidden = true;
    errorEl.hidden = false;
    if (errorTextEl) {
      errorTextEl.textContent = pesanGalat(err);
    }
  }

  async function muatDaftar(force = false) {
    if (!(window.NutriApi && window.NutriApi.getToken())) {
      window.location.href = '/login';
      return;
    }
    tampilkanLoading();
    try {
      const { list, anak } = await window.NutriApi.getActiveAnak({ force });
      daftarAnak = Array.isArray(list) ? list : [];
      anakAktifId = anak ? idAnak(anak) : null;
      loadingEl.hidden = true;
      renderDaftar();
    } catch (err) {
      if (adalahGalatSesi(err)) return;
      tampilkanError(err);
    }
  }

  function aturTanggalMaksimal() {
    if (!inputTanggal) return;
    const d = new Date();
    const bulan = String(d.getMonth() + 1).padStart(2, '0');
    const tanggal = String(d.getDate()).padStart(2, '0');
    inputTanggal.max = `${d.getFullYear()}-${bulan}-${tanggal}`;
  }

  function bersihkanErrorForm() {
    if (!formError) return;
    formError.hidden = true;
    formError.textContent = '';
  }

  function tampilkanErrorForm(pesan) {
    if (!formError) return;
    formError.hidden = false;
    formError.textContent = pesan;
  }

  function resetCheckboxAlergi() {
    form.querySelectorAll('input[name="alergi"]').forEach((input) => {
      input.checked = false;
    });
  }

  function bukaModalTambah() {
    editingId = null;
    editingDetail = null;
    form.reset();
    resetCheckboxAlergi();
    inputId.value = '';
    bersihkanErrorForm();
    aturTanggalMaksimal();
    modalTitle.textContent = 'Tambah Anak';
    modalSubtitle.textContent = 'Isi data anak sesuai dokumen resmi.';
    btnSimpan.textContent = 'Simpan Anak';
    modal.hidden = false;
    document.body.classList.add('anak-modal-open');
    setTimeout(() => inputNama.focus(), 30);
  }

  async function bukaModalEdit(id) {
    try {
      const detail = await window.NutriApi.anakDetail(id);
      editingId = id;
      editingDetail = detail;
      form.reset();
      resetCheckboxAlergi();
      inputId.value = id;
      inputNama.value = detail.nama || '';
      inputTanggal.value = String(detail.tanggal_lahir || '').slice(0, 10);
      inputAlamat.value = detail.alamat || '';

      const jk = form.querySelector(`input[name="jenis_kelamin"][value="${detail.jenis_kelamin}"]`);
      if (jk) jk.checked = true;

      const alergen = new Set(
        (Array.isArray(detail.pantangan) ? detail.pantangan : [])
          .map((item) => item.alergen)
          .filter(Boolean)
      );
      form.querySelectorAll('input[name="alergi"]').forEach((input) => {
        input.checked = alergen.has(input.value);
      });

      bersihkanErrorForm();
      aturTanggalMaksimal();
      modalTitle.textContent = 'Ubah Data Anak';
      modalSubtitle.textContent = `Perbarui informasi ${detail.nama || 'anak'}.`;
      btnSimpan.textContent = 'Simpan Perubahan';
      modal.hidden = false;
      document.body.classList.add('anak-modal-open');
      setTimeout(() => inputNama.focus(), 30);
    } catch (err) {
      tampilAlert(pesanGalat(err), 'error');
    }
  }

  function tutupModal() {
    if (submitting) return;
    modal.hidden = true;
    document.body.classList.remove('anak-modal-open');
  }

  function susunPantangan() {
    const preserved = [];
    const lama = Array.isArray(editingDetail && editingDetail.pantangan)
      ? editingDetail.pantangan
      : [];
    lama.forEach((item) => {
      if (item.bahan_id) {
        preserved.push({ bahan_id: item.bahan_id, jenis: item.jenis || 'PANTANGAN' });
        return;
      }
      if (item.alergen && !ALERGEN_DIKENAL.has(item.alergen)) {
        preserved.push({ alergen: item.alergen, jenis: item.jenis || 'ALERGI' });
      }
    });

    const dipilih = Array.from(form.querySelectorAll('input[name="alergi"]:checked'))
      .map((input) => ({ alergen: input.value, jenis: 'ALERGI' }));

    return [...preserved, ...dipilih];
  }

  async function simpanAnak(event) {
    event.preventDefault();
    if (submitting) return;
    bersihkanErrorForm();

    const nama = inputNama.value.trim();
    const tanggalLahir = inputTanggal.value;
    const jkInput = form.querySelector('input[name="jenis_kelamin"]:checked');
    const alamat = inputAlamat.value.trim();

    if (!nama) {
      tampilkanErrorForm('Nama anak wajib diisi.');
      inputNama.focus();
      return;
    }
    if (!tanggalLahir) {
      tampilkanErrorForm('Tanggal lahir wajib diisi.');
      inputTanggal.focus();
      return;
    }
    const usiaBulan = usiaBulanDariTanggal(tanggalLahir);
    if (usiaBulan !== null && usiaBulan > 60) {
      tampilkanErrorForm('Usia anak tidak boleh lebih dari 60 bulan.');
      inputTanggal.focus();
      return;
    }
    if (!jkInput) {
      tampilkanErrorForm('Jenis kelamin wajib dipilih.');
      return;
    }

    const payload = {
      nama,
      tanggal_lahir: tanggalLahir,
      jenis_kelamin: jkInput.value,
      alamat: alamat || null,
      pantangan: susunPantangan(),
    };

    submitting = true;
    const teksAsli = btnSimpan.textContent;
    btnSimpan.textContent = 'Menyimpan...';
    btnSimpan.disabled = true;

    try {
      if (editingId) {
        await window.NutriApi.anakUpdate(editingId, payload);
      } else {
        const dibuat = await window.NutriApi.anakCreate(payload);
        if (!anakAktifId && dibuat && dibuat.anak_id) {
          window.NutriApi.selectActiveAnak(dibuat.anak_id);
        }
      }

      const pesan = editingId
        ? `Data anak "${nama}" berhasil diperbarui.`
        : `Data anak "${nama}" berhasil ditambahkan.`;

      submitting = false;
      tutupModal();
      await muatDaftar(true);
      tampilAlert(pesan);
    } catch (err) {
      tampilkanErrorForm(pesanGalat(err));
    } finally {
      submitting = false;
      btnSimpan.textContent = teksAsli;
      btnSimpan.disabled = false;
    }
  }

  async function hapusAnak(item) {
    const id = idAnak(item);
    if (!id) return;
    const yakin = window.confirm(
      `Hapus data anak "${item.nama || 'ini'}"? Riwayat pertumbuhan, konsumsi, dan rekomendasi anak ini ikut terhapus dan tidak dapat dikembalikan.`
    );
    if (!yakin) return;

    try {
      await window.NutriApi.anakDelete(id);
      await muatDaftar(true);
      tampilAlert(`Data anak "${item.nama || ''}" berhasil dihapus.`);
    } catch (err) {
      tampilAlert(pesanGalat(err), 'error');
    }
  }

  if (btnTambah) btnTambah.addEventListener('click', bukaModalTambah);
  if (btnEmptyTambah) btnEmptyTambah.addEventListener('click', bukaModalTambah);
  if (btnRetry) btnRetry.addEventListener('click', () => muatDaftar(true));
  if (btnTutup) btnTutup.addEventListener('click', tutupModal);
  if (btnBatal) btnBatal.addEventListener('click', tutupModal);
  if (form) form.addEventListener('submit', simpanAnak);

  if (modal) {
    modal.addEventListener('mousedown', (event) => {
      if (event.target === modal) tutupModal();
    });
  }
  document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape' && modal && !modal.hidden) tutupModal();
  });

  if (window.NutriApi && window.NutriApi.me) {
    window.NutriApi.me()
      .then((me) => {
        const avatar = document.getElementById('avatar-ortu');
        if (avatar && me && me.nama) avatar.textContent = inisial(me.nama);
      })
      .catch(() => {});
  }

  muatDaftar(false);
});
