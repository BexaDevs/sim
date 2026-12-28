import { Head, Link, router, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { Badge, Button, Card, Field, Input, StatusBadge, Table } from '../../../../resources/js/components/ui';
import { useCan } from '../../../../resources/js/lib/can';
import { useT } from '../../../../resources/js/lib/i18n';
import type { AdminLine } from '../components/types';

type Sender = { id: number; name: string; app_version: string | null; revoked: boolean; battery: number | null; charging: boolean | null; network: string | null; sms_permission: boolean | null };
type Receiver = { id: number; name: string; push: boolean; last_seen_at: string | null };
type Delivery = { id: number; receiver: string | null; status: string; attempts: number; error: string | null; created_at: string | null; pushed_at: string | null; delivered_at: string | null; shown_at: string | null };
type Extension = { id: number; months: number | null; days: number | null; source: string; reference: string | null; note: string | null; admin: string | null; expires_after: string; created_at: string | null };

export default function Show({ line, sender, receivers, deliveries = [], extensions }: { line: AdminLine; sender: Sender | null; receivers: Receiver[]; deliveries?: Delivery[]; extensions: Extension[] }) {
    const { t, date } = useT();
    const can = useCan();
    const manage = can('lines.manage');
    const extend = useForm({ months: 12, note: '' });
    const limit = useForm({ max_receivers: line.max_receivers });
    const details = useForm({ label: line.label, phone_number: line.phone_number ?? '' });
    const post = (url: string, question: string) => confirm(question) && router.post(url, {}, { preserveScroll: true });

    const submitExtend = (e: FormEvent) => {
        e.preventDefault();
        extend.post(`/admin/lines/${line.id}/extend`, { preserveScroll: true, onSuccess: () => extend.reset() });
    };

    return (
        <>
            <Head title={line.label} />
            <Card
                title={
                    <span>
                        {line.label} {line.carrier && <span className="text-slate-500">· {line.carrier}</span>}
                    </span>
                }
                actions={
                    manage &&
                    (line.status === 'suspended' ? (
                        <Button variant="ghost" onClick={() => post(`/admin/lines/${line.id}/unsuspend`, t('admin.confirm'))}>
                            {t('lines.unsuspend')}
                        </Button>
                    ) : (
                        <Button variant="danger" onClick={() => post(`/admin/lines/${line.id}/suspend`, t('admin.confirm'))}>
                            {t('lines.suspend')}
                        </Button>
                    ))
                }
            >
                <dl className="grid gap-3 text-sm sm:grid-cols-2 lg:grid-cols-4">
                    <div>
                        <dt className="text-slate-500">{t('lines.status')}</dt>
                        <dd>
                            <StatusBadge status={line.status} label={t(`status.${line.status}`)} />
                        </dd>
                    </div>
                    <div>
                        <dt className="text-slate-500">{t('lines.expires')}</dt>
                        <dd>{date(line.expires_at, true)}</dd>
                    </div>
                    <div>
                        <dt className="text-slate-500">{t('lines.customer')}</dt>
                        <dd>{line.user && <Link href={`/admin/customers/${line.user.id}`} className="underline">{line.user.email}</Link>}</dd>
                    </div>
                    <div>
                        <dt className="text-slate-500">{t('lines.receivers')}</dt>
                        <dd>
                            {receivers.length} / {line.max_receivers}
                        </dd>
                    </div>
                </dl>
                {!line.linked && <p className="mt-4 text-sm text-[#a35f00]">{t('lines.not_linked_hint')}</p>}
                {manage && (
                    <form
                        className="mt-4 grid gap-3 sm:grid-cols-[1fr_1fr_auto_auto] sm:items-end"
                        onSubmit={(e) => {
                            e.preventDefault();
                            details.put(`/admin/lines/${line.id}`, { preserveScroll: true });
                        }}
                    >
                        <Field label={t('lines.label')} error={details.errors.label}>
                            <Input value={details.data.label} maxLength={60} onChange={(e) => details.setData('label', e.target.value)} required />
                        </Field>
                        <Field label={t('lines.phone_number')} error={details.errors.phone_number}>
                            <Input type="tel" dir="ltr" value={details.data.phone_number} onChange={(e) => details.setData('phone_number', e.target.value)} />
                        </Field>
                        <Button type="submit" disabled={details.processing}>
                            {t('admin.save')}
                        </Button>
                        {!line.linked && (
                            <Button type="button" variant="danger" onClick={() => confirm(t('admin.confirm')) && router.delete(`/admin/lines/${line.id}`)}>
                                {t('admin.delete')}
                            </Button>
                        )}
                    </form>
                )}
            </Card>

            {sender && (
                <Card
                    title={`${t('lines.sender')}: ${sender.name}`}
                    actions={
                        manage &&
                        !sender.revoked && (
                            <Button variant="danger" onClick={() => post(`/admin/senders/${sender.id}/revoke`, t('lines.revoke_sender_confirm'))}>
                                {t('lines.revoke')}
                            </Button>
                        )
                    }
                >
                    <div className="flex flex-wrap gap-2 text-sm">
                        <Badge tone={line.online ? 'green' : 'red'}>{line.online ? t('lines.online') : t('lines.offline')}</Badge>
                        {sender.revoked && <Badge tone="red">{t('lines.revoked')}</Badge>}
                        <Badge>{`${t('lines.battery')}: ${sender.battery ?? '—'}%${sender.charging ? ' ⚡' : ''}`}</Badge>
                        <Badge>{`${t('lines.network')}: ${sender.network ?? '—'}`}</Badge>
                        <Badge tone={sender.sms_permission === false ? 'red' : 'slate'}>{`${t('lines.sms_permission')}: ${sender.sms_permission === false ? '✗' : '✓'}`}</Badge>
                        <Badge>{`${t('lines.app_version')}: ${sender.app_version ?? '—'}`}</Badge>
                        <span className="text-slate-500">{date(line.last_seen_at, true)}</span>
                    </div>
                </Card>
            )}

            <Card title={t('lines.receivers')}>
                <Table head={[t('auth.name'), t('lines.push'), t('lines.last_seen'), '']} empty={receivers.length === 0 && t('admin.empty')}>
                    {receivers.map((r) => (
                        <tr key={r.id}>
                            <td className="px-3 py-2">{r.name}</td>
                            <td className="px-3 py-2">
                                <Badge tone={r.push ? 'green' : 'red'}>{r.push ? '✓' : '✗'}</Badge>
                            </td>
                            <td className="px-3 py-2">{date(r.last_seen_at, true)}</td>
                            <td className="px-3 py-2 text-end">
                                {manage && (
                                    <Button variant="ghost" onClick={() => post(`/admin/receivers/${r.id}/revoke`, t('admin.confirm'))}>
                                        {t('lines.revoke')}
                                    </Button>
                                )}
                            </td>
                        </tr>
                    ))}
                </Table>
                {manage && (
                    <form
                        className="mt-4 flex items-end gap-2"
                        onSubmit={(e) => {
                            e.preventDefault();
                            limit.put(`/admin/lines/${line.id}/max-receivers`, { preserveScroll: true });
                        }}
                    >
                        <Field label={t('lines.max_receivers')} error={limit.errors.max_receivers}>
                            <Input type="number" min={1} max={20} value={limit.data.max_receivers} onChange={(e) => limit.setData('max_receivers', Number(e.target.value))} />
                        </Field>
                        <Button type="submit" disabled={limit.processing}>
                            {t('admin.save')}
                        </Button>
                    </form>
                )}
            </Card>

            <Card title={t('lines.deliveries')}>
                <p className="mb-3 text-sm text-slate-500">{t('lines.deliveries_hint')}</p>
                <Table head={[t('lines.when'), t('lines.receiver'), t('lines.push_status'), t('lines.push_error')]} empty={deliveries.length === 0 && t('admin.empty')}>
                    {deliveries.map((d) => (
                        <tr key={d.id}>
                            <td className="px-3 py-2">{date(d.created_at, true)}</td>
                            <td className="px-3 py-2">{d.receiver ?? '—'}</td>
                            <td className="px-3 py-2">
                                <Badge tone={d.status === 'sent' ? 'green' : d.status === 'failed' ? 'red' : 'slate'}>{t(`push.${d.status}`)}</Badge>
                                {d.attempts > 1 && <span className="ms-2 text-xs text-slate-500">×{d.attempts}</span>}
                                {d.shown_at && <span className="ms-2 text-xs text-green-700">{t('lines.shown')}</span>}
                                {d.delivered_at && <span className="ms-2 text-xs text-green-700">{t('lines.opened')}</span>}
                            </td>
                            <td className="px-3 py-2 font-mono text-xs text-slate-600" dir="ltr">{d.error ?? ''}</td>
                        </tr>
                    ))}
                </Table>
            </Card>

            <Card title={t('lines.extensions')}>
                {manage && (
                    <form onSubmit={submitExtend} className="mb-4 grid gap-3 sm:grid-cols-[8rem_1fr_auto] sm:items-end">
                        <Field label={t('lines.months')} error={extend.errors.months}>
                            <Input type="number" min={1} max={60} value={extend.data.months} onChange={(e) => extend.setData('months', Number(e.target.value))} />
                        </Field>
                        <Field label={t('lines.note')} error={extend.errors.note}>
                            <Input value={extend.data.note} onChange={(e) => extend.setData('note', e.target.value)} />
                        </Field>
                        <Button type="submit" disabled={extend.processing}>
                            {t('lines.extend')}
                        </Button>
                    </form>
                )}
                <Table head={[t('lines.when'), t('lines.source'), t('lines.amount'), t('lines.expires'), t('lines.note')]} empty={extensions.length === 0 && t('admin.empty')}>
                    {extensions.map((x) => (
                        <tr key={x.id}>
                            <td className="px-3 py-2">{date(x.created_at, true)}</td>
                            <td className="px-3 py-2">
                                {t(`source.${x.source}`)} {x.admin && <span className="text-slate-500">· {x.admin}</span>}
                            </td>
                            <td className="px-3 py-2">{x.months ? t('lines.n_months', { n: x.months }) : t('lines.n_days', { n: x.days ?? 0 })}</td>
                            <td className="px-3 py-2">{date(x.expires_after)}</td>
                            <td className="px-3 py-2 text-slate-600">{[x.reference, x.note].filter(Boolean).join(' · ')}</td>
                        </tr>
                    ))}
                </Table>
            </Card>
        </>
    );
}
