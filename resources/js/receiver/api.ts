// JSON calls to the receiver API (/app/api/*): session cookie plus Laravel's XSRF-TOKEN cookie.

export class ApiError extends Error {
    constructor(
        public status: number,
        public body: unknown,
    ) {
        super(`API ${status}`);
    }
}

function xsrfToken(): string | null {
    const match = document.cookie.split('; ').find((c) => c.startsWith('XSRF-TOKEN='));
    return match ? decodeURIComponent(match.slice('XSRF-TOKEN='.length)) : null;
}

export async function apiFetch<T = unknown>(path: string, init: { method?: string; body?: unknown } = {}): Promise<T> {
    const headers: Record<string, string> = { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' };
    const token = xsrfToken();
    if (token) headers['X-XSRF-TOKEN'] = token;
    if (init.body !== undefined) headers['Content-Type'] = 'application/json';

    const res = await fetch(path, {
        method: init.method ?? 'GET',
        credentials: 'same-origin',
        headers,
        body: init.body === undefined ? undefined : JSON.stringify(init.body),
    });
    const text = res.status === 204 ? '' : await res.text();
    const data = text ? JSON.parse(text) : null;
    if (!res.ok) throw new ApiError(res.status, data);
    return data as T;
}
