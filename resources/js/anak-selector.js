import { adalahGalatSesi, formatUsiaAnak, idAnak } from './anak-utils.js';

(function () {
  const slots = [];
  let state = {
    loading: true,
    error: null,
    list: [],
    activeId: null,
    perluLogin: false,
  };

  function buat(tag, className, text) {
    const el = document.createElement(tag);
    if (className) el.className = className;
    if (text !== undefined) el.textContent = text;
    return el;
  }

  function renderSlot(slot) {
    slot.innerHTML = '';

    if (state.loading) {
      const loading = buat('div', 'anak-switcher-state', 'Memuat daftar anak...');
      slot.appendChild(loading);
      return;
    }

    if (state.error) {
      const wrap = buat('div', 'anak-switcher-state anak-switcher-error');
      const pesan = buat('span', '', (state.error && state.error.message) || 'Gagal memuat daftar anak.');
      const retry = buat('button', 'anak-switcher-retry', 'Coba Lagi');
      retry.type = 'button';
      retry.addEventListener('click', () => muat(true));
      wrap.append(pesan, retry);
      slot.appendChild(wrap);
      return;
    }

    if (state.list.length === 0) {
      const wrap = buat('div', 'anak-switcher-state anak-switcher-empty');
      wrap.appendChild(buat('span', '', 'Belum ada data anak yang terdaftar.'));
      const link = buat('a', 'anak-switcher-link', 'Tambah Anak');
      link.href = '/anak-saya';
      wrap.appendChild(link);
      slot.appendChild(wrap);
      return;
    }

    const inner = buat('div', 'anak-switcher-inner');

    const label = buat('div', 'anak-switcher-label');
    const dot = buat('span', 'anak-switcher-dot');
    dot.setAttribute('aria-hidden', 'true');
    label.append(dot, buat('span', '', 'Anak Aktif'));

    const controls = buat('div', 'anak-switcher-controls');
    const select = document.createElement('select');
    select.className = 'anak-switcher-select';
    select.setAttribute('aria-label', 'Pilih anak aktif');

    state.list.forEach((item) => {
      const option = document.createElement('option');
      const itemId = idAnak(item);
      option.value = itemId;
      const usia = item.usia_bulan !== undefined ? ` - ${formatUsiaAnak(item.usia_bulan)}` : '';
      option.textContent = `${item.nama || 'Anak'}${usia}`;
      if (itemId === state.activeId) option.selected = true;
      select.appendChild(option);
    });

    select.addEventListener('change', () => {
      state.activeId = select.value;
      window.NutriApi.selectActiveAnak(select.value);
    });

    const manage = buat('a', 'anak-switcher-manage', 'Kelola Anak');
    manage.href = '/anak-saya';

    controls.append(select, manage);
    inner.append(label, controls);
    slot.appendChild(inner);
  }

  function renderSemua() {
    slots.forEach(renderSlot);
  }

  async function muat(force = false) {
    state.loading = true;
    state.error = null;
    renderSemua();
    try {
      const { list, anak } = await window.NutriApi.getActiveAnak({ force });
      state.list = Array.isArray(list) ? list : [];
      state.activeId = anak ? idAnak(anak) : null;
    } catch (error) {
      if (adalahGalatSesi(error)) {
        state.perluLogin = true;
        return;
      }
      state.error = error;
      state.list = [];
      state.activeId = null;
    } finally {
      if (!state.perluLogin) {
        state.loading = false;
        renderSemua();
      }
    }
  }

  function sinkronDariCache() {
    if (!window.NutriApi || typeof window.NutriApi.getActiveAnak !== 'function') return;
    window.NutriApi.getActiveAnak({ force: false })
      .then(({ list, anak }) => {
        state.list = Array.isArray(list) ? list : [];
        state.activeId = anak ? idAnak(anak) : null;
        state.error = null;
        state.loading = false;
        renderSemua();
      })
      .catch(() => {});
  }

  function init() {
    document.querySelectorAll('[data-anak-switcher]').forEach((slot) => {
      if (!slot.dataset.anakSwitcherBound) {
        slot.dataset.anakSwitcherBound = '1';
        slots.push(slot);
      }
    });

    if (!slots.length) return;
    if (!window.NutriApi) {
      state.loading = false;
      state.error = { message: 'API tidak tersedia.' };
      renderSemua();
      return;
    }

    if (typeof window.NutriApi.getToken === 'function' && !window.NutriApi.getToken()) {
      window.location.href = '/login';
      return;
    }

    window.addEventListener('nutri:anak-changed', sinkronDariCache);
    muat(false);
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
  } else {
    init();
  }
})();
