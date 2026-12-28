export type AdminLine = {
    id: number;
    label: string;
    phone_number: string | null;
    linked: boolean;
    slot_index: number | null;
    carrier: string | null;
    status: 'active' | 'expired' | 'suspended';
    expires_at: string | null;
    online: boolean;
    last_seen_at: string | null;
    key_set_version: string;
    user: { id: number; name: string; email: string } | null;
    sender_name: string | null;
    detached: boolean;
    max_receivers: number;
};
