import sodium from 'libsodium-wrappers';
import { expect, test } from 'vitest';

test('libsodium becomes ready', async () => {
    await sodium.ready;
    expect(sodium.crypto_box_SEALBYTES).toBe(48);
});
