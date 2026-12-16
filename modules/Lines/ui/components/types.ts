export type AdminLine = {
    id: number;
    label: string;
    slot_index: number;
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
