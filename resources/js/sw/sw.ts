/// <reference lib="webworker" />
// SimPing service worker: decrypts pushed SMS envelopes on the device and shows them as notifications.
import { getDevice, getLine, getLocale, putEnvelopes } from '../receiver/store';
import type { EnvelopeDTO } from '../receiver/types';
import { notificationFor, receiptFor, within } from './handlers';

declare const self: ServiceWorkerGlobalScope;

self.addEventListener('install', () => {
    void self.skipWaiting();
});

self.addEventListener('activate', (event) => {
    event.waitUntil(self.clients.claim());
});

self.addEventListener('push', (event) => {
    event.waitUntil(
        (async () => {
            let payload: unknown = null;
            try {
                payload = event.data?.json();
            } catch {
                payload = null;
            }
            const [device, locale] = await Promise.all([within(2_000, getDevice, null), within(2_000, getLocale, 'ar' as const)]);
            // Every push must end in a notification, whatever fails below: Safari revokes push for silent ones.
            const fallback = { title: 'SimPing', options: { body: locale === 'en' ? 'New message' : 'رسالة جديدة', data: { url: '/app' } } as NotificationOptions };
            const { title, options } = await notificationFor(payload, {
                device,
                locale,
                getLine: (id) => getLine(id).catch(() => null),
                putEnvelopes,
                fetchEnvelope: async (id, lineId) => {
                    if (!device) return null;
                    const res = await fetch(`/app/api/devices/${device.id}/envelopes?line=${lineId}`, {
                        credentials: 'same-origin',
                        headers: { Accept: 'application/json' },
                    });
                    if (!res.ok) return null;
                    const body = (await res.json()) as { envelopes?: EnvelopeDTO[] };
                    return body.envelopes?.find((e) => e.id === id) ?? null;
                },
            }).catch(() => fallback);
            const base = { icon: '/icons/icon-192.png', badge: '/icons/icon-192.png' };
            const tellPages = async () => {
                const url = (options.data as { url?: string } | undefined)?.url ?? '/app';
                const windows = await self.clients.matchAll({ type: 'window', includeUncontrolled: true });
                windows.forEach((w) => w.postMessage({ type: 'simping:push', title, body: options.body ?? '', url }));
            };
            // An open page shows the message by itself, even if the system draws no banner over it.
            await Promise.all([self.registration.showNotification(title, { ...base, ...options }), tellPages().catch(() => null)]);
            // Confirm it was shown: without this the server sends it again.
            const receipt = receiptFor(payload);
            if (receipt) {
                await within(5_000, () => fetch(receipt.url, { method: 'POST', headers: { 'Content-Type': 'application/json', Accept: 'application/json' }, body: receipt.body }), null);
            }
        })(),
    );
});

self.addEventListener('notificationclick', (event) => {
    event.notification.close();
    const url = (event.notification.data as { url?: string } | null)?.url ?? '/app';
    event.waitUntil(
        (async () => {
            const windows = await self.clients.matchAll({ type: 'window', includeUncontrolled: true });
            const open = windows.find((w) => new URL(w.url).pathname.startsWith('/app'));
            if (open) {
                await open.focus();
                await open.navigate(url);
                return;
            }
            await self.clients.openWindow(url);
        })(),
    );
});

export {};
