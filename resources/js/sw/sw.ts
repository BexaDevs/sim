/// <reference lib="webworker" />
// SimPing service worker. Push handling is added in Task 5.
declare const self: ServiceWorkerGlobalScope;

self.addEventListener('install', () => {
    void self.skipWaiting();
});

self.addEventListener('activate', (event) => {
    event.waitUntil(self.clients.claim());
});

export {};
