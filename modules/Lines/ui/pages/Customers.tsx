import { Head, Link, router, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { Button, Card, Field, Input, Pagination, Table, type Paginated } from '../../../../resources/js/components/ui';
import { useCan } from '../../../../resources/js/lib/can';
import { useT } from '../../../../resources/js/lib/i18n';

type Customer = { id: number; name: string; email: string; lines_count: number; created_at: string | null };

/** Account + number + active subscription in one step. */
function AddCustomer({ defaultMonths }: { defaultMonths: number }) {
    const { t } = useT();
    const form = useForm({ name: '', phone_number: '', months: defaultMonths, email: '' });
    const submit = (e: FormEvent) => {
        e.preventDefault();
        form.post('/admin/customers');
    };
    return (
        <Card title={t('customers.add')}>
            <form onSubmit={submit} className="space-y-4">
                <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                    <Field label={t('auth.name')} error={form.errors.name}>
                        <Input value={form.data.name} onChange={(e) => form.setData('name', e.target.value)} maxLength={100} required />
                    </Field>
                    <Field label={t('lines.phone_number')} error={form.errors.phone_number}>
                        <Input type="tel" dir="ltr" autoComplete="off" placeholder="05551234567" value={form.data.phone_number} onChange={(e) => form.setData('phone_number', e.target.value)} required />
                    </Field>
                    <Field label={t('lines.months')} error={form.errors.months}>
                        <Input type="number" min={1} max={60} value={form.data.months} onChange={(e) => form.setData('months', Number(e.target.value))} required />
                    </Field>
                    <Field label={t('customers.email_optional')} error={form.errors.email}>
                        <Input type="email" dir="ltr" autoComplete="off" value={form.data.email} onChange={(e) => form.setData('email', e.target.value)} />
                    </Field>
                </div>
                <Button type="submit" disabled={form.processing}>
                    {t('customers.add_button')}
                </Button>
                <p className="text-[13px] text-ios-label">{t('customers.add_hint')}</p>
            </form>
        </Card>
    );
}

export default function Customers({ customers, filters, defaultMonths }: { customers: Paginated<Customer>; filters: { q: string }; defaultMonths: number }) {
    const { t, date } = useT();
    const can = useCan();
    return (
        <>
            <Head title={t('customers.title')} />
            {can('lines.manage') && <AddCustomer defaultMonths={defaultMonths} />}
            <Card
                title={`${t('customers.title')} (${customers.total})`}
                actions={<Input placeholder={t('admin.search')} defaultValue={filters.q} onKeyDown={(e) => e.key === 'Enter' && router.get('/admin/customers', { q: e.currentTarget.value }, { replace: true })} />}
            >
                <Table head={[t('auth.name'), t('auth.email'), t('customers.lines'), t('customers.joined')]} empty={customers.data.length === 0 && t('admin.empty')}>
                    {customers.data.map((c) => (
                        <tr key={c.id}>
                            <td className="px-3 py-2">
                                <Link href={`/admin/customers/${c.id}`} className="font-medium underline">
                                    {c.name}
                                </Link>
                            </td>
                            <td className="px-3 py-2">{c.email}</td>
                            <td className="px-3 py-2">{c.lines_count}</td>
                            <td className="px-3 py-2">{date(c.created_at)}</td>
                        </tr>
                    ))}
                </Table>
                <Pagination links={customers.links} />
            </Card>
        </>
    );
}
