const BASE = import.meta.env?.VITE_API_URL ?? '';

function xsrfToken() {
  const match = document.cookie.match(/(?:^|; )XSRF-TOKEN=([^;]*)/);
  return match ? decodeURIComponent(match[1]) : null;
}

export class ApiError extends Error {
  constructor(status, body) {
    super(body?.message || `Request failed (${status})`);
    this.status = status;
    this.errors = body?.errors || {};
  }
}

export async function api(path, { method = 'GET', body } = {}) {
  const headers = { Accept: 'application/json' };
  if (body !== undefined) headers['Content-Type'] = 'application/json';
  if (method !== 'GET') {
    // The XSRF cookie is set by GET /api/auth/session; fetch it once if missing.
    if (!xsrfToken()) await fetch(`${BASE}/api/auth/session`, { credentials: 'include', headers: { Accept: 'application/json' } });
    const token = xsrfToken();
    if (token) headers['X-XSRF-TOKEN'] = token;
  }
  const res = await fetch(`${BASE}${path}`, {
    method,
    headers,
    credentials: 'include',
    body: body === undefined ? undefined : JSON.stringify(body),
  });
  const data = await res.json().catch(() => null);
  if (!res.ok) {
    if (res.status === 429) throw new ApiError(429, { message: 'Too many attempts. Please wait a minute and try again.' });
    throw new ApiError(res.status, data);
  }
  return data;
}
