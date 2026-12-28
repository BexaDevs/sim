// @vitest-environment node
import { describe, expect, test, vi } from 'vitest';
import fixture from '../Fixtures/sealed_box.json';
import { notificationFor, receiptFor, type NotifyDeps } from '../../resources/js/sw/handlers';
import type { EnvelopeDTO, LineDTO } from '../../resources/js/receiver/types';

const keys = { publicKey: fixture.public_key, privateKey: fixture.private_key };
const box = (name: string) => fixture.cases.find((c) => c.name === name)!.ciphertext;
const line = { id: 5, label: 'Turkcell', slot_index: 0, carrier: 'Turkcell', status: 'active' } as LineDTO;

function deps(over: Partial<NotifyDeps> = {}): NotifyDeps {
    return {
        device: { id: 7, userId: 3, keys },
        locale: 'ar',
        getLine: vi.fn(async (id: number) => (id === 5 ? line : null)),
        putEnvelopes: vi.fn(async () => {}),
        fetchEnvelope: vi.fn(async () => null),
        ...over,
    };
}

describe('sms', () => {
    test('a decryption crash still shows a generic notification (Safari drops pushes that show none)', async () => {
        const n = await notificationFor(
            { v: 1, kind: 'sms', envelope_id: 11, line_id: 5, c: box('turkish') },
            deps({ open: async () => { throw new Error('wasm unavailable'); } }),
        );

        expect(n.title).toBe('SimPing');
        expect(n.options.body).toBe('رسالة جديدة');
        expect(n.options.tag).toBe('env-11');
    });

    test('a decryption that never finishes falls back after the time limit', async () => {
        vi.useFakeTimers();
        const pending = notificationFor(
            { v: 1, kind: 'sms', envelope_id: 13, line_id: 5, c: box('turkish') },
            deps({ open: () => new Promise(() => {}) }),
        );
        await vi.advanceTimersByTimeAsync(10_000);
        const n = await pending;
        vi.useRealTimers();

        expect(n.options.body).toBe('رسالة جديدة');
    });

    test('code goes in the title, sender and body in the text; the ciphertext is stored', async () => {
        const d = deps();
        const n = await notificationFor({ v: 1, kind: 'sms', envelope_id: 11, line_id: 5, c: box('turkish') }, d);

        expect(n.title).toBe('🔐 482913');
        expect(n.options.body).toBe('Garanti: Şifreniz 482913. Kimseyle paylaşmayın.');
        expect(n.options.tag).toBe('env-11');
        expect(n.options.data).toEqual({ url: '/app/lines/5' });
        expect(d.putEnvelopes).toHaveBeenCalledWith([expect.objectContaining({ id: 11, line_id: 5, ciphertext: box('turkish') })]);
    });

    test('without a code the title is the line name and long bodies are cut', async () => {
        const n = await notificationFor({ v: 1, kind: 'sms', envelope_id: 12, line_id: 5, c: box('long') }, deps());

        expect(n.title).toBe('Turkcell');
        expect((n.options.body as string).length).toBeLessThanOrEqual(120);
        expect((n.options.body as string).endsWith('…')).toBe(true);
    });

    test('fetch:true loads the envelope from the server', async () => {
        const fetched: EnvelopeDTO = { id: 13, event_id: 4, line_id: 5, type: 'sms', received_at: '2026-12-19T10:00:00Z', ciphertext: box('arabic') };
        const d = deps({ fetchEnvelope: vi.fn(async () => fetched) });
        const n = await notificationFor({ v: 1, kind: 'sms', envelope_id: 13, line_id: 5, fetch: true }, d);

        expect(d.fetchEnvelope).toHaveBeenCalledWith(13, 5);
        expect(n.title).toBe('🔐 734512');
        expect(d.putEnvelopes).toHaveBeenCalledWith([fetched]);
    });

    test('fetch failure, unknown device or a box for another key still show a generic notification', async () => {
        const generic = { title: 'SimPing', body: 'رسالة جديدة' };
        for (const [payload, d] of [
            [{ v: 1, kind: 'sms', envelope_id: 14, line_id: 5, fetch: true }, deps()],
            [{ v: 1, kind: 'sms', envelope_id: 15, line_id: 5, c: box('turkish') }, deps({ device: null })],
            [{ v: 1, kind: 'sms', envelope_id: 16, line_id: 5, c: box('other_key') }, deps()],
        ] as const) {
            const n = await notificationFor(payload, d);
            expect({ title: n.title, body: n.options.body }).toEqual(generic);
            expect(n.options.data).toEqual({ url: '/app/lines/5' });
        }
    });
});

describe('locked phone', () => {
    const payload = { v: 1, kind: 'sms', envelope_id: 21, line_id: 5, c: box('turkish') };

    test('storage that fails still shows the code', async () => {
        const broken = async () => { throw new Error('storage locked'); };
        const n = await notificationFor(payload, deps({ putEnvelopes: broken, getLine: broken }));
        expect(n.title).toBe('🔐 482913');
    });

    test('storage or network that hangs never blocks the notification', async () => {
        vi.useFakeTimers();
        const hang = () => new Promise<never>(() => {});
        const stored = notificationFor(payload, deps({ putEnvelopes: hang, getLine: hang }));
        await vi.advanceTimersByTimeAsync(4_000);
        const fetched = notificationFor({ ...payload, c: undefined, fetch: true }, deps({ fetchEnvelope: hang }));
        await vi.advanceTimersByTimeAsync(7_000);
        const [a, b] = await Promise.all([stored, fetched]);
        vi.useRealTimers();
        expect(a.title).toBe('🔐 482913');
        expect(b.options.body).toBe('رسالة جديدة');
    });
});

test('only a message push with a receipt is confirmed', () => {
    expect(receiptFor({ v: 1, kind: 'sms', envelope_id: 9, line_id: 5, r: 'abc' })).toEqual({ url: '/api/push/shown/9', body: '{"receipt":"abc"}' });
    expect(receiptFor({ v: 1, kind: 'sms', envelope_id: 9, line_id: 5 })).toBeNull();
    expect(receiptFor({ v: 1, kind: 'alert', line_id: 1, code: 'x', text: {} })).toBeNull();
});

describe('alert and junk', () => {
    test('alerts show the text in the device language', async () => {
        const payload = { v: 1, kind: 'alert', line_id: 5, code: 'offline', text: { ar: 'الجهاز غير متصل', en: 'Phone offline' } };

        expect((await notificationFor(payload, deps())).options.body).toBe('الجهاز غير متصل');
        const en = await notificationFor(payload, deps({ locale: 'en' }));
        expect(en.title).toBe('⚠️ SimPing');
        expect(en.options.body).toBe('Phone offline');
        expect(en.options.data).toEqual({ url: '/app' });
    });

    test('an unknown payload still shows a notification', async () => {
        const n = await notificationFor('garbage', deps({ locale: 'en' }));
        expect({ title: n.title, body: n.options.body }).toEqual({ title: 'SimPing', body: 'New message' });
    });
});
