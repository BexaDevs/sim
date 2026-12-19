// IndexedDB storage shared by the receiver pages and the service worker (same origin).
// Only ciphertext is stored: messages are decrypted when shown.
import type { EnvelopeDTO, LineDTO, StoredDevice } from './types';

const DB = 'simping';
const VERSION = 1;

function open(): Promise<IDBDatabase> {
    return new Promise((resolve, reject) => {
        const req = indexedDB.open(DB, VERSION);
        req.onupgradeneeded = () => {
            const db = req.result;
            db.createObjectStore('device'); // keys: "self", "locale"
            db.createObjectStore('lines', { keyPath: 'id' });
            const envelopes = db.createObjectStore('envelopes', { keyPath: 'id' });
            envelopes.createIndex('line_id', 'line_id');
            envelopes.createIndex('received_at', 'received_at');
        };
        req.onsuccess = () => resolve(req.result);
        req.onerror = () => reject(req.error);
    });
}

function done(tx: IDBTransaction): Promise<void> {
    return new Promise((resolve, reject) => {
        tx.oncomplete = () => resolve();
        tx.onerror = () => reject(tx.error);
        tx.onabort = () => reject(tx.error);
    });
}

function result<T>(req: IDBRequest<T>): Promise<T> {
    return new Promise((resolve, reject) => {
        req.onsuccess = () => resolve(req.result);
        req.onerror = () => reject(req.error);
    });
}

async function write(store: string, fn: (s: IDBObjectStore) => void): Promise<void> {
    const db = await open();
    const tx = db.transaction(store, 'readwrite');
    fn(tx.objectStore(store));
    await done(tx);
    db.close();
}

async function read<T>(store: string, fn: (s: IDBObjectStore) => IDBRequest<T>): Promise<T> {
    const db = await open();
    const value = await result(fn(db.transaction(store, 'readonly').objectStore(store)));
    db.close();
    return value;
}

export async function getDevice(): Promise<StoredDevice | null> {
    return (await read<StoredDevice | undefined>('device', (s) => s.get('self'))) ?? null;
}

export function saveDevice(device: StoredDevice): Promise<void> {
    return write('device', (s) => s.put(device, 'self'));
}

export function forgetDevice(): Promise<void> {
    return write('device', (s) => s.delete('self'));
}

export async function getLocale(): Promise<'ar' | 'en'> {
    return (await read<'ar' | 'en' | undefined>('device', (s) => s.get('locale'))) ?? 'ar';
}

export function setLocale(locale: 'ar' | 'en'): Promise<void> {
    return write('device', (s) => s.put(locale, 'locale'));
}

export function saveLines(lines: LineDTO[]): Promise<void> {
    return write('lines', (s) => {
        s.clear();
        lines.forEach((l) => s.put(l));
    });
}

export async function getLine(id: number): Promise<LineDTO | null> {
    return (await read<LineDTO | undefined>('lines', (s) => s.get(id))) ?? null;
}

export function putEnvelopes(list: EnvelopeDTO[]): Promise<void> {
    return write('envelopes', (s) => list.forEach((e) => s.put(e)));
}

/** Newest first; `before` is the id of the last envelope already shown. */
export async function listEnvelopes(lineId: number, before?: number, limit = 50): Promise<EnvelopeDTO[]> {
    const all = await read<EnvelopeDTO[]>('envelopes', (s) => s.index('line_id').getAll(lineId));
    all.sort((a, b) => b.received_at.localeCompare(a.received_at) || b.id - a.id);
    const from = before === undefined ? 0 : all.findIndex((e) => e.id === before) + 1 || all.filter((e) => e.id >= before).length;
    return all.slice(from, from + limit);
}

export async function purgeOlderThan(days = 30): Promise<void> {
    const cutoff = new Date(Date.now() - days * 86_400_000).toISOString();
    await write('envelopes', (s) => {
        s.index('received_at').openCursor(IDBKeyRange.upperBound(cutoff, true)).onsuccess = (e) => {
            const cursor = (e.target as IDBRequest<IDBCursorWithValue | null>).result;
            if (cursor) {
                cursor.delete();
                cursor.continue();
            }
        };
    });
}

export function clearHistory(): Promise<void> {
    return write('envelopes', (s) => s.clear());
}
