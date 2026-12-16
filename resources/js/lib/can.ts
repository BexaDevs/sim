import { usePage } from '@inertiajs/react';
import type { SharedProps } from './types';

/** const can = useCan(); can('billing.manage') — super-admins pass everything. */
export function useCan() {
    const { auth } = usePage<SharedProps>().props;
    return (permission: string) => !!auth && (auth.superAdmin || auth.permissions.includes(permission));
}
