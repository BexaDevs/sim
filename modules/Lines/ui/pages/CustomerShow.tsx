import { Head, router, usePage } from '@inertiajs/react';
import { Button, Card } from '../../../../resources/js/components/ui';
import { useCan } from '../../../../resources/js/lib/can';
import { useT } from '../../../../resources/js/lib/i18n';
import { LineRows } from '../components/LineRows';
import type { AdminLine } from '../components/types';

type Customer = { id: number; name: string; email: string; created_at: string | null };

export default function CustomerShow({ customer, lines }: { customer: Customer; lines: AdminLine[] }) {
    const { t, date } = useT();
    const can = useCan();
    const errors = usePage().props.errors as Record<string, string>;
    const act = (path: string, question: string, method: 'post' | 'delete' = 'post') => confirm(question) && router[method](`/admin/customers/${customer.id}${path}`, {}, { preserveScroll: true });

    return (
        <>
            <Head title={customer.name} />
            <Card
                title={`${customer.name} · ${customer.email}`}
                actions={
                    can('lines.manage') && (
                        <>
                            <Button variant="ghost" onClick={() => act('/suspend', t('customers.suspend_confirm'))}>
                                {t('customers.suspend')}
                            </Button>
                            <Button variant="ghost" onClick={() => act('/unsuspend', t('admin.confirm'))}>
                                {t('customers.unsuspend')}
                            </Button>
                            <Button variant="danger" onClick={() => act('', t('customers.delete_confirm'), 'delete')}>
                                {t('admin.delete')}
                            </Button>
                        </>
                    )
                }
            >
                <p className="text-sm text-slate-500">
                    {t('customers.joined')}: {date(customer.created_at)}
                </p>
                {errors.user && <p className="mt-2 text-sm text-rose-600">{errors.user}</p>}
            </Card>
            <Card title={t('lines.title')}>
                <LineRows lines={lines} showUser={false} />
            </Card>
        </>
    );
}
