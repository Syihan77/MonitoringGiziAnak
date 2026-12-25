/**
 * NutriTumbuh API client — dinas backend Laravel /api/v1 (envelope SKPL §5.4.1).
 *
 * Sukses: { success: true, data, message }
 * Galat:  { success: false, error_code, message, errors? }
 *
 * Diekspos sebagai window.NutriApi agar bisa dipakai skrip inline Blade.
 */
import { idAnak, resolveActiveAnak, unwrapAnakList } from './anak-utils.js';

(function () {
  const BASE = '/api/v1';
  const K_TOKEN = 'nutrisi_token';
  const K_ROLE = 'nutrisi_role';
  const K_USER_ID = 'nutrisi_user_id';
  const K_ANAK_AKTIF_PREFIX = 'nutrisi_active_anak_';
  const EVENT_ANAK_BERUBAH = 'nutri:anak-changed';

  let anakCache = null;
  let anakCachePromise = null;

  class ApiError extends Error {
    constructor(errorCode, message, status, errors) {
      super(message || errorCode);
      this.name = 'ApiError';
      this.error_code = errorCode;
      this.status = status;
      this.errors = errors || null;
    }
  }

  function getToken() {
    return localStorage.getItem(K_TOKEN);
  }

  function setSession({ token, role, user_id }) {
    if (token) localStorage.setItem(K_TOKEN, token);
    if (role) localStorage.setItem(K_ROLE, role);
    if (user_id) localStorage.setItem(K_USER_ID, user_id);
  }

  function clearSession() {
    localStorage.removeItem(K_TOKEN);
    localStorage.removeItem(K_ROLE);
    localStorage.removeItem(K_USER_ID);
  }

  function arahkanKeLogin() {
    if (!window.location.pathname.startsWith('/login')) {
      window.location.href = '/login';
    }
  }

  function requireAuth() {
    if (!getToken()) {
      arahkanKeLogin();
      throw new ApiError('UNAUTHENTICATED', 'Silakan login terlebih dahulu.', 401);
    }
    return getToken();
  }

  async function request(method, path, body) {
    const headers = { Accept: 'application/json', 'Content-Type': 'application/json' };
    const token = getToken();
    if (token) headers.Authorization = `Bearer ${token}`;

    let res;
    try {
      res = await fetch(BASE + path, {
        method,
        headers,
        body: body === undefined ? undefined : JSON.stringify(body),
      });
    } catch {
      throw new ApiError(
        'NETWORK_ERROR',
        'Tidak dapat terhubung ke server. Periksa koneksi internet lalu coba lagi.',
        0,
      );
    }

    let json = null;
    try {
      json = await res.json();
    } catch {
      if (res.status === 401) {
        clearSession();
        arahkanKeLogin();
        throw new ApiError('UNAUTHENTICATED', 'Sesi tidak valid. Silakan login kembali.', 401);
      }
      throw new ApiError('NETWORK_ERROR', `Respons server tidak valid (HTTP ${res.status}).`, res.status);
    }

    if (json && json.success === true) {
      return json.data;
    }

    const code = (json && json.error_code) || 'UNKNOWN_ERROR';
    const message = (json && json.message) || `Terjadi kesalahan (HTTP ${res.status}).`;

    // Sesi kedaluwarsa / tidak sah -> buang token, arahkan ke login.
    if (code === 'TOKEN_EXPIRED' || code === 'UNAUTHENTICATED') {
      clearSession();
      arahkanKeLogin();
    }

    throw new ApiError(code, message, res.status, json && json.errors);
  }

  const get = (path) => request('GET', path);
  const post = (path, body) => request('POST', path, body);
  const put = (path, body) => request('PUT', path, body);
  const del = (path) => request('DELETE', path);

  function kunciAnakAktif() {
    const userId = localStorage.getItem(K_USER_ID) || 'tamu';
    return `${K_ANAK_AKTIF_PREFIX}${userId}`;
  }

  function getStoredActiveAnakId() {
    const tersimpan = localStorage.getItem(kunciAnakAktif());
    if (tersimpan) return tersimpan;
    try {
      return sessionStorage.getItem('lastAnakId') || null;
    } catch {
      return null;
    }
  }

  function writeStoredActiveAnakId(anakId) {
    if (anakId) localStorage.setItem(kunciAnakAktif(), anakId);
    else localStorage.removeItem(kunciAnakAktif());
    try {
      if (anakId) sessionStorage.setItem('lastAnakId', anakId);
      else sessionStorage.removeItem('lastAnakId');
    } catch {
      // sessionStorage bisa diblokir; localStorage tetap sumber utama.
    }
  }

  function emitAnakChanged(detail) {
    try {
      window.dispatchEvent(new CustomEvent(EVENT_ANAK_BERUBAH, { detail }));
    } catch {
      // Lingkungan tanpa CustomEvent tidak memengaruhi penyimpanan state.
    }
  }

  function invalidateAnakCache() {
    anakCache = null;
    anakCachePromise = null;
  }

  async function getAnakList({ force = false } = {}) {
    requireAuth();
    if (anakCache && !force) return anakCache;
    if (anakCachePromise && !force) return anakCachePromise;
    anakCachePromise = get('/anak?limit=100')
      .then((response) => {
        anakCache = unwrapAnakList(response);
        return anakCache;
      })
      .finally(() => {
        anakCachePromise = null;
      });
    return anakCachePromise;
  }

  async function getActiveAnak({ force = false } = {}) {
    const list = await getAnakList({ force });
    const storedId = getStoredActiveAnakId();
    const { anak } = resolveActiveAnak(list, storedId);
    if (anak && idAnak(anak) !== storedId) {
      writeStoredActiveAnakId(idAnak(anak));
    }
    if (!anak && storedId) {
      writeStoredActiveAnakId(null);
    }
    return { anak, list };
  }

  async function getActiveAnakId() {
    const { anak } = await getActiveAnak();
    return anak ? idAnak(anak) : null;
  }

  function setActiveAnakId(anakId) {
    const sebelumnya = getStoredActiveAnakId();
    const baru = anakId ? String(anakId) : null;
    writeStoredActiveAnakId(baru);
    if (sebelumnya !== baru) {
      emitAnakChanged({ anak_id: baru });
    }
  }

  function selectActiveAnak(anakId) {
    setActiveAnakId(anakId);
  }

  async function anakCreate(payload) {
    const hasil = await post('/anak', payload);
    invalidateAnakCache();
    return hasil;
  }

  async function anakUpdate(id, payload) {
    const hasil = await put(`/anak/${id}`, payload);
    invalidateAnakCache();
    return hasil;
  }

  async function anakDelete(id) {
    const hasil = await del(`/anak/${id}`);
    invalidateAnakCache();
    const daftar = await getAnakList({ force: true }).catch(() => []);
    let active = getStoredActiveAnakId();
    if (!active || !daftar.some((item) => idAnak(item) === String(active))) {
      const pengganti = daftar[0] || null;
      active = pengganti ? idAnak(pengganti) : null;
      writeStoredActiveAnakId(active);
    }
    emitAnakChanged({ anak_id: active, action: 'delete', deleted_id: String(id) });
    return hasil;
  }

  /**
   * Kirim data onboarding yang tertunda setelah login pasca-verifikasi.
   * Data disimpan di localStorage agar bertahan lintas tab (mis. tautan email).
   */
  async function flushPendingOnboarding(email) {
    const raw = localStorage.getItem('pendingOnboarding');
    if (!raw) return null;

    let pending;
    try {
      pending = JSON.parse(raw);
    } catch {
      localStorage.removeItem('pendingOnboarding');
      return null;
    }

    if (!pending || !pending.anak || !pending.email) return null;
    if (email && String(pending.email).toLowerCase() !== String(email).toLowerCase()) return null;

    // Onboarding server sudah mungkin dimaterialisasi saat login. Cocokkan
    // nama + tanggal lahir agar data lokal lama tidak membuat anak duplikat.
    const daftar = await get('/anak?limit=100');
    const items = unwrapAnakList(daftar);
    const normal = (value) => String(value || '').trim().toLowerCase();
    const cocok = items.find((item) => (
      normal(item.nama) === normal(pending.anak.nama)
      && String(item.tanggal_lahir || '').slice(0, 10)
        === String(pending.anak.tanggal_lahir || '').slice(0, 10)
    ));
    if (cocok) {
      invalidateAnakCache();
      writeStoredActiveAnakId(cocok.anak_id);
      localStorage.removeItem('pendingOnboarding');
      ['ortuDataStep1', 'anakDataStep2', 'pertumbuhanDataStep3', 'registrationComplete']
        .forEach((k) => sessionStorage.removeItem(k));
      return { anak_id: cocok.anak_id };
    }

    // Simpan anak_id setelah anak dibuat agar retry tidak membuat anak ganda.
    let anakId = pending.anak_id;
    if (!anakId) {
      const anak = await post('/anak', pending.anak);
      anakId = anak.anak_id;
      pending.anak_id = anakId;
      localStorage.setItem('pendingOnboarding', JSON.stringify(pending));
    }

    if (pending.pertumbuhan) {
      await window.NutriApi.ukurCreate(anakId, pending.pertumbuhan);
    }

    invalidateAnakCache();
    writeStoredActiveAnakId(anakId);
    localStorage.removeItem('pendingOnboarding');
    ['ortuDataStep1', 'anakDataStep2', 'pertumbuhanDataStep3', 'registrationComplete']
      .forEach((k) => sessionStorage.removeItem(k));

    return { anak_id: anakId };
  }

  window.NutriApi = {
    ApiError,
    getToken,
    setSession,
    clearSession,
    redirectToLogin: arahkanKeLogin,
    requireAuth,
    getRole: () => localStorage.getItem(K_ROLE),
    getUserId: () => localStorage.getItem(K_USER_ID),
    request,
    get,
    post,
    put,
    del,
    register: (payload) => post('/auth/register', payload),
    resendVerification: (email) => post('/auth/email/verification-notification', { email }),
    flushPendingOnboarding,
    forgotPassword: (email) => post('/auth/forgot-password', { email }),
    resetPassword: (payload) => post('/auth/reset-password', payload),
    login: async (email, password, role) => {
      const payload = { email, password };
      if (role) payload.role = role;
      const data = await post('/auth/login', payload);
      setSession(data);
      return data;
    },
    switchRole: async (role) => {
      const data = await post('/auth/switch-role', { role });
      setSession(data);
      return data;
    },
    logout: async () => {
      try {
        await post('/auth/logout', {});
      } finally {
        clearSession();
        try {
          sessionStorage.clear();
        } catch {
          // abaikan: privasi sebisa mungkin
        }
      }
    },
    me: () => get('/me'),
    anakList: (params) => {
      const query = new URLSearchParams();
      query.set('limit', String((params && params.limit) || 100));
      if (params && params.page) query.set('page', String(params.page));
      return get(`/anak?${query.toString()}`);
    },
    getAnakList,
    getActiveAnak,
    getActiveAnakId,
    selectActiveAnak,
    setActiveAnakId,
    getStoredActiveAnakId,
    invalidateAnakCache,
    anakCreate,
    anakUpdate,
    anakDelete,
    anakDetail: (id) => get(`/anak/${id}`),
    ukurCreate: (anakId, payload) => post(`/anak/${anakId}/pertumbuhan`, payload),
    ukurRiwayat: (anakId, params) => {
      const q = params ? `?${new URLSearchParams(params).toString()}` : '';
      return get(`/anak/${anakId}/pertumbuhan${q}`);
    },
    trenPertumbuhan: (anakId, params) => {
      const q = params ? `?${new URLSearchParams(params).toString()}` : '';
      return get(`/anak/${anakId}/tren-pertumbuhan${q}`);
    },
    konsumsiList: (anakId, tanggal) => get(`/anak/${anakId}/konsumsi?tanggal=${tanggal}`),
    konsumsiRentang: (anakId, dari, sampai) => get(`/anak/${anakId}/konsumsi?dari_tanggal=${dari}&sampai_tanggal=${sampai}`),
    bahanSearch: (q, limit) => get(`/bahan-makanan?q=${encodeURIComponent(q)}&limit=${limit || 10}&untuk_konsumsi=1`),
    rekomendasi: (anakId, payload) => post(`/anak/${anakId}/rekomendasi-menu`, payload),
    resepDetail: (id) => get(`/resep/${id}`),
    bindLogoutButtons,
  };

  /**
   * Popup konfirmasi logout + auto-bind ke semua [data-logout].
   * Dipanggil otomatis saat DOM siap; aman dipanggil ulang.
   */
  function bindLogoutButtons() {
    if (bindLogoutButtons._done) return;
    bindLogoutButtons._done = true;

    const css = '.btn-logout{display:inline-flex;align-items:center;justify-content:center;'
      + 'width:40px;height:40px;border-radius:50%;border:1px solid #e5e7eb;background:#fff;'
      + 'color:#6b7280;cursor:pointer;font-size:18px;flex:none;}'
      + '.btn-logout:hover{color:#dc2626;border-color:#dc2626;background:#fef2f2;}'
      + '.nl-overlay{position:fixed;inset:0;background:rgba(17,24,39,.5);display:flex;'
      + 'align-items:center;justify-content:center;padding:20px;z-index:9999;}'
      + '.nl-card{background:#fff;border-radius:16px;max-width:360px;width:100%;padding:24px;text-align:center;'
      + 'box-shadow:0 20px 60px rgba(0,0,0,.25);}'
      + '.nl-card h3{margin:0 0 8px;font-size:18px;color:#111827;}'
      + '.nl-card p{margin:0 0 20px;font-size:14px;color:#6b7280;line-height:1.5;}'
      + '.nl-actions{display:flex;gap:10px;}'
      + '.nl-btn{flex:1;border-radius:10px;padding:12px;font-size:14px;font-weight:700;cursor:pointer;border:1px solid #e5e7eb;}'
      + '.nl-batal{background:#fff;color:#374151;}'
      + '.nl-ya{background:#dc2626;border-color:#dc2626;color:#fff;}'
      + '.nl-ya:disabled{opacity:.6;cursor:default;}';
    const style = document.createElement('style');
    style.textContent = css;
    document.head.appendChild(style);

    document.addEventListener('click', (e) => {
      const btn = e.target.closest('[data-logout]');
      if (!btn) return;
      e.preventDefault();
      tampilPopupLogout();
    });

    function tampilPopupLogout() {
      tutupPopupLogout();

      const overlay = document.createElement('div');
      overlay.className = 'nl-overlay';
      overlay.id = 'nl-overlay';
      overlay.innerHTML = '<div class="nl-card" role="alertdialog" aria-modal="true" aria-label="Konfirmasi keluar">'
        + '<h3>Keluar dari akun?</h3>'
        + '<p>Sesi berakhir dan data sementara di perangkat ini ikut dibersihkan.</p>'
        + '<div class="nl-actions">'
        + '<button type="button" class="nl-btn nl-batal">Batal</button>'
        + '<button type="button" class="nl-btn nl-ya">Ya, Keluar</button>'
        + '</div></div>';
      document.body.appendChild(overlay);

      const btnBatal = overlay.querySelector('.nl-batal');
      const btnYa = overlay.querySelector('.nl-ya');
      btnBatal.focus();

      const onKey = (ev) => {
        if (ev.key === 'Escape') tutupPopupLogout();
      };
      document.addEventListener('keydown', onKey, { once: false });
      overlay._onKey = onKey;

      overlay.addEventListener('mousedown', (ev) => {
        if (ev.target === overlay) tutupPopupLogout();
      });
      btnBatal.addEventListener('click', tutupPopupLogout);
      btnYa.addEventListener('click', async () => {
        btnYa.disabled = true;
        btnYa.textContent = 'Keluar...';
        try {
          await window.NutriApi.logout();
        } finally {
          window.location.href = '/login';
        }
      });
    }

    function tutupPopupLogout() {
      const overlay = document.getElementById('nl-overlay');
      if (!overlay) return;
      if (overlay._onKey) document.removeEventListener('keydown', overlay._onKey);
      overlay.remove();
    }
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', bindLogoutButtons);
  } else {
    bindLogoutButtons();
  }
})();
