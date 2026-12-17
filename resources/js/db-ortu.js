import {
    formatPersentaseAkg,
    labelStatusGizi,
    PESAN_TANPA_CATATAN,
    tidakAdaCatatanMakan,
} from './gizi-format.js';

/**
 * Dashboard Orang Tua - Dynamic Controller (SKPL v2.0 - 2-Tab & Modal Kondisi Anak)
 * File: db-ortu.js
 */
document.addEventListener('DOMContentLoaded', async () => {
    // ==========================================
    // 1. STATE DATA USER DAN ANAK AKTIF
    // ==========================================
    const legacyOrtu = safeParse(sessionStorage.getItem('ortuDataStep1'));
    const legacyAnak = safeParse(sessionStorage.getItem('anakDataStep2'));
    const legacyGrowth = safeParse(sessionStorage.getItem('pertumbuhanDataStep3'));

    let namaOrtu = legacyOrtu && legacyOrtu.namaLengkap;
    let namaAnak = null;
    let tglLahirAnak = null;
    let tinggi = null;
    let berat = null;
    let kategoriTerakhir = null;
    let pesanKategori = null;
    let profilAnak = null;
    let profilAnakId = null;
    let muatToken = 0;

    function safeParse(s) {
        try { return s ? JSON.parse(s) : null; } catch { return null; }
    }

    function inisial(nama) {
        if (!nama) return '?';
        return nama.trim().split(/\s+/).slice(0, 2).map((w) => w[0]).join('').toUpperCase();
    }

    function hitungUmur(tanggalLahir) {
        if (!tanggalLahir) return "-";
        const lahir = new Date(tanggalLahir);
        const hariIni = new Date();
        let tahun = hariIni.getFullYear() - lahir.getFullYear();
        let bulan = hariIni.getMonth() - lahir.getMonth();
        if (bulan < 0 || (bulan === 0 && hariIni.getDate() < lahir.getDate())) {
            tahun--;
            bulan += 12;
        }
        if (tahun > 0) return `${tahun} Tahun ${bulan} Bulan`;
        return `${bulan} Bulan`;
    }

    const labelKategori = {
        NORMAL_LOW_RISK: 'Normal',
        AT_RISK_MONITORING: 'Perlu Pemantauan',
        HIGH_RISK_REFERRAL: 'Perlu Rujukan',
    };

    const emptyState = document.getElementById('ortu-empty-state');
    const pageContent = document.getElementById('ortu-page-content');
    const emptyTitle = document.getElementById('ortu-empty-title');
    const emptyText = document.getElementById('ortu-empty-text');
    const emptyAction = document.getElementById('ortu-empty-action');

    function tampilkanEmpty({ judul, teks, labelAksi, href }) {
        if (pageContent) pageContent.hidden = true;
        if (!emptyState) return;
        if (emptyTitle) emptyTitle.textContent = judul;
        if (emptyText) emptyText.textContent = teks;
        if (emptyAction) {
            emptyAction.textContent = labelAksi;
            emptyAction.href = href;
        }
        emptyState.hidden = false;
    }

    function sembunyikanEmpty() {
        if (emptyState) emptyState.hidden = true;
        if (pageContent) pageContent.hidden = false;
    }

    function renderProfil() {
        const avOrtu = document.getElementById('avatar-ortu');
        const avAnak = document.getElementById('avatar-anak');
        if (avOrtu && namaOrtu) avOrtu.textContent = inisial(namaOrtu);

        const greeting = document.getElementById('greeting-parent');
        if (greeting) greeting.textContent = namaOrtu || 'Bunda';

        const childName = document.getElementById('child-name');
        const childInline = document.getElementById('child-name-inline');
        const childAnalysis = document.getElementById('child-name-analysis');
        const childAge = document.getElementById('child-age');
        const modalChild = document.getElementById('modal-child-name');
        const tbValue = document.getElementById('tb-value');
        const bbValue = document.getElementById('bb-value');
        const badgeText = document.getElementById('status-badge-text');
        const badge = document.getElementById('status-badge-header');

        if (!namaAnak) {
            if (avAnak) avAnak.textContent = '?';
            if (childName) childName.textContent = 'Belum ada anak';
            if (childInline) childInline.textContent = 'Si Kecil';
            if (childAnalysis) childAnalysis.textContent = 'Si Kecil';
            if (childAge) childAge.textContent = '-';
            if (modalChild) modalChild.textContent = 'Si Kecil';
            if (tbValue) tbValue.textContent = '-';
            if (bbValue) bbValue.textContent = '-';
            if (badgeText) badgeText.textContent = 'Belum diukur';
            if (badge) {
                badge.title = '';
                const dot = badge.querySelector('.status-dot');
                if (dot) dot.style.background = '#9ca3af';
            }
            return;
        }

        const namaDepan = namaAnak.split(/\s+/)[0] || namaAnak;
        if (avAnak) avAnak.textContent = inisial(namaAnak);
        if (childName) childName.textContent = namaAnak;
        if (childInline) childInline.textContent = namaDepan;
        if (childAnalysis) childAnalysis.textContent = namaDepan;
        if (childAge) childAge.textContent = hitungUmur(tglLahirAnak);
        if (modalChild) modalChild.textContent = namaDepan;
        if (tbValue) tbValue.textContent = (tinggi !== undefined && tinggi !== null && tinggi !== '') ? tinggi : '-';
        if (bbValue) bbValue.textContent = (berat !== undefined && berat !== null && berat !== '') ? berat : '-';

        if (badgeText) badgeText.textContent = labelKategori[kategoriTerakhir] || 'Belum diukur';
        if (badge) {
            badge.title = pesanKategori || '';
            const dot = badge.querySelector('.status-dot');
            if (dot) {
                dot.style.background = kategoriTerakhir === 'HIGH_RISK_REFERRAL'
                    ? '#dc2626'
                    : (kategoriTerakhir === 'AT_RISK_MONITORING'
                        ? '#d97706'
                        : (kategoriTerakhir ? '#16a34a' : '#9ca3af'));
            }
        }
    }

    // ==========================================
    // 2. TAB SYSTEM LOGIC (SKPL-F-06)
    // ==========================================
    let activeTab = 'tab-resep';
    const tabBtns = document.querySelectorAll('.tab-btn');
    const tabContents = document.querySelectorAll('.tab-content');
    
    tabBtns.forEach(btn => {
        btn.addEventListener('click', () => {
            tabBtns.forEach(b => b.classList.remove('active'));
            tabContents.forEach(c => c.classList.remove('active'));
            btn.classList.add('active');
            activeTab = btn.dataset.tab;
            document.getElementById(activeTab).classList.add('active');
        });
    });

    // ==========================================
    // 3. TAB 1: INPUT BERDASARKAN RESEP
    // ==========================================
    const resepSelect = document.getElementById('resep-select');
    const resepBahanContainer = document.getElementById('resep-bahan-container');
    const bahanResepList = document.getElementById('bahan-resep-list');
    const resepPorsiInput = document.getElementById('resep-porsi');
    let loadedRecipes = {};

    async function loadResepDropdown() {
        if (!resepSelect) return;
        try {
            if (window.NutriApi && window.NutriApi.getToken()) {
                const statusTampil = ['DATA_LENGKAP', 'TERVERIFIKASI'];
                const res = await window.NutriApi.get('/resep?limit=100');
                const items = Array.isArray(res) ? res : (res && res.data) || [];
                const tersedia = items.filter(r => !r.status_verifikasi_data || statusTampil.includes(r.status_verifikasi_data));
                resepSelect.innerHTML = '';
                if (tersedia.length === 0) {
                    resepSelect.innerHTML = '<option value="">-- Belum ada resep terverifikasi --</option>';
                    return;
                }
                resepSelect.innerHTML = '<option value="">-- Pilih Resep Makanan --</option>';
                tersedia.forEach(r => {
                    loadedRecipes[r.resep_id || r.id] = r;
                    const opt = document.createElement('option');
                    opt.value = r.resep_id || r.id;
                    opt.textContent = r.nama_resep;
                    resepSelect.appendChild(opt);
                });
            }
        } catch (e) {
            console.warn('Gagal memuat resep dari API:', e);
            resepSelect.innerHTML = '<option value="">Gagal memuat daftar resep</option>';
        }
    }
    loadResepDropdown();

    if (resepSelect) {
        resepSelect.addEventListener('change', async () => {
            const resepId = resepSelect.value;
            if (!resepId) {
                resepBahanContainer.style.display = 'none';
                bahanResepList.innerHTML = '';
                return;
            }

            let detail = loadedRecipes[resepId];
            try {
                if (window.NutriApi) {
                    const fetched = await window.NutriApi.get(`/resep/${resepId}`);
                    if (fetched) detail = fetched;
                }
            } catch (err) {
                console.warn('Gagal memuat detail resep:', err);
            }

            const bahanArr = (detail && (detail.bahans || detail.bahan || detail.RESEP_BAHAN)) || [];
            resepBahanContainer.dataset.porsiHasil = (detail && detail.jumlah_porsi_hasil) || 1;
            bahanResepList.innerHTML = '';

            if (bahanArr.length === 0) {
                bahanResepList.innerHTML = '<p style="font-size:12px;opacity:0.8;">Tidak ada rincian bahan terdaftar.</p>';
            } else {
                bahanArr.forEach((b) => {
                    const bahanId = b.bahan_id || b.id;
                    const namaBahan = b.nama_bahan || (b.bahan_makanan && b.bahan_makanan.nama_bahan) || 'Bahan Makanan';
                    const gramEkuivalen = b.takaran_gram_ekuivalen ?? null;
                    const bisaDihitung = gramEkuivalen !== null && Number(gramEkuivalen) > 0;
                    const takaranStr = b.takaran_jumlah
                        ? `${b.takaran_jumlah} ${b.takaran_satuan || 'g'}`
                        : (bisaDihitung ? `${gramEkuivalen}g` : 'Takaran belum tersedia');

                    const label = document.createElement('label');
                    label.className = 'bahan-resep-item';
                    label.innerHTML = `
                        <input type="checkbox" class="cb-bahan-resep" value="${bahanId}" data-nama="${namaBahan}" data-gram="${bisaDihitung ? gramEkuivalen : ''}" ${bisaDihitung ? 'checked' : 'disabled'}>
                        <div class="bahan-teks">
                            <span>${namaBahan}</span>
                            <span class="bahan-takaran">${takaranStr}</span>
                        </div>
                    `;
                    bahanResepList.appendChild(label);
                });
            }
            resepBahanContainer.style.display = 'block';
        });
    }

    // ==========================================
    // 4. TAB 2: INPUT BAHAN MANUAL
    // ==========================================
    const foodInput = document.getElementById('food-input');
    const foodTags = document.getElementById('food-tags');
    const foodPorsi = document.getElementById('food-porsi');
    const saranBox = document.getElementById('food-suggest');
    
    let catatItems = [];

    function porsiAktif() {
        const v = foodPorsi ? parseFloat(foodPorsi.value) : 100;
        return Number.isFinite(v) && v > 0 ? Math.min(v, 2000) : 100;
    }

    function gambarUlangTag() {
        if (!foodTags) return;
        foodTags.innerHTML = '';
        catatItems.forEach((item) => {
            const tag = document.createElement('span');
            tag.className = 'food-tag';
            tag.innerHTML = `${item.nama} `
                + `<button type="button" class="tag-porsi" data-nama="${item.nama}">${item.porsi}g</button> `
                + `<button class="tag-remove" data-nama="${item.nama}">`
                + `<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" style="width:12px;height:12px;"><path d="M18 6 6 18M6 6l12 12"/></svg></button>`;
            
            tag.querySelector('.tag-remove').addEventListener('click', () => {
                catatItems = catatItems.filter((i) => i.nama.toLowerCase() !== item.nama.toLowerCase());
                gambarUlangTag();
            });
            foodTags.appendChild(tag);
        });
    }

    function tutupSaran() {
        if (saranBox) { saranBox.style.display = 'none'; saranBox.innerHTML = ''; }
    }

    let catatTimer = null;
    if (foodInput) {
        foodInput.addEventListener('input', () => {
            clearTimeout(catatTimer);
            const kata = foodInput.value.trim();
            if (kata.length < 2 || !(window.NutriApi && window.NutriApi.getToken())) {
                tutupSaran();
                return;
            }
            catatTimer = setTimeout(async () => {
                try {
                    const hasil = await window.NutriApi.bahanSearch(kata, 8);
                    const items = Array.isArray(hasil) ? hasil : (hasil && hasil.data) || [];
                    if (!saranBox || items.length === 0) {
                        tutupSaran();
                        return;
                    }
                    saranBox.innerHTML = '';
                    items.forEach((b) => {
                        const el = document.createElement('button');
                        el.type = 'button';
                        el.className = 'saran-item';
                        el.innerHTML = `<strong>${b.nama_bahan}</strong> <span>${b.kelompok_gizi || ''}</span>`;
                        el.addEventListener('mousedown', (e) => {
                            e.preventDefault();
                            if (!catatItems.some((i) => i.nama.toLowerCase() === b.nama_bahan.toLowerCase())) {
                                catatItems.push({ id: b.id, nama: b.nama_bahan, porsi: porsiAktif() });
                                gambarUlangTag();
                            }
                            foodInput.value = '';
                            tutupSaran();
                            foodInput.focus();
                        });
                        saranBox.appendChild(el);
                    });
                    saranBox.style.display = 'block';
                } catch {
                    tutupSaran();
                }
            }, 300);
        });

        foodInput.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') tutupSaran();
            if (e.key === 'Enter') {
                e.preventDefault();
                if (foodInput.value.trim()) {
                    const val = foodInput.value.trim();
                    if (!catatItems.some((i) => i.nama.toLowerCase() === val.toLowerCase())) {
                        catatItems.push({ id: null, nama: val, porsi: porsiAktif() });
                        gambarUlangTag();
                    }
                    foodInput.value = '';
                    tutupSaran();
                }
            }
        });
        foodInput.addEventListener('blur', () => setTimeout(tutupSaran, 150));
    }

    // ==========================================
    // 5. MODAL POP-UP LOGIC (SKPL-F-15)
    // ==========================================
    const modalKondisi = document.getElementById('modal-kondisi-anak');
    const btnSehat = document.getElementById('btn-kondisi-sehat');
    const btnSakit = document.getElementById('btn-kondisi-sakit');
    const btnBatal = document.getElementById('btn-kondisi-batal');

    function bukaModalKondisi() {
        if (modalKondisi) modalKondisi.style.display = 'flex';
    }

    function tutupModalKondisi() {
        if (modalKondisi) modalKondisi.style.display = 'none';
    }

    if (btnBatal) btnBatal.addEventListener('click', tutupModalKondisi);

    // ==========================================
    // 5b. MODAL KELOLA ALERGI / PANTANGAN
    // ==========================================
    const modalAlergi = document.getElementById('modal-alergi-anak');
    const btnKelolaAlergi = document.getElementById('btn-kelola-alergi');
    const btnAlergiBatal = document.getElementById('btn-alergi-batal');
    const btnAlergiSimpan = document.getElementById('btn-alergi-simpan');

    function isiModalAlergi() {
        const aktif = new Set(
            ((profilAnak && profilAnak.pantangan) || [])
                .map((item) => item.alergen)
                .filter(Boolean)
        );

        document.querySelectorAll('input[name="alergi-modal"]').forEach((input) => {
            input.checked = aktif.has(input.value);
        });
    }

    function tutupModalAlergi() {
        if (modalAlergi) modalAlergi.style.display = 'none';
    }

    if (btnKelolaAlergi) {
        btnKelolaAlergi.addEventListener('click', () => {
            if (!profilAnakId) return alert('Data anak belum tersedia.');
            isiModalAlergi();
            if (modalAlergi) modalAlergi.style.display = 'flex';
        });
    }

    if (btnAlergiBatal) btnAlergiBatal.addEventListener('click', tutupModalAlergi);

    if (btnAlergiSimpan) {
        btnAlergiSimpan.addEventListener('click', async () => {
            if (!profilAnakId) return;

            const opsi = Array.from(document.querySelectorAll('input[name="alergi-modal"]'));
            const nilaiDikenal = new Set(opsi.map((input) => input.value));
            const pantanganLain = ((profilAnak && profilAnak.pantangan) || [])
                .filter((item) => item.bahan_id || (item.alergen && !nilaiDikenal.has(item.alergen)))
                .map((item) => item.bahan_id
                    ? { bahan_id: item.bahan_id, jenis: item.jenis || 'PANTANGAN' }
                    : { alergen: item.alergen, jenis: item.jenis || 'ALERGI' });
            const pantangan = [
                ...pantanganLain,
                ...opsi
                    .filter((input) => input.checked)
                    .map((input) => ({ alergen: input.value, jenis: 'ALERGI' })),
            ];

            const teksAsli = btnAlergiSimpan.textContent;
            btnAlergiSimpan.textContent = 'Menyimpan...';
            btnAlergiSimpan.disabled = true;

            try {
                await window.NutriApi.anakUpdate(profilAnakId, { pantangan });
                if (profilAnak) profilAnak.pantangan = pantangan;
                tutupModalAlergi();
            } catch (err) {
                alert((err && err.message) || 'Gagal menyimpan alergi.');
            } finally {
                btnAlergiSimpan.textContent = teksAsli;
                btnAlergiSimpan.disabled = false;
            }
        });
    }

    // ==========================================
    // 5c. MODAL CATAT PENGUKURAN BB/TB
    // ==========================================
    const modalUkur = document.getElementById('modal-ukur-ortu');
    const formUkur = document.getElementById('form-ukur-ortu');
    const btnCatatUkur = document.getElementById('btn-catat-ukur');
    const btnUkurBatal = document.getElementById('btn-ukur-ortu-batal');
    const btnUkurSimpan = document.getElementById('btn-ukur-ortu-simpan');
    const inputUkurTinggi = document.getElementById('ukur-ortu-tinggi');
    const inputUkurBerat = document.getElementById('ukur-ortu-berat');
    const inputUkurPosisi = document.getElementById('ukur-ortu-posisi');
    const inputUkurTanggal = document.getElementById('ukur-ortu-tanggal');
    const ukurError = document.getElementById('ukur-ortu-error');
    const ukurHasil = document.getElementById('ukur-ortu-hasil');

    function tanggalLokalHariIni() {
        const d = new Date();
        const bulan = String(d.getMonth() + 1).padStart(2, '0');
        const tanggal = String(d.getDate()).padStart(2, '0');
        return `${d.getFullYear()}-${bulan}-${tanggal}`;
    }

    function labelKategoriUkur(kategori) {
        return labelKategori[kategori] || 'Belum diukur';
    }

    function perbaruiRingkasanUkur(hasil, beratBadan, tinggiBadan) {
        const kategori = hasil.kategori_pemantauan || null;
        const pesan = hasil.pesan || null;

        tinggi = tinggiBadan;
        berat = beratBadan;
        kategoriTerakhir = kategori;
        pesanKategori = pesan;

        const tbValue = document.getElementById('tb-value');
        const bbValue = document.getElementById('bb-value');
        if (tbValue) tbValue.textContent = tinggiBadan;
        if (bbValue) bbValue.textContent = beratBadan;

        const badgeText = document.getElementById('status-badge-text');
        const badge = document.getElementById('status-badge-header');
        if (badgeText) badgeText.textContent = labelKategoriUkur(kategori);
        if (badge) {
            if (pesan) badge.title = pesan;
            const dot = badge.querySelector('.status-dot');
            if (dot) {
                dot.style.background = kategori === 'HIGH_RISK_REFERRAL'
                    ? '#dc2626'
                    : (kategori === 'AT_RISK_MONITORING' ? '#d97706' : '#16a34a');
            }
        }

        const analysis = document.getElementById('analysis-text');
        if (analysis && pesan) {
            analysis.textContent = pesan;
        }

        if (ukurHasil) {
            ukurHasil.textContent = `Pengukuran tersimpan: ${tinggiBadan} cm, ${beratBadan} kg. Status: ${labelKategoriUkur(kategori)}.`;
            ukurHasil.style.display = 'block';
        }
    }

    function bukaModalUkur() {
        if (!profilAnakId) {
            alert('Data anak belum tersedia. Muat ulang dashboard lalu coba lagi.');
            return;
        }

        if (formUkur) formUkur.reset();
        if (ukurError) ukurError.style.display = 'none';

        const hariIni = tanggalLokalHariIni();
        if (inputUkurTanggal) {
            inputUkurTanggal.value = hariIni;
            inputUkurTanggal.max = hariIni;
            if (profilAnak && profilAnak.tanggal_lahir) {
                inputUkurTanggal.min = profilAnak.tanggal_lahir;
            }
        }

        if (modalUkur) modalUkur.style.display = 'flex';
        if (inputUkurTinggi) inputUkurTinggi.focus();
    }

    function tutupModalUkur() {
        if (modalUkur) modalUkur.style.display = 'none';
    }

    if (btnCatatUkur) btnCatatUkur.addEventListener('click', bukaModalUkur);
    if (btnUkurBatal) btnUkurBatal.addEventListener('click', tutupModalUkur);

    if (formUkur) {
        formUkur.addEventListener('submit', async (event) => {
            event.preventDefault();

            if (!profilAnakId) return;

            const beratBadan = Number(inputUkurBerat ? inputUkurBerat.value : 0);
            const tinggiBadan = Number(inputUkurTinggi ? inputUkurTinggi.value : 0);

            if (!(beratBadan > 0) || !(tinggiBadan > 0)) {
                if (ukurError) {
                    ukurError.textContent = 'Berat dan tinggi badan wajib diisi dengan angka lebih dari nol.';
                    ukurError.style.display = 'block';
                }
                return;
            }

            const teksAsli = btnUkurSimpan.textContent;
            if (ukurError) ukurError.style.display = 'none';
            btnUkurSimpan.textContent = 'Menyimpan...';
            btnUkurSimpan.disabled = true;

            try {
                const hasil = await window.NutriApi.ukurCreate(profilAnakId, {
                    berat_badan_kg: beratBadan,
                    tinggi_badan_cm: tinggiBadan,
                    tanggal_ukur: inputUkurTanggal.value,
                    posisi_ukur: inputUkurPosisi.value,
                });

                perbaruiRingkasanUkur(hasil, beratBadan, tinggiBadan);
                tutupModalUkur();
            } catch (err) {
                if (ukurError) {
                    ukurError.textContent = (err && err.message) || 'Gagal menyimpan pengukuran.';
                    ukurError.style.display = 'block';
                }
            } finally {
                btnUkurSimpan.textContent = teksAsli;
                btnUkurSimpan.disabled = false;
            }
        });
    }

    // ==========================================
    // 6. SUBMIT KONSUMSI & AKG PROCESS
    // ==========================================
    const btnCalculate = document.getElementById('btn-calculate');
    const catatError = document.getElementById('catat-error');
    const catatHasil = document.getElementById('catat-hasil');

    function tampilGalatCatat(pesan) {
        if (!catatError) return;
        catatError.textContent = pesan;
        catatError.style.display = 'block';
    }

    // Klik tombol Hitung Makanan Hari Ini -> Buka Pop-Up Kondisi Anak
    if (btnCalculate) {
        btnCalculate.addEventListener('click', () => {
            if (catatError) catatError.style.display = 'none';
            if (catatHasil) catatHasil.style.display = 'none';

            if (activeTab === 'tab-resep') {
                const resepId = resepSelect ? resepSelect.value : null;
                if (!resepId) return alert('Silakan pilih resep terlebih dahulu!');
                const checkedBahan = document.querySelectorAll('.cb-bahan-resep:checked');
                if (checkedBahan.length === 0) return alert('Pilih minimal satu bahan resep yang dikonsumsi anak!');
            } else {
                if (catatItems.length === 0) return alert('Silakan tambahkan makanan manual terlebih dahulu!');
            }

            bukaModalKondisi();
        });
    }

    // Pilihan: Anak Tidak Sakit
    if (btnSehat) {
        btnSehat.addEventListener('click', () => {
            tutupModalKondisi();
            simpanKonsumsi('TIDAK_SAKIT');
        });
    }

    // Pilihan: Anak Sakit
    if (btnSakit) {
        btnSakit.addEventListener('click', () => {
            tutupModalKondisi();
            simpanKonsumsi('SAKIT');
        });
    }

    async function simpanKonsumsi(statusKondisi) {
        if (!(window.NutriApi && window.NutriApi.getToken())) {
            alert('Silakan login terlebih dahulu.');
            window.location.href = '/login';
            return;
        }

        const anakId = await window.NutriApi.getActiveAnakId();
        if (!anakId) {
            tampilGalatCatat('Belum ada data anak. Tambahkan profil anak terlebih dahulu.');
            return;
        }

        const hariIni = tanggalLokalHariIni();

        const asliText = btnCalculate.innerHTML;
        btnCalculate.innerHTML = 'Menyimpan...';
        btnCalculate.disabled = true;

        try {
            // 1. Simpan Kondisi Harian (SKPL-F-15)
            await window.NutriApi.post(`/anak/${anakId}/kondisi-harian`, {
                tanggal: hariIni,
                status_kondisi: statusKondisi
            });

            // 2. Susun Payload Konsumsi Harian
            let payload = {
                tanggal_konsumsi: hariIni,
                metode_input: activeTab === 'tab-resep' ? 'RESEP' : 'MANUAL'
            };

            if (activeTab === 'tab-resep') {
                const resepId = resepSelect.value;
                const checkedBahan = Array.from(document.querySelectorAll('.cb-bahan-resep:checked'));
                const porsiDikonsumsi = parseFloat(resepPorsiInput ? resepPorsiInput.value : 1) || 1;
                const porsiHasil = parseFloat(resepBahanContainer.dataset.porsiHasil) || 1;

                payload.resep_id = resepId;
                payload.jumlah_porsi_dikonsumsi = porsiDikonsumsi;
                payload.items = checkedBahan
                    .filter((cb) => Number(cb.dataset.gram) > 0)
                    .map((cb) => ({
                        bahan_id: cb.value,
                        jumlah: (parseFloat(cb.dataset.gram) / porsiHasil) * porsiDikonsumsi,
                        satuan: 'g'
                    }));
            } else {
                const items = [];
                for (const item of catatItems) {
                    let id = item.id;
                    if (!id) {
                        const searchRes = await window.NutriApi.bahanSearch(item.nama, 1);
                        const resArr = Array.isArray(searchRes) ? searchRes : (searchRes && searchRes.data) || [];
                        if (resArr.length > 0) id = resArr[0].id;
                    }
                    if (id) {
                        items.push({ bahan_id: id, jumlah: item.porsi, satuan: 'g' });
                    }
                }
                payload.items = items;
            }

            if (payload.items.length === 0) {
                tampilGalatCatat('Tidak ada bahan yang cocok di katalog. Perbaiki nama makanan lalu coba lagi.');
                return;
            }

            // 3. Simpan Konsumsi ke API (SKPL-F-16)
            await window.NutriApi.post(`/anak/${anakId}/konsumsi`, payload);

            // 4. Jika Sakit -> Tampilkan Banner Khusus INVALID (SKPL-F-16)
            if (statusKondisi === 'SAKIT') {
                catatHasil.innerHTML = `
                    <div class="banner-sakit" style="background:#fef2f2;border:1px solid #fecaca;color:#991b1b;padding:16px;border-radius:12px;margin-top:16px;display:flex;gap:12px;align-items:center;">
                        <span style="font-size:24px;">⚠️</span>
                        <div style="font-size:14px;line-height:1.4;">Anak tercatat sedang sakit pada tanggal ini — data konsumsi tidak digunakan dalam analisis.</div>
                    </div>
                    <a href="/history-ortu" class="hasil-link" style="display:inline-block;margin-top:12px;font-weight:600;color:#006a38;text-decoration:none;">Lihat History →</a>
                `;
                catatHasil.style.display = 'block';
            } else {
                // Jika Sehat -> Tampilkan Analisis Gizi AKG
                const analisis = await window.NutriApi.get(`/anak/${anakId}/analisis-gizi?tanggal=${hariIni}`);
                tampilkanAnalisis(analisis);
            }

            if (activeTab === 'tab-manual') {
                catatItems = [];
                gambarUlangTag();
            }
        } catch (err) {
            tampilGalatCatat((err && err.message) || 'Gagal menyimpan konsumsi. Coba lagi.');
        } finally {
            btnCalculate.innerHTML = asliText;
            btnCalculate.disabled = false;
        }
    }

    // ==========================================
    // 7. FORMAT TAMPILAN ANALISIS GIZI (UI CARD BARU)
    // ==========================================
    function formatNamaZatGizi(nama) {
        const kamus = {
            energi: 'Energi',
            protein: 'Protein',
            lemak: 'Lemak',
            karbohidrat: 'Karbohidrat',
            zat_besi: 'Zat Besi',
            zinc: 'Zinc / Seng',
            vitamin_a: 'Vitamin A',
            vitamin_c: 'Vitamin C',
            kalsium: 'Kalsium',
            serat: 'Serat'
        };
        return kamus[nama.toLowerCase()] || nama.replace(/_/g, ' ').replace(/\b\w/g, l => l.toUpperCase());
    }

    function formatLabelStatus(status) {
        const kunci = String(status || '').toLowerCase().replace(/\s+/g, '_');
        const peta = {
            sangat_kurang: { bg: '#fee2e2', text: '#991b1b', border: '#f87171' },
            kurang: { bg: '#fef3c7', text: '#92400e', border: '#fbbf24' },
            cukup: { bg: '#dcfce7', text: '#166534', border: '#4ade80' },
            baik: { bg: '#dcfce7', text: '#166534', border: '#4ade80' },
            lebih: { bg: '#e0e7ff', text: '#3730a3', border: '#818cf8' },
            tidak_tersedia: { bg: '#f3f4f6', text: '#374151', border: '#d1d5db' },
            belum_ada_data: { bg: '#f3f4f6', text: '#374151', border: '#d1d5db' },
            data_tidak_lengkap: { bg: '#fef3c7', text: '#92400e', border: '#fbbf24' }
        };
        const gaya = peta[kunci] || { bg: '#f3f4f6', text: '#374151', border: '#d1d5db' };
        return { ...gaya, teks: labelStatusGizi(status) };
    }

    const satuanZatGizi = {
        energi: 'kkal',
        protein: 'g',
        lemak: 'g',
        karbohidrat: 'g',
        zat_besi: 'mg',
        seng: 'mg',
    };

    function formatJumlahZatGizi(total, zat) {
        if (total === null || total === undefined) {
            return 'Data tidak tersedia';
        }

        const angka = Number(total);
        if (!Number.isFinite(angka)) {
            return 'Data tidak tersedia';
        }

        const nilai = new Intl.NumberFormat('id-ID', { maximumFractionDigits: 2 }).format(angka);
        const satuan = satuanZatGizi[String(zat || '').toLowerCase()] || '';

        return `${nilai}${satuan ? ` ${satuan}` : ''}`;
    }

    function tampilkanAnalisis(data) {
        if (!catatHasil) return;

        const tanpaCatatan = tidakAdaCatatanMakan(data);

        if (data.analisis_status !== 'dianalisis' && (!data.ringkasan || data.ringkasan.length === 0)) {
            const pesan = data.penanda
                || (tanpaCatatan
                    ? PESAN_TANPA_CATATAN
                    : (data.status_analisis === 'TIDAK_DAPAT_DIANALISIS_TIDAK_ADA_DATA_VALID'
                        ? 'Data konsumsi hari ini tidak valid sehingga belum dapat dianalisis.'
                        : 'Belum ada data konsumsi yang dapat dianalisis pada tanggal ini.'));
            catatHasil.innerHTML = `
                <div style="background:#ffffff;border-radius:12px;padding:20px;color:#374151;border:1px solid #e5e7eb;box-shadow:0 4px 6px -1px rgba(0,0,0,0.1);margin-top:16px;">
                    <p style="margin:0;font-size:14px;color:#6b7280;text-align:center;">${pesan}</p>
                </div>
            `;
            catatHasil.style.display = 'block';
            return;
        }

        const zatBelumLengkap = (data.ringkasan || [])
            .filter((r) => ['tidak_tersedia', 'data_tidak_lengkap'].includes(String((r && r.status) || '').toLowerCase()))
            .map((r) => formatNamaZatGizi(r.zat_gizi));
        const pesanDataSebagian = zatBelumLengkap.length > 0
            ? `<div style="margin:0 0 12px;padding:10px 14px;background:#fffbeb;border-left:4px solid #f59e0b;border-radius:4px;font-size:13px;color:#92400e;line-height:1.5;">
                    Sebagian bahan belum memiliki data gizi lengkap. Nilai untuk <strong>${zatBelumLengkap.join(', ')}</strong> hanya dihitung dari bahan yang datanya tersedia.
                </div>`
            : '';

        const cards = (data.ringkasan || []).map((r) => {
            const namaFormat = formatNamaZatGizi(r.zat_gizi);
            const statusConfig = formatLabelStatus(r.status);
            const nilaiAkg = formatPersentaseAkg(r.persentase_akg);
            const nilaiTotal = formatJumlahZatGizi(r.total, r.zat_gizi);
            const persen = Number(r.persentase_akg);
            const barWidth = Number.isFinite(persen) ? Math.min(persen, 100) : 0;

            return `
                <div style="background:#f9fafb;border:1px solid #e5e7eb;border-radius:10px;padding:12px 14px;box-shadow:0 1px 2px rgba(0,0,0,0.04);">
                    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:8px;">
                        <span style="font-weight:600;font-size:15px;color:#111827;">${namaFormat}</span>
                        <span style="background:${statusConfig.bg};color:${statusConfig.text};border:1px solid ${statusConfig.border};font-size:12px;font-weight:700;padding:2px 8px;border-radius:9999px;">
                            ${statusConfig.teks}
                        </span>
                    </div>
                    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:6px;">
                        <span style="font-size:12px;color:#6b7280;">Kandungan:</span>
                        <strong style="font-size:15px;color:#111827;">${nilaiTotal}</strong>
                    </div>
                    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:6px;">
                        <span style="font-size:12px;color:#6b7280;">Pemenuhan AKG:</span>
                        <strong style="font-size:16px;color:#111827;">${nilaiAkg}</strong>
                    </div>
                    <div style="width:100%;height:8px;background:#e5e7eb;border-radius:9999px;overflow:hidden;">
                        <div style="width:${barWidth}%;height:100%;background:${statusConfig.text};border-radius:9999px;"></div>
                    </div>
                </div>
            `;
        }).join('');

        catatHasil.innerHTML = `
            <div style="background:#ffffff;border-radius:16px;padding:20px;color:#1f2937;box-shadow:0 10px 15px -3px rgba(0,0,0,0.1), 0 4px 6px -4px rgba(0,0,0,0.1);margin-top:16px;border:1px solid #e5e7eb;">
                <div style="border-bottom:1px solid #f3f4f6;padding-bottom:12px;margin-bottom:14px;">
                    <h3 style="margin:0;font-size:18px;font-weight:700;color:#0f172a;">Hasil Analisis Asupan Hari Ini</h3>
                    <p style="margin:4px 0 0;font-size:13px;color:#64748b;">Standar Kebutuhan Usia: <strong>${data.kelompok_umur || '1–3 Tahun'}</strong></p>
                </div>

                ${pesanDataSebagian}

                <div style="display:grid;grid-template-columns:repeat(auto-fit, minmax(220px, 1fr));gap:10px;">
                    ${cards}
                </div>

                ${data.catatan ? `
                    <div style="margin-top:14px;padding:10px 14px;background:#f8fafc;border-left:4px solid #3b82f6;border-radius:4px;font-size:12px;color:#475569;line-height:1.5;">
                        ℹ️ ${data.catatan}
                    </div>
                ` : ''}

                <div style="margin-top:16px;text-align:right;">
                    <a href="/history-ortu" style="display:inline-flex;align-items:center;gap:6px;font-size:14px;font-weight:600;color:#006a38;text-decoration:none;padding:6px 12px;border-radius:8px;background:#f0fdf4;border:1px solid #bbf7d0;">
                        Lihat Riwayat & History Lengkap →
                    </a>
                </div>
            </div>
        `;

        catatHasil.style.display = 'block';
        catatHasil.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    }

    // ==========================================
    // 8. MUAT & GANTI ANAK AKTIF
    // ==========================================
    function resetKontenAnak() {
        namaAnak = null;
        tglLahirAnak = null;
        tinggi = null;
        berat = null;
        kategoriTerakhir = null;
        pesanKategori = null;
        profilAnak = null;
        profilAnakId = null;

        if (catatItems) {
            catatItems = [];
            gambarUlangTag();
        }
        if (catatError) catatError.style.display = 'none';
        if (catatHasil) {
            catatHasil.style.display = 'none';
            catatHasil.innerHTML = '';
        }
        tutupSaran();
        if (resepSelect) resepSelect.value = '';
        if (resepBahanContainer) resepBahanContainer.style.display = 'none';
        if (bahanResepList) bahanResepList.innerHTML = '';
        if (ukurHasil) {
            ukurHasil.style.display = 'none';
            ukurHasil.textContent = '';
        }
        if (modalKondisi) modalKondisi.style.display = 'none';
        if (modalAlergi) modalAlergi.style.display = 'none';
        if (modalUkur) modalUkur.style.display = 'none';
    }

    async function muatDataAnak(force = true) {
        const token = ++muatToken;
        resetKontenAnak();

        if (!(window.NutriApi && window.NutriApi.getToken())) {
            namaAnak = (legacyAnak && legacyAnak.namaAnak) || null;
            tglLahirAnak = legacyAnak && legacyAnak.tanggalLahirAnak;
            tinggi = legacyGrowth && legacyGrowth.tinggiBadan;
            berat = legacyGrowth && legacyGrowth.beratBadan;
            renderProfil();
            if (namaAnak) {
                sembunyikanEmpty();
            } else {
                tampilkanEmpty({
                    judul: 'Belum ada data anak',
                    teks: 'Tambahkan profil anak terlebih dahulu agar dashboard dapat menampilkan data pertumbuhan dan asupan gizi.',
                    labelAksi: 'Tambah Anak',
                    href: '/anak-saya',
                });
            }
            return;
        }

        try {
            const { anak } = await window.NutriApi.getActiveAnak({ force });
            if (token !== muatToken) return;

            if (!anak) {
                renderProfil();
                tampilkanEmpty({
                    judul: 'Belum ada data anak',
                    teks: 'Tambahkan profil anak terlebih dahulu agar dashboard dapat menampilkan data pertumbuhan dan asupan gizi.',
                    labelAksi: 'Tambah Anak',
                    href: '/anak-saya',
                });
                return;
            }

            const id = String(anak.anak_id || anak.id || '');
            const [detail, riwayat] = await Promise.all([
                window.NutriApi.anakDetail(id),
                window.NutriApi.ukurRiwayat(id).catch(() => []),
            ]);
            if (token !== muatToken) return;

            profilAnak = detail;
            profilAnakId = id;
            namaAnak = detail.nama || anak.nama || 'Anak';
            tglLahirAnak = detail.tanggal_lahir || anak.tanggal_lahir || null;

            const arr = Array.isArray(riwayat) ? riwayat : [];
            if (arr.length > 0) {
                const terakhir = arr.reduce((a, b) =>
                    new Date(a.tanggal_ukur) > new Date(b.tanggal_ukur) ? a : b
                );
                tinggi = terakhir.tinggi_cm;
                berat = terakhir.berat_kg;
                kategoriTerakhir = terakhir.kategori_pemantauan || null;
                pesanKategori = terakhir.pesan || null;
            }

            renderProfil();
            sembunyikanEmpty();
        } catch (err) {
            if (token !== muatToken) return;
            console.warn('Gagal memuat data anak:', err && err.message);
            renderProfil();
            tampilkanEmpty({
                judul: 'Gagal memuat data anak',
                teks: (err && err.message) || 'Periksa koneksi lalu coba lagi.',
                labelAksi: 'Muat Ulang',
                href: window.location.href,
            });
        }
    }

    window.addEventListener('nutri:anak-changed', () => {
        muatDataAnak(false);
    });

    (async () => {
        if (window.NutriApi && window.NutriApi.getToken()) {
            try {
                const me = await window.NutriApi.me();
                if (me && me.nama) {
                    namaOrtu = me.nama;
                    renderProfil();
                }
            } catch {
                // abaikan: data anak tetap dicoba dimuat
            }
        }
        await muatDataAnak(true);
    })();
});
