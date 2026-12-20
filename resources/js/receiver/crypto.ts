// Pure JavaScript (no WebAssembly): Safari's push handler runs with the app closed and little time,
// and the WebAssembly libsodium build failed there. Byte-compatible with libsodium's crypto_box_seal.
import { blake2b } from 'blakejs';
import nacl from 'tweetnacl';

/** X25519 key pair of this receiver device, base64 (standard alphabet, padded). */
export type KeyPair = { publicKey: string; privateKey: string };

/** What the sender seals: UTF-8 JSON {"v":1,"from":string,"body":string}. */
export type Message = { from: string; body: string };

const KEY_BYTES = 32;
const MAC_BYTES = 16;

function toB64(bytes: Uint8Array): string {
    let s = '';
    for (const b of bytes) s += String.fromCharCode(b);
    return btoa(s);
}

function fromB64(b64: string): Uint8Array {
    const s = atob(b64);
    const out = new Uint8Array(s.length);
    for (let i = 0; i < s.length; i++) out[i] = s.charCodeAt(i);
    return out;
}

export async function generateKeyPair(): Promise<KeyPair> {
    const kp = nacl.box.keyPair();
    return { publicKey: toB64(kp.publicKey), privateKey: toB64(kp.secretKey) };
}

/** crypto_box_seal_open: ephemeral pk || box, nonce = BLAKE2b-192(ephemeral pk || recipient pk). */
function sealOpen(sealed: Uint8Array, publicKey: Uint8Array, privateKey: Uint8Array): Uint8Array | null {
    if (sealed.length < KEY_BYTES + MAC_BYTES || publicKey.length !== KEY_BYTES || privateKey.length !== KEY_BYTES) {
        return null;
    }
    const ephemeral = sealed.subarray(0, KEY_BYTES);
    const input = new Uint8Array(KEY_BYTES * 2);
    input.set(ephemeral, 0);
    input.set(publicKey, KEY_BYTES);
    const nonce = blake2b(input, undefined, nacl.box.nonceLength);
    return nacl.box.open(sealed.subarray(KEY_BYTES), nonce, ephemeral, privateKey);
}

/** Opens a sealed envelope; null when it is not for these keys or not a v1 message. */
export async function openEnvelope(ciphertextB64: string, keys: KeyPair): Promise<Message | null> {
    try {
        const plain = sealOpen(fromB64(ciphertextB64), fromB64(keys.publicKey), fromB64(keys.privateKey));
        if (!plain) return null;
        const m = JSON.parse(new TextDecoder('utf-8', { fatal: true }).decode(plain)) as { v?: unknown; from?: unknown; body?: unknown };
        if (m?.v !== 1 || typeof m.from !== 'string' || typeof m.body !== 'string') {
            return null;
        }
        return { from: m.from, body: m.body };
    } catch {
        return null;
    }
}
