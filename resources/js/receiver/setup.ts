// Getting this browser ready to receive: install (iPhone), permission, push subscription, keys, registration.
import { apiFetch, ApiError } from './api';
import { generateKeyPair } from './crypto';
import { forgetDevice, saveDevice } from './store';
import type { StoredDevice } from './types';

export type SetupState = 'unsupported' | 'install' | 'ask' | 'denied' | 'ready';

export type SetupEnv = {
    isIos: boolean;
    standalone: boolean;
    hasPush: boolean;
    permission: NotificationPermission;
    device: StoredDevice | null;
    userId: number;
};

export function setupState(env: SetupEnv): SetupState {
    // On iPhone, Web Push exists only for the Home Screen app: never ask from Safari.
    if (env.isIos && !env.standalone) return 'install';
    if (!env.hasPush) return 'unsupported';
    if (env.permission === 'denied') return 'denied';
    if (env.permission !== 'granted' || !env.device || env.device.userId !== env.userId) return 'ask';
    return 'ready';
}

export function currentEnv(device: StoredDevice | null, userId: number): SetupEnv {
    const nav = navigator as Navigator & { standalone?: boolean };
    const isIos = /iPad|iPhone|iPod/.test(nav.userAgent) || (nav.platform === 'MacIntel' && nav.maxTouchPoints > 1);
    return {
        isIos,
        standalone: nav.standalone === true || window.matchMedia('(display-mode: standalone)').matches,
        hasPush: 'serviceWorker' in navigator && 'PushManager' in window && 'Notification' in window,
        permission: 'Notification' in window ? Notification.permission : 'denied',
        device,
        userId,
    };
}

function urlBase64ToBytes(b64url: string): Uint8Array<ArrayBuffer> {
    const b64 = (b64url + '='.repeat((4 - (b64url.length % 4)) % 4)).replace(/-/g, '+').replace(/_/g, '/');
    const raw = atob(b64);
    const out = new Uint8Array(new ArrayBuffer(raw.length));
    for (let i = 0; i < raw.length; i++) out[i] = raw.charCodeAt(i);
    return out;
}

async function subscription(vapidKey: string): Promise<PushSubscription> {
    const reg = await navigator.serviceWorker.register('/sw.js', { scope: '/' });
    await navigator.serviceWorker.ready;
    const existing = await reg.pushManager.getSubscription();
    if (existing) return existing;
    return reg.pushManager.subscribe({ userVisibleOnly: true, applicationServerKey: urlBase64ToBytes(vapidKey) });
}

function pushBody(sub: PushSubscription) {
    const json = sub.toJSON();
    return { endpoint: json.endpoint, keys: { p256dh: json.keys?.p256dh, auth: json.keys?.auth } };
}

/** Run from a tap (iOS only shows the permission prompt for a user gesture). */
export async function enableDevice(userId: number, vapidKey: string, name: string): Promise<StoredDevice> {
    if ((await Notification.requestPermission()) !== 'granted') throw new Error('permission');
    const sub = await subscription(vapidKey);
    const keys = await generateKeyPair();
    const res = await apiFetch<{ device_id: number }>('/app/api/devices', {
        method: 'POST',
        body: { name, public_key: keys.publicKey, push: pushBody(sub) },
    });
    const device = { id: res.device_id, userId, keys };
    await saveDevice(device);
    await apiFetch(`/app/api/devices/${device.id}/test-push`, { method: 'POST' }).catch(() => null);
    return device;
}

/** On each open: keep the server's push subscription current; forget a device the server no longer has. */
export async function refreshDevice(device: StoredDevice, vapidKey: string): Promise<StoredDevice | null> {
    try {
        const sub = await subscription(vapidKey);
        await apiFetch(`/app/api/devices/${device.id}/push`, { method: 'PUT', body: { push: pushBody(sub) } });
        return device;
    } catch (e) {
        if (e instanceof ApiError && (e.status === 403 || e.status === 404)) {
            await forgetDevice();
            return null;
        }
        return device; // offline or push service hiccup: keep going
    }
}

export function deviceName(): string {
    const ua = navigator.userAgent;
    if (/iPhone/.test(ua)) return 'iPhone';
    if (/iPad/.test(ua)) return 'iPad';
    if (/Android/.test(ua)) return 'Android';
    return 'Browser';
}
