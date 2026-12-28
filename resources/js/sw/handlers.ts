// Turns a Web Push payload into the notification to show. Pure apart from the injected dependencies,
// so it is tested without a service worker. Every push must show a notification (Safari rule).
import { extractCode } from '../receiver/code';
import { openEnvelope } from '../receiver/crypto';
import type { EnvelopeDTO, LineDTO, StoredDevice } from '../receiver/types';

export type NotifyDeps = {
    device: StoredDevice | null;
    locale: 'ar' | 'en';
    getLine(id: number): Promise<LineDTO | null>;
    putEnvelopes(list: EnvelopeDTO[]): Promise<void>;
    fetchEnvelope(id: number, lineId: number): Promise<EnvelopeDTO | null>;
    /** Decrypts an envelope; injectable for tests. Defaults to openEnvelope. */
    open?: typeof openEnvelope;
};

export type ShownNotification = { title: string; options: NotificationOptions };

const NEW_MESSAGE = { ar: 'رسالة جديدة', en: 'New message' };
const MAX_BODY = 120;
// Safari gives a push handler little time: past this we show "New message" rather than nothing.
const OPEN_TIMEOUT_MS = 5_000;
// Local storage can hang or be unavailable while the iPhone is locked: never wait long for it.
const STORE_TIMEOUT_MS = 1_500;
const FETCH_TIMEOUT_MS = 6_000;

type SmsPayload = { v: 1; kind: 'sms'; envelope_id: number; line_id: number; c?: string; fetch?: boolean; r?: string };
type AlertPayload = { v: 1; kind: 'alert'; line_id: number | null; code: string; text: Partial<Record<'ar' | 'en', string>> };

function cut(text: string): string {
    return text.length <= MAX_BODY ? text : `${text.slice(0, MAX_BODY - 1)}…`;
}

function generic(locale: 'ar' | 'en', url: string, tag?: string): ShownNotification {
    return { title: 'SimPing', options: { body: NEW_MESSAGE[locale], data: { url }, ...(tag ? { tag } : {}) } };
}

function isSms(p: unknown): p is SmsPayload {
    const o = p as SmsPayload;
    return !!o && o.kind === 'sms' && Number.isInteger(o.envelope_id) && Number.isInteger(o.line_id);
}

function isAlert(p: unknown): p is AlertPayload {
    const o = p as AlertPayload;
    return !!o && o.kind === 'alert' && typeof o.text === 'object' && o.text !== null;
}

/**
 * Resolves to `fallback` when the work fails or takes too long. Never throws and never hangs:
 * a push that shows no notification makes Safari revoke the subscription.
 */
export async function within<T, F>(ms: number, work: () => Promise<T>, fallback: F): Promise<T | F> {
    let timer: ReturnType<typeof setTimeout> | undefined;
    const timeout = new Promise<F>((resolve) => {
        timer = setTimeout(() => resolve(fallback), ms);
    });
    try {
        return await Promise.race([Promise.resolve().then(work).catch(() => fallback), timeout]);
    } finally {
        clearTimeout(timer);
    }
}

export async function notificationFor(payload: unknown, deps: NotifyDeps): Promise<ShownNotification> {
    if (isAlert(payload)) {
        const body = payload.text[deps.locale] ?? payload.text.en ?? payload.text.ar ?? '';
        return { title: '⚠️ SimPing', options: { body, data: { url: '/app' }, tag: `alert-${payload.line_id ?? 0}-${payload.code}` } };
    }
    if (!isSms(payload)) {
        return generic(deps.locale, '/app');
    }

    const url = `/app/lines/${payload.line_id}`;
    const tag = `env-${payload.envelope_id}`;
    const envelope: EnvelopeDTO | null = payload.c
        ? { id: payload.envelope_id, event_id: 0, line_id: payload.line_id, type: 'sms', received_at: new Date().toISOString(), ciphertext: payload.c }
        : await within(FETCH_TIMEOUT_MS, () => deps.fetchEnvelope(payload.envelope_id, payload.line_id), null);
    // Storing is a convenience (the page can fetch it later): a failure must not hide the message.
    if (envelope) await within(STORE_TIMEOUT_MS, () => deps.putEnvelopes([envelope]), undefined);
    const device = deps.device;
    const message = envelope && device ? await within(OPEN_TIMEOUT_MS, () => (deps.open ?? openEnvelope)(envelope.ciphertext, device.keys), null) : null;
    if (!message) {
        return generic(deps.locale, url, tag);
    }

    const code = extractCode(message.body);
    const line = await within(STORE_TIMEOUT_MS, () => deps.getLine(payload.line_id), null);
    const title = code ? `🔐 ${code}` : (line?.label || line?.carrier || 'SimPing');
    return { title, options: { body: cut(`${message.from}: ${message.body}`), tag, data: { url } } };
}

/** Where to confirm that this push was displayed, or null when it carries no receipt (alerts, tests). */
export function receiptFor(payload: unknown): { url: string; body: string } | null {
    if (!isSms(payload) || typeof payload.r !== 'string') return null;
    return { url: `/api/push/shown/${payload.envelope_id}`, body: JSON.stringify({ receipt: payload.r }) };
}
