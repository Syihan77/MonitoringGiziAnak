import assert from 'node:assert/strict';
import test from 'node:test';

function buatStorage() {
  const isi = new Map();
  return {
    getItem: (kunci) => (isi.has(kunci) ? isi.get(kunci) : null),
    setItem: (kunci, nilai) => isi.set(kunci, String(nilai)),
    removeItem: (kunci) => isi.delete(kunci),
    clear: () => isi.clear(),
  };
}

globalThis.localStorage = buatStorage();
globalThis.sessionStorage = buatStorage();

const lokasi = { pathname: '/db-ortu', href: '' };
globalThis.window = {
  location: lokasi,
  addEventListener() {},
  dispatchEvent() {},
};
globalThis.CustomEvent = class CustomEvent {
  constructor(type, init) {
    this.type = type;
    this.detail = init && init.detail;
  }
};
globalThis.document = {
  readyState: 'complete',
  addEventListener() {},
  createElement() {
    return {
      textContent: '',
      setAttribute() {},
      addEventListener() {},
      querySelector() {
        return null;
      },
    };
  },
  head: { appendChild() {} },
  body: { appendChild() {} },
  getElementById() {
    return null;
  },
  querySelectorAll() {
    return [];
  },
};

await import('../../resources/js/api.js?test-api-client');
const api = globalThis.window.NutriApi;

function reset() {
  localStorage.clear();
  sessionStorage.clear();
  lokasi.pathname = '/db-ortu';
  lokasi.href = '';
  api.invalidateAnakCache();
}

function responsJson(status, body) {
  return {
    status,
    json: async () => body,
  };
}

test('getActiveAnak tanpa token tidak memanggil API dan mengarahkan ke login', async () => {
  reset();
  let dipanggil = 0;
  globalThis.fetch = async () => {
    dipanggil += 1;
    throw new Error('fetch tidak boleh dipanggil');
  };

  await assert.rejects(
    () => api.getActiveAnak(),
    (galat) => galat.error_code === 'UNAUTHENTICATED' && galat.status === 401,
  );
  assert.equal(dipanggil, 0);
  assert.equal(lokasi.href, '/login');
});

test('getActiveAnak dengan token kedaluwarsa membersihkan sesi dan mengarahkan ke login', async () => {
  reset();
  api.setSession({ token: 'token-uji', role: 'orang_tua', user_id: 'u-1' });
  globalThis.fetch = async () => responsJson(401, {
    success: false,
    error_code: 'UNAUTHENTICATED',
    message: 'Token tidak ada atau tidak valid.',
  });

  await assert.rejects(
    () => api.getActiveAnak(),
    (galat) => galat.error_code === 'UNAUTHENTICATED' && galat.status === 401,
  );
  assert.equal(localStorage.getItem('nutrisi_token'), null);
  assert.equal(lokasi.href, '/login');
});

test('getActiveAnak mengubah kegagalan jaringan menjadi NETWORK_ERROR tanpa menghapus sesi', async () => {
  reset();
  api.setSession({ token: 'token-uji', role: 'orang_tua', user_id: 'u-1' });
  globalThis.fetch = async () => {
    throw new TypeError('fetch failed');
  };

  await assert.rejects(
    () => api.getActiveAnak(),
    (galat) => galat.error_code === 'NETWORK_ERROR' && galat.status === 0,
  );
  assert.equal(localStorage.getItem('nutrisi_token'), 'token-uji');
  assert.equal(lokasi.href, '');
});

test('getActiveAnak mengembalikan anak null hanya untuk respons sukses yang memang kosong', async () => {
  reset();
  api.setSession({ token: 'token-uji', role: 'orang_tua', user_id: 'u-1' });
  globalThis.fetch = async () => responsJson(200, {
    success: true,
    data: { current_page: 1, data: [] },
    message: 'Daftar anak',
  });

  const hasil = await api.getActiveAnak();
  assert.equal(hasil.anak, null);
  assert.deepEqual(hasil.list, []);
  assert.equal(lokasi.href, '');
});

test('getActiveAnak memilih anak pertama dari respons sukses dan menyimpannya', async () => {
  reset();
  api.setSession({ token: 'token-uji', role: 'orang_tua', user_id: 'u-1' });
  globalThis.fetch = async () => responsJson(200, {
    success: true,
    data: { current_page: 1, data: [{ anak_id: 'anak-1', nama: 'Ani' }] },
    message: 'Daftar anak',
  });

  const hasil = await api.getActiveAnak();
  assert.equal(hasil.anak.anak_id, 'anak-1');
  assert.equal(hasil.list.length, 1);
  assert.equal(localStorage.getItem('nutrisi_active_anak_u-1'), 'anak-1');
  assert.equal(lokasi.href, '');
});
