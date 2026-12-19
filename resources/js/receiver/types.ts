import type { KeyPair } from './crypto';

export type LineDTO = {
    id: number;
    label: string | null;
    subscription_id: number;
    slot_index: number;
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

export type InvoiceDTO = {
    id: number;
    line_id: number;
    months: number;
    address: string;
    amount: string;
    status: 'pending' | 'paid' | 'expired';
    expires_at: string;
    paid_at: string | null;
};

/** This browser's receiver device: registered for one user, with its key pair. */
export type StoredDevice = { id: number; userId: number; keys: KeyPair };
