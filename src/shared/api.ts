/** REST client with nonce refresh and typed errors. */
export class ApiError extends Error {
  constructor(message: string, public status: number, public code: string, public data: Record<string, unknown> = {}) {
    super(message);
  }
  get isNetwork(): boolean {
    return this.status === 0;
  }
}

interface ApiOptions {
  restUrl: string;
  nonce: string;
  adminUrl: string;
}

let opts: ApiOptions = { restUrl: '/wp-json/avb/v1/', nonce: '', adminUrl: '/wp-admin/' };

/**
 * Join a REST base and a route path that may carry a query string. With plain
 * permalinks the base is `.../index.php?rest_route=/avb/v1/`, so the query must
 * be appended with `&`, not a second `?`.
 */
export function joinRestUrl(base: string, path: string): string {
  const [route, query] = path.replace(/^\//, '').split(/\?(.*)/s, 2);
  const url = base + route;
  if (!query) return url;
  return url + (url.includes('?') ? '&' : '?') + query;
}

export function configureApi(o: ApiOptions): void {
  opts = o;
}

async function refreshNonce(): Promise<boolean> {
  try {
    const res = await fetch(`${opts.adminUrl}admin-ajax.php?action=rest-nonce`, { credentials: 'same-origin' });
    if (!res.ok) return false;
    const text = (await res.text()).trim();
    if (/^[a-f0-9]{10}$/.test(text)) {
      opts.nonce = text;
      return true;
    }
  } catch {
    /* ignore */
  }
  return false;
}

export async function api<T>(path: string, init: { method?: string; body?: unknown; signal?: AbortSignal } = {}, retried = false): Promise<T> {
  const headers: Record<string, string> = { 'X-WP-Nonce': opts.nonce, Accept: 'application/json' };
  let body: BodyInit | undefined;
  if (init.body instanceof FormData) body = init.body;
  else if (init.body !== undefined) {
    headers['Content-Type'] = 'application/json';
    body = JSON.stringify(init.body);
  }
  const url = joinRestUrl(opts.restUrl, path);
  let res: Response;
  try {
    res = await fetch(url, { method: init.method ?? 'GET', headers, body, credentials: 'same-origin', signal: init.signal });
  } catch (e) {
    if ((e as Error).name === 'AbortError') throw e;
    throw new ApiError('Network error — check your connection.', 0, 'network');
  }
  let data: unknown;
  const text = await res.text();
  try {
    data = text ? JSON.parse(text) : null;
  } catch {
    data = null;
  }
  if (!res.ok) {
    const d = (data ?? {}) as { code?: string; message?: string; data?: Record<string, unknown> };
    if (res.status === 403 && d.code === 'rest_cookie_invalid_nonce' && !retried && (await refreshNonce())) {
      return api<T>(path, init, true);
    }
    throw new ApiError(d.message || `Request failed (${res.status}).`, res.status, d.code ?? 'error', d.data ?? {});
  }
  return data as T;
}
