// @vitest-environment node
import sodium from 'libsodium-wrappers';
import { describe, expect, test } from 'vitest';
import fixture from '../Fixtures/sealed_box.json';
import { generateKeyPair, openEnvelope } from '../../resources/js/receiver/crypto';

const keys = { publicKey: fixture.public_key, privateKey: fixture.private_key };

describe('openEnvelope', () => {
    for (const c of fixture.cases) {
        test(`fixture: ${c.name}`, async () => {
            expect(await openEnvelope(c.ciphertext, keys)).toEqual(c.expect);
        });
    }

    test('bad base64 and garbage give null', async () => {
        expect(await openEnvelope('%%%not-base64', keys)).toBeNull();
        expect(await openEnvelope(btoa('x'.repeat(60)), keys)).toBeNull();
    });

    test('valid box with non-JSON plaintext gives null', async () => {
        await sodium.ready;
        const box = sodium.crypto_box_seal(sodium.from_string('hello'), sodium.from_base64(keys.publicKey, sodium.base64_variants.ORIGINAL));
        expect(await openEnvelope(sodium.to_base64(box, sodium.base64_variants.ORIGINAL), keys)).toBeNull();
    });
});

test('generateKeyPair round-trips a sealed message', async () => {
    const kp = await generateKeyPair();
    await sodium.ready;
    const plain = JSON.stringify({ v: 1, from: 'Bank', body: 'Code 1234' });
    const box = sodium.crypto_box_seal(sodium.from_string(plain), sodium.from_base64(kp.publicKey, sodium.base64_variants.ORIGINAL));
    expect(await openEnvelope(sodium.to_base64(box, sodium.base64_variants.ORIGINAL), kp)).toEqual({ from: 'Bank', body: 'Code 1234' });
});
