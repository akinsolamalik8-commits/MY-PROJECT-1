/* Thin fetch wrapper for the PHP API. */

let csrf = '';
export const setCsrf = (t) => { csrf = t || ''; };

export class ApiError extends Error {
  constructor(message, status, payload) { super(message); this.status = status; this.payload = payload || {}; this.errors = this.payload.errors || {}; this.code = this.payload.code || null; }
}

export function url(route, params) {
  let q = '';
  if (params) {
    const p = new URLSearchParams();
    Object.entries(params).forEach(([k, v]) => { if (v !== undefined && v !== null && v !== '') p.set(k, v); });
    const s = p.toString(); if (s) q = '&' + s;
  }
  return `api/index.php?r=${route}${q}`;
}

async function request(method, route, { params, body } = {}) {
  const headers = { Accept: 'application/json' };
  if (body !== undefined) headers['Content-Type'] = 'application/json';
  if (method !== 'GET') headers['X-CSRF-Token'] = csrf;
  let res;
  try {
    res = await fetch(url(route, params), { method, headers, credentials: 'same-origin', body: body !== undefined ? JSON.stringify(body) : undefined });
  } catch {
    throw new ApiError('Cannot reach the server. Check your connection and try again.', 0);
  }
  let data = null;
  try { data = await res.json(); } catch { /* not JSON */ }
  if (!res.ok || !data || data.ok === false) {
    const err = new ApiError((data && data.error) || `Unexpected server response (${res.status}).`, res.status, data);
    if (res.status === 401 && route !== '/auth/login') window.dispatchEvent(new CustomEvent('nims:unauthorized'));
    if (res.status === 403 && err.code === 'password_change_required') window.dispatchEvent(new CustomEvent('nims:password-change'));
    throw err;
  }
  return data;
}

export const api = {
  get: (route, params) => request('GET', route, { params }),
  post: (route, body = {}) => request('POST', route, { body }),
  put: (route, body = {}) => request('PUT', route, { body }),
  photoUrl: (id, v = '') => url(`/citizens/${id}/photo`, v ? { v } : undefined),
  download: (route, params) => { window.location.href = url(route, { ...params, format: 'csv' }); },
};
