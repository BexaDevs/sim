import { Head, router } from '@inertiajs/react';
import { Button, Card, Pagination, StatusBadge, Table, type Paginated } from '../../../../resources/js/components/ui';
import { useCan } from '../../../../resources/js/lib/can';
import { useT } from '../../../../resources/js/lib/i18n';

type Invoice = { id: number; user: string | null; line_id: number; months: number; amount: string; status: string; txid: string | null; created_at: string | null; expires_at: string };
type Transfer = { txid: string; from: string; amount: string; status: string; review_reason: string | null; invoice_id: number | null; block_timestamp: string };

export default function Payments({ invoices, transfers }: { invoices: Paginated<Invoice>; transfers: Paginated<Transfer> }) {
    const { t, date } = useT();
    const can = useCan();

    const resolve = (txid: string) => {
        const lineId = prompt(t('payments.ask_line'));
        if (!lineId) return;
        const months = prompt(t('payments.ask_months'), '1');
        if (!months) return;
        router.post(`/admin/billing/payments/${encodeURIComponent(txid)}/resolve`, { line_id: Number(lineId), months: Number(months) }, { preserveScroll: true });
    };

    return (
        <>
            <Head title={t('payments.title')} />
            <Card title={t('payments.transfers')}>
                <Table head={[t('lines.when'), t('payments.amount'), t('payments.from'), t('lines.status'), 'TXID', '']} empty={transfers.data.length === 0 && t('admin.empty')}>
                    {transfers.data.map((x) => (
                        <tr key={x.txid}>
                            <td className="px-3 py-2">{date(x.block_timestamp, true)}</td>
                            <td className="px-3 py-2 font-mono" dir="ltr">
                                {x.amount}
                            </td>
                            <td className="px-3 py-2 font-mono text-xs" dir="ltr">
                                {x.from}
                            </td>
                            <td className="px-3 py-2">
                                <StatusBadge status={x.status} label={t(`status.${x.status}`)} />
                                {x.review_reason && <span className="ms-2 text-slate-500">{t(`payments.reason_${x.review_reason}`)}</span>}
                            </td>
                            <td className="px-3 py-2 font-mono text-xs" dir="ltr">
                                <a href={`https://tronscan.org/#/transaction/${x.txid}`} target="_blank" rel="noreferrer" className="underline">
                                    {x.txid.slice(0, 10)}…
                                </a>
                            </td>
                            <td className="px-3 py-2 text-end">
                                {x.status === 'review' && can('billing.manage') && (
                                    <Button variant="ghost" onClick={() => resolve(x.txid)}>
                                        {t('payments.resolve')}
                                    </Button>
                                )}
                            </td>
                        </tr>
                    ))}
                </Table>
                <Pagination links={transfers.links} />
            </Card>

            <Card title={t('payments.invoices')}>
                <Table head={['#', t('lines.customer'), t('lines.months'), t('payments.amount'), t('lines.status'), t('lines.when')]} empty={invoices.data.length === 0 && t('admin.empty')}>
                    {invoices.data.map((i) => (
                        <tr key={i.id}>
                            <td className="px-3 py-2">{i.id}</td>
                            <td className="px-3 py-2">{i.user}</td>
                            <td className="px-3 py-2">{i.months}</td>
                            <td className="px-3 py-2 font-mono" dir="ltr">
                                {i.amount}
                            </td>
                            <td className="px-3 py-2">
                                <StatusBadge status={i.status} label={t(`status.${i.status}`)} />
                            </td>
                            <td className="px-3 py-2">{date(i.created_at, true)}</td>
                        </tr>
                    ))}
                </Table>
                <Pagination links={invoices.links} />
            </Card>
        </>
    );
}
