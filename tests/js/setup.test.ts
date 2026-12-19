import { afterEach, describe, expect, test, vi } from 'vitest';
import { apiFetch, ApiError } from '../../resources/js/receiver/api';
import { setupState, type SetupEnv } from '../../resources/js/receiver/setup';

const device = { id: 7, userId: 3, keys: { publicKey: 'p', privateKey: 's' } };
const base: SetupEnv = { isIos: false, standalone: false, hasPush: true, permission: 'granted', device, userId: 3 };

describe('setupState', () => {
    test.each<[string, Partial<SetupEnv>, string]>([
        ['iPhone in Safari must install first', { isIos: true, standalone: false, permission: 'default' }, 'install'],
        ['installed iPhone with a device is ready', { isIos: true, standalone: true }, 'ready'],
        ['no push support', { hasPush: false }, 'unsupported'],
        ['permission denied', { permission: 'denied' }, 'denied'],
        ['permission not asked yet', { permission: 'default', device: null }, 'ask'],
        ['granted but no device on this browser', { device: null }, 'ask'],
        ['device of another user on this browser', { userId: 99 }, 'ask'],
        ['all set', {}, 'ready'],
    ])('%s', (_name, over, expected) => {
        expect(setupState({ ...base, ...over })).toBe(expected);
    });
});

describe('apiFetch', () => {
    afterEach(() => {
        vi.unstubAllGlobals();
        document.cookie = 'XSRF-TOKEN=; expires=Thu, 01 Jan 1970 00:00:00 GMT';
    });

    test('sends JSON with the XSRF token from the cookie', async () => {
        document.cookie = 'XSRF-TOKEN=abc%3D%3D';
        const fetchMock = vi.fn(async () => new Response(JSON.stringify({ ok: 1 }), { status: 201 }));
        vi.stubGlobal('fetch', fetchMock);

        expect(await apiFetch('/app/api/x', { method: 'POST', body: { a: 1 } })).toEqual({ ok: 1 });
        const [url, init] = fetchMock.mock.calls[0] as unknown as [string, RequestInit];
        const headers = init.headers as Record<string, string>;
        expect(url).toBe('/app/api/x');
        expect(headers['X-XSRF-TOKEN']).toBe('abc==');
        expect(headers['Content-Type']).toBe('application/json');
        expect(init.body).toBe('{"a":1}');
    });

    test('204 gives null and errors throw ApiError with status and body', async () => {
        vi.stubGlobal('fetch', vi.fn(async () => new Response(null, { status: 204 })));
        expect(await apiFetch('/a', { method: 'DELETE' })).toBeNull();

        vi.stubGlobal('fetch', vi.fn(async () => new Response(JSON.stringify({ message: 'no' }), { status: 422 })));
        await expect(apiFetch('/a')).rejects.toMatchObject({ status: 422, body: { message: 'no' } });
        await expect(apiFetch('/a')).rejects.toBeInstanceOf(ApiError);
    });
});
