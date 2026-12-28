import type { KeyPair } from './crypto';

export type LineDTO = {
    id: number;
    label: string | null;
    phone_number: string | null;
    /** false: the admin added the number, its phone is not linked yet */
    linked: boolean;
    subscription_id: number | null;
    slot_index: number | null;
    carrier: string | null;
    status: 'active' | 'expired' | 'suspended';
    expires_at: string | null;
    online: boolean;
    last_seen_at: string | null;
    key_set_version: string;
};

export type EnvelopeDTO = {
    id: number;
    event_id: number;
    line_id: number;
    type: string;
    received_at: string;
    ciphertext: string;
};

/** This browser's receiver device: registered for one user, with its key pair. */
export type StoredDevice = { id: number; userId: number; keys: KeyPair };
