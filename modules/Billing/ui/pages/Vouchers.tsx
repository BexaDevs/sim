import { Head, Link, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { Badge, Button, Card, Field, Input, Pagination, Table, type Paginated } from '../../../../resources/js/components/ui';
import { useCan } from '../../../../resources/js/lib/can';
import { useT } from '../../../../resources/js/lib/i18n';

type Batch = { batch: string; months: number; total: number; redeemed: number; created_at: string };
type Voucher = { id: number; code: string; months: number; batch: string; redeemed_at: string | null; redeemed_by: string | null; line_id: number | null };

export default function Vouchers({ batches, vouchers, filters }: { batches: Batch[]; vouchers: Paginated<Voucher>; filters: { batch: string | null } }) {
    const { t, date } = useT();
    const can = useCan();
    const form = useForm({ count: 10, months: 1, batch: '' });
    const submit = (e: FormEvent) => {
        e.preventDefault();
        form.post('/admin/billing/vouchers');
    };

    return (
        <>
            <Head title={t('vouchers.title')} />
            {can('billing.manage') && (
                <Card title={t('vouchers.generate')}>
                    <form onSubmit={submit} className="grid gap-3 sm:grid-cols-[8rem_8rem_1fr_auto] sm:items-end">
                        <Field label={t('vouchers.count')} error={form.errors.count}>
                            <Input type="number" min={1} max={500} value={form.data.count} onChange={(e) => form.setData('count', Number(e.target.value))} />
                        </Field>
                        <Field label={t('lines.months')} error={form.errors.months}>
                            <Input type="number" min={1} max={12} value={form.data.months} onChange={(e) => form.setData('months', Number(e.target.value))} />
                        </Field>
                        <Field label={t('vouchers.batch')} error={form.errors.batch}>
                            <Input value={form.data.batch} onChange={(e) => form.setData('batch', e.target.value)} placeholder="shop-istanbul-01" required />
                        </Field>
                        <Button type="submit" disabled={form.processing}>
                            {t('vouchers.generate')}
                        </Button>
                    </form>
                </Card>
            )}

            <Card title={t('vouchers.batches')}>
                <Table head={[t('vouchers.batch'), t('lines.months'), t('vouchers.redeemed'), t('lines.when'), '']} empty={batches.length === 0 && t('admin.empty')}>
                    {batches.map((b) => (
                        <tr key={`${b.batch}-${b.months}`}>
                            <td className="px-3 py-2">
                                <Link href={`/admin/billing/vouchers?batch=${encodeURIComponent(b.batch)}`} className="font-medium underline">
                                    {b.batch}
                                </Link>
                            </td>
                            <td className="px-3 py-2">{b.months}</td>
                            <td className="px-3 py-2">
                                {b.redeemed} / {b.total}
                            </td>
                            <td className="px-3 py-2">{date(b.created_at)}</td>
                            <td className="px-3 py-2 text-end">
                                <a href={`/admin/billing/vouchers/export?batch=${encodeURIComponent(b.batch)}`} className="underline">
                                    CSV
                                </a>
                            </td>
                        </tr>
                    ))}
                </Table>
            </Card>

            <Card title={filters.batch ? `${t('vouchers.title')}: ${filters.batch}` : t('vouchers.title')}>
                <Table head={[t('vouchers.code'), t('lines.months'), t('vouchers.batch'), t('lines.status'), t('lines.customer')]} empty={vouchers.data.length === 0 && t('admin.empty')}>
                    {vouchers.data.map((v) => (
                        <tr key={v.id}>
                            <td className="px-3 py-2 font-mono" dir="ltr">
                                {v.code}
                            </td>
                            <td className="px-3 py-2">{v.months}</td>
                            <td className="px-3 py-2">{v.batch}</td>
                            <td className="px-3 py-2">{v.redeemed_at ? <Badge tone="green">{date(v.redeemed_at)}</Badge> : <Badge>{t('vouchers.unused')}</Badge>}</td>
                            <td className="px-3 py-2">{v.redeemed_by && v.line_id ? <Link href={`/admin/lines/${v.line_id}`} className="underline">{v.redeemed_by}</Link> : '—'}</td>
                        </tr>
                    ))}
                </Table>
                <Pagination links={vouchers.links} />
            </Card>
        </>
    );
}
