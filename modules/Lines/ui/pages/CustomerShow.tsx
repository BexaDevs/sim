import { Head, router, useForm, usePage } from '@inertiajs/react';
import { useState, type FormEvent } from 'react';
import PairingQr from '../../../Receiver/ui/components/PairingQr';
import { Button, Card, Field, Input } from '../../../../resources/js/components/ui';
import { useCan } from '../../../../resources/js/lib/can';
import { useT } from '../../../../resources/js/lib/i18n';
import { LineRows } from '../components/LineRows';
import type { AdminLine } from '../components/types';

type Customer = { id: number; name: string; email: string; created_at: string | null };

type Credentials = { login: string; password: string };

/** Shown once after the account is made or its password reset, with a message ready to send to the customer. */
function CredentialsCard({ credentials, appUrl }: { credentials: Credentials; appUrl: string }) {
    const { t } = useT();
    const [copied, setCopied] = useState(false);
    const message = t('customers.share_message', { url: `${appUrl}/app`, login: credentials.login, password: credentials.password });
    return (
        <Card title={t('customers.credentials')}>
            <p className="mb-3 text-[13px] text-ios-label">{t('customers.credentials_hint')}</p>
            <pre className="whitespace-pre-wrap rounded-[10px] bg-ios-bg p-3 font-sans text-[15px]">{message}</pre>
            <Button
                type="button"
                className="mt-3"
                onClick={() => void navigator.clipboard.writeText(message).then(() => setCopied(true), () => setCopied(false))}
            >
                {copied ? t('app.copied') : t('customers.copy_message')}
            </Button>
        </Card>
    );
}

function AddLine({ customerId, defaultMonths }: { customerId: number; defaultMonths: number }) {
    const { t } = useT();
    const form = useForm({ phone_number: '', months: defaultMonths });
    const submit = (e: FormEvent) => {
        e.preventDefault();
        form.post(`/admin/customers/${customerId}/lines`, { preserveScroll: true, onSuccess: () => form.reset() });
    };
    return (
        <form onSubmit={submit} className="mb-4 grid gap-3 sm:grid-cols-[1fr_8rem_auto] sm:items-end">
            <Field label={t('lines.phone_number')} error={form.errors.phone_number}>
                <Input type="tel" dir="ltr" autoComplete="off" value={form.data.phone_number} onChange={(e) => form.setData('phone_number', e.target.value)} required />
            </Field>
            <Field label={t('lines.months')} error={form.errors.months}>
                <Input type="number" min={1} max={60} value={form.data.months} onChange={(e) => form.setData('months', Number(e.target.value))} required />
            </Field>
            <Button type="submit" disabled={form.processing}>
                {t('customers.add_line')}
            </Button>
        </form>
    );
}

type Props = { customer: Customer; lines: AdminLine[]; credentials: Credentials | null; appUrl: string; defaultMonths: number };

export default function CustomerShow({ customer, lines, credentials, appUrl, defaultMonths }: Props) {
    const { t, date } = useT();
    const can = useCan();
    const errors = usePage().props.errors as Record<string, string>;
    const act = (path: string, question: string, method: 'post' | 'delete' = 'post') => confirm(question) && router[method](`/admin/customers/${customer.id}${path}`, {}, { preserveScroll: true });

    return (
        <>
            <Head title={customer.name} />
            {credentials && <CredentialsCard key={credentials.password} credentials={credentials} appUrl={appUrl} />}
            <Card
                title={`${customer.name} · ${customer.email}`}
                actions={
                    can('lines.manage') && (
                        <>
                            <Button variant="ghost" onClick={() => act('/password', t('customers.password_confirm'))}>
                                {t('customers.new_password')}
                            </Button>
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
                {can('lines.manage') && <AddLine customerId={customer.id} defaultMonths={defaultMonths} />}
                <LineRows lines={lines} showUser={false} />
            </Card>
            {can('lines.manage') && (
                <Card title={t('customers.link_phone')}>
                    <p className="mb-3 text-[13px] text-ios-label">{t('customers.link_phone_hint')}</p>
                    <PairingQr endpoint={`/admin/customers/${customer.id}/pairing-code`} appUrl={appUrl} />
                </Card>
            )}
        </>
    );
}
