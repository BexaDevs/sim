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

type SmsPayload = { v: 1; kind: 'sms'; envelope_id: number; line_id: number; c?: string; fetch?: boolean };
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

/** Never throws and never hangs: a push that shows no notification makes Safari revoke the subscription. */
async function safeOpen(open: typeof openEnvelope, ciphertext: string, keys: StoredDevice['keys']) {
    let timer: ReturnType<typeof setTimeout> | undefined;
    const timeout = new Promise<null>((resolve) => {
        timer = setTimeout(() => resolve(null), OPEN_TIMEOUT_MS);
    });
    try {
        return await Promise.race([open(ciphertext, keys).catch(() => null), timeout]);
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
    let envelope: EnvelopeDTO | null = null;
    try {
        envelope = payload.c
            ? { id: payload.envelope_id, event_id: 0, line_id: payload.line_id, type: 'sms', received_at: new Date().toISOString(), ciphertext: payload.c }
            : await deps.fetchEnvelope(payload.envelope_id, payload.line_id);
        if (envelope) await deps.putEnvelopes([envelope]);
    } catch {
        envelope = null;
    }
    const message = envelope && deps.device ? await safeOpen(deps.open ?? openEnvelope, envelope.ciphertext, deps.device.keys) : null;
    if (!message) {
        return generic(deps.locale, url, tag);
    }

    const code = extractCode(message.body);
    const line = await deps.getLine(payload.line_id);
    const title = code ? `🔐 ${code}` : (line?.label || line?.carrier || 'SimPing');
    return { title, options: { body: cut(`${message.from}: ${message.body}`), tag, data: { url } } };
}
