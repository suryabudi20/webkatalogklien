/**
 * Pemanggil API admin (/api/admin/*).
 * Memakai session login yang sama dengan halaman Inertia (Sanctum stateful),
 * jadi tidak perlu menyimpan token di browser.
 */

export class ApiError extends Error {
    status: number;
    errors: Record<string, string[]>;

    constructor(message: string, status: number, errors: Record<string, string[]> = {}) {
        super(message);
        this.status = status;
        this.errors = errors;
    }
}

function xsrfToken(): string {
    const match = document.cookie.match(/(?:^|; )XSRF-TOKEN=([^;]+)/);
    return match ? decodeURIComponent(match[1]) : '';
}

async function request<T = any>(method: string, url: string, body?: unknown): Promise<T> {
    const headers: Record<string, string> = {
        Accept: 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
        'X-XSRF-TOKEN': xsrfToken(),
    };

    let payload: BodyInit | undefined;
    if (body instanceof FormData) {
        payload = body; // browser mengatur Content-Type multipart sendiri
    } else if (body !== undefined) {
        headers['Content-Type'] = 'application/json';
        payload = JSON.stringify(body);
    }

    const res = await fetch(`/api/admin${url}`, {
        method,
        headers,
        body: payload,
        credentials: 'same-origin',
    });

    if (res.status === 401) {
        // Tidak redirect ke /login: halaman login akan melempar balik ke /dashboard
        // kalau sesi masih valid, sehingga terjadi loop refresh.
        throw new ApiError('Akses ke API ditolak (401). Muat ulang halaman, atau login ulang jika masih terjadi.', 401);
    }

    const json = await res.json().catch(() => null);

    if (!res.ok) {
        throw new ApiError(json?.message ?? `Terjadi kesalahan (${res.status})`, res.status, json?.errors ?? {});
    }

    return json as T;
}

export const api = {
    get: <T = any>(url: string, params?: Record<string, string | number | undefined | null>) => {
        const query = params
            ? '?' +
              Object.entries(params)
                  .filter(([, v]) => v !== undefined && v !== null && v !== '')
                  .map(([k, v]) => `${encodeURIComponent(k)}=${encodeURIComponent(String(v))}`)
                  .join('&')
            : '';
        return request<T>('GET', url + (query === '?' ? '' : query));
    },
    post: <T = any>(url: string, body?: unknown) => request<T>('POST', url, body),
    put: <T = any>(url: string, body?: unknown) => request<T>('PUT', url, body),
    delete: <T = any>(url: string) => request<T>('DELETE', url),
};