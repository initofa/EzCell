/**
 * Pembungkus fetch untuk /api/v1 (Sanctum stateful: cookie session + CSRF, tanpa token pribadi, R9).
 */
export function csrfToken() {
  return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ?? '';
}

export async function api(path, { method = 'GET', params = null, body = null } = {}) {
  const url = new URL(path, window.location.origin);
  if (params) Object.entries(params).forEach(([k, v]) => v !== null && v !== undefined && url.searchParams.set(k, v));

  const res = await fetch(url, {
    method,
    credentials: 'same-origin',
    headers: {
      Accept: 'application/json',
      'X-Requested-With': 'XMLHttpRequest',
      'X-CSRF-TOKEN': csrfToken(),
      ...(body ? { 'Content-Type': 'application/json' } : {}),
    },
    body: body ? JSON.stringify(body) : null,
  });

  const data = await res.json().catch(() => ({}));
  if (!res.ok) {
    const error = new Error(data.message || 'Permintaan gagal.');
    error.status = res.status;
    throw error;
  }
  return data;
}

export const rupiah = (n) => 'Rp' + Math.round(Number(n) || 0).toLocaleString('id-ID');
export const kmFmt = (n) => Number(n || 0).toFixed(1).replace('.', ',') + '\u00A0km';

export function debounce(fn, wait) {
  let t;
  return (...args) => {
    clearTimeout(t);
    t = setTimeout(() => fn(...args), wait);
  };
}
