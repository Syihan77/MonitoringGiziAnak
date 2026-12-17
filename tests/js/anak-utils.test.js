import assert from 'node:assert/strict';
import test from 'node:test';

import {
  adalahGalatSesi,
  formatTanggalIndonesia,
  formatUsiaAnak,
  idAnak,
  labelJenisKelamin,
  resolveActiveAnak,
  unwrapAnakList,
} from '../../resources/js/anak-utils.js';

test('unwrapAnakList menerima array langsung dan envelope paginasi', () => {
  assert.deepEqual(unwrapAnakList([{ anak_id: 'a' }]), [{ anak_id: 'a' }]);
  assert.deepEqual(unwrapAnakList({ data: [{ anak_id: 'b' }] }), [{ anak_id: 'b' }]);
  assert.deepEqual(unwrapAnakList(null), []);
});

test('resolveActiveAnak mempertahankan ID tersimpan yang masih valid', () => {
  const list = [{ anak_id: 'a' }, { anak_id: 'b' }];
  assert.equal(resolveActiveAnak(list, 'b').anak.anak_id, 'b');
  assert.equal(resolveActiveAnak(list, 'b').fallback, false);
});

test('resolveActiveAnak jatuh ke anak valid lain bila ID tersimpan sudah tidak ada', () => {
  const list = [{ anak_id: 'a' }, { anak_id: 'b' }];
  const hasil = resolveActiveAnak(list, 'hapus');
  assert.equal(hasil.anak.anak_id, 'a');
  assert.equal(hasil.fallback, true);
});

test('resolveActiveAnak tanpa anak mengembalikan null', () => {
  const hasil = resolveActiveAnak([], 'x');
  assert.equal(hasil.anak, null);
});

test('resolveActiveAnak memakai anak pertama bila belum ada pilihan', () => {
  const list = [{ anak_id: 'a' }, { anak_id: 'b' }];
  const hasil = resolveActiveAnak(list, null);
  assert.equal(hasil.anak.anak_id, 'a');
  assert.equal(hasil.fallback, false);
});

test('idAnak mendukung field anak_id dan id', () => {
  assert.equal(idAnak({ anak_id: 'uuid-1' }), 'uuid-1');
  assert.equal(idAnak({ id: 'uuid-2' }), 'uuid-2');
});

test('adalahGalatSesi membedakan sesi tidak sah dari galat lain', () => {
  assert.equal(adalahGalatSesi({ status: 401, error_code: 'UNAUTHENTICATED' }), true);
  assert.equal(adalahGalatSesi({ status: 401, error_code: 'TOKEN_EXPIRED' }), true);
  assert.equal(adalahGalatSesi({ status: 401, error_code: 'INVALID_CREDENTIALS' }), false);
  assert.equal(adalahGalatSesi({ status: 0, error_code: 'NETWORK_ERROR' }), false);
  assert.equal(adalahGalatSesi(null), false);
});

test('formatUsiaAnak menampilkan tahun dan bulan', () => {
  assert.equal(formatUsiaAnak(27), '2 Tahun 3 Bulan');
  assert.equal(formatUsiaAnak(24), '2 Tahun');
  assert.equal(formatUsiaAnak(5), '5 Bulan');
  assert.equal(formatUsiaAnak(0), '0 Bulan');
  assert.equal(formatUsiaAnak(null), '-');
});

test('labelJenisKelamin memetakan L/P', () => {
  assert.equal(labelJenisKelamin('L'), 'Laki-laki');
  assert.equal(labelJenisKelamin('P'), 'Perempuan');
  assert.equal(labelJenisKelamin('X'), '-');
});

test('formatTanggalIndonesia tidak bergeser zona waktu', () => {
  assert.equal(formatTanggalIndonesia('2024-01-15'), '15 Januari 2024');
  assert.equal(formatTanggalIndonesia(null), '-');
});
