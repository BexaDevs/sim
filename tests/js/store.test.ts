// @vitest-environment node
import 'fake-indexeddb/auto';
import { beforeEach, expect, test } from 'vitest';
import {
    clearHistory, forgetDevice, getDevice, getLine, getLocale, listEnvelopes, purgeOlderThan, putEnvelopes, saveDevice, saveLines, setLocale,
} from '../../resources/js/receiver/store';
import type { EnvelopeDTO, LineDTO } from '../../resources/js/receiver/types';

const device = { id: 7, userId: 3, keys: { publicKey: 'pub', privateKey: 'priv' } };
const daysAgo = (d: number) => new Date(Date.now() - d * 86_400_000).toISOString();
const env = (id: number, lineId: number, received_at: string): EnvelopeDTO => ({ id, event_id: id, line_id: lineId, type: 'sms', received_at, ciphertext: `c${id}` });

beforeEach(async () => {
    await forgetDevice();
    await clearHistory();
});

test('device can be saved, read and forgotten', async () => {
    expect(await getDevice()).toBeNull();
    await saveDevice(device);
    expect(await getDevice()).toEqual(device);
    await forgetDevice();
    expect(await getDevice()).toBeNull();
});

test('locale defaults to ar and is kept', async () => {
    expect(await getLocale()).toBe('ar');
    await setLocale('en');
    expect(await getLocale()).toBe('en');
});

test('lines are cached for the service worker', async () => {
    const line = { id: 5, label: 'TR', slot_index: 0, carrier: 'Turkcell', status: 'active', expires_at: null, online: true, last_seen_at: null, key_set_version: 'x' } as LineDTO;
    await saveLines([line]);
    expect(await getLine(5)).toEqual(line);
    expect(await getLine(6)).toBeNull();
});

test('envelopes upsert without duplicates and list newest first per line, with paging', async () => {
    await putEnvelopes([env(1, 5, daysAgo(3)), env(2, 5, daysAgo(2)), env(3, 9, daysAgo(1))]);
    await putEnvelopes([env(2, 5, daysAgo(2)), env(4, 5, daysAgo(1))]);

    expect((await listEnvelopes(5)).map((e) => e.id)).toEqual([4, 2, 1]);
    expect((await listEnvelopes(5, 2)).map((e) => e.id)).toEqual([1]);
    expect((await listEnvelopes(5, undefined, 2)).map((e) => e.id)).toEqual([4, 2]);
});

test('purge removes envelopes older than the limit; clearing history keeps the device', async () => {
    await saveDevice(device);
    await putEnvelopes([env(1, 5, daysAgo(31)), env(2, 5, daysAgo(29))]);

    await purgeOlderThan(30);
    expect((await listEnvelopes(5)).map((e) => e.id)).toEqual([2]);

    await clearHistory();
    expect(await listEnvelopes(5)).toEqual([]);
    expect(await getDevice()).toEqual(device);
});
