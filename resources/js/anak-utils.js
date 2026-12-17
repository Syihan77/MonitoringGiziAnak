export function unwrapAnakList(response) {
  if (Array.isArray(response)) return response;
  if (response && Array.isArray(response.data)) return response.data;
  return [];
}

export function idAnak(item) {
  if (!item) return '';
  return String(item.anak_id || item.id || '');
}

export function resolveActiveAnak(items, storedId) {
  const list = Array.isArray(items) ? items : [];
  const target = String(storedId || '');
  const match = target ? list.find((item) => idAnak(item) === target) : null;
  if (match) return { anak: match, fallback: false };
  return { anak: list[0] || null, fallback: Boolean(target) };
}

export function adalahGalatSesi(error) {
  if (!error) return false;
  if (error.error_code === 'INVALID_CREDENTIALS') return false;
  return error.error_code === 'UNAUTHENTICATED'
    || error.error_code === 'TOKEN_EXPIRED'
    || error.status === 401;
}

export function formatUsiaAnak(usiaBulan) {
  if (usiaBulan === null || usiaBulan === undefined || usiaBulan === '') return '-';
  const total = Number(usiaBulan);
  if (!Number.isFinite(total) || total < 0) return '-';
  const bulanBulat = Math.floor(total);
  const tahun = Math.floor(bulanBulat / 12);
  const bulan = bulanBulat % 12;
  if (tahun > 0 && bulan > 0) return `${tahun} Tahun ${bulan} Bulan`;
  if (tahun > 0) return `${tahun} Tahun`;
  return `${bulan} Bulan`;
}

export function labelJenisKelamin(jenisKelamin) {
  if (jenisKelamin === 'L') return 'Laki-laki';
  if (jenisKelamin === 'P') return 'Perempuan';
  return '-';
}

export function formatTanggalIndonesia(iso) {
  const [tahun, bulan, tanggal] = String(iso || '').slice(0, 10).split('-').map(Number);
  if (!tahun || !bulan || !tanggal) return '-';
  return new Date(tahun, bulan - 1, tanggal).toLocaleDateString('id-ID', {
    day: 'numeric',
    month: 'long',
    year: 'numeric',
  });
}
