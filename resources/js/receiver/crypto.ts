import sodium from 'libsodium-wrappers';

/** X25519 key pair of this receiver device, base64 (standard alphabet, padded). */
export type KeyPair = { publicKey: string; privateKey: string };

/** What the sender seals: UTF-8 JSON {"v":1,"from":string,"body":string}. */
export type Message = { from: string; body: string };

const B64 = () => sodium.base64_variants.ORIGINAL;

export async function generateKeyPair(): Promise<KeyPair> {
    await sodium.ready;
    const kp = sodium.crypto_box_keypair();
    return { publicKey: sodium.to_base64(kp.publicKey, B64()), privateKey: sodium.to_base64(kp.privateKey, B64()) };
}

/** Opens a sealed envelope; null when it is not for these keys or not a v1 message. */
export async function openEnvelope(ciphertextB64: string, keys: KeyPair): Promise<Message | null> {
    try {
        await sodium.ready;
        const plain = sodium.crypto_box_seal_open(
            sodium.from_base64(ciphertextB64, B64()),
            sodium.from_base64(keys.publicKey, B64()),
            sodium.from_base64(keys.privateKey, B64()),
        );
        const m = JSON.parse(sodium.to_string(plain)) as { v?: unknown; from?: unknown; body?: unknown };
        if (m?.v !== 1 || typeof m.from !== 'string' || typeof m.body !== 'string') {
            return null;
        }
        return { from: m.from, body: m.body };
    } catch {
        return null;
    }
}
