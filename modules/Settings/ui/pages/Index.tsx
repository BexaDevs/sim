import { Head, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { Button, Card, Field, Input } from '../../../../resources/js/components/ui';
import { useCan } from '../../../../resources/js/lib/can';
import { useT } from '../../../../resources/js/lib/i18n';

type Values = {
    price_usdt_per_month: string;
    usdt_address: string;
    trongrid_api_key_set: boolean;
    default_max_receivers: number;
    offline_minutes: number;
    battery_alert_percent: number;
    reminder_days: number;
    invoice_minutes: number;
    trial_days: number;
    latest_app_version: string;
    apk_url: string;
    vapid_contact: string;
    vapid_public: string | null;
};

const NUMBERS = ['default_max_receivers', 'offline_minutes', 'battery_alert_percent', 'reminder_days', 'invoice_minutes', 'trial_days'] as const;
const TEXTS = ['latest_app_version', 'apk_url', 'vapid_contact'] as const;

export default function Index({ values }: { values: Values }) {
    const { t } = useT();
    const canEdit = useCan()('settings.manage');
    const { trongrid_api_key_set, vapid_public, ...editable } = values;
    const form = useForm({ ...editable, trongrid_api_key: '' });
    const submit = (e: FormEvent) => {
        e.preventDefault();
        form.put('/admin/settings', { preserveScroll: true, onSuccess: () => form.setData('trongrid_api_key', '') });
    };

    return (
        <>
            <Head title={t('settings.title')} />
            <form onSubmit={submit} className="space-y-5">
                <Card title={t('settings.payments')}>
                    <div className="grid gap-4 md:grid-cols-2">
                        <Field label={t('settings.price_usdt_per_month')} error={form.errors.price_usdt_per_month}>
                            <Input dir="ltr" inputMode="decimal" value={form.data.price_usdt_per_month} onChange={(e) => form.setData('price_usdt_per_month', e.target.value)} />
                        </Field>
                        <Field label={t('settings.usdt_address')} error={form.errors.usdt_address}>
                            <Input dir="ltr" value={form.data.usdt_address} onChange={(e) => form.setData('usdt_address', e.target.value)} />
                        </Field>
                        <Field label={`${t('settings.trongrid_api_key')}${trongrid_api_key_set ? ` (${t('settings.is_set')})` : ''}`} error={form.errors.trongrid_api_key}>
                            <Input dir="ltr" type="password" autoComplete="off" value={form.data.trongrid_api_key} onChange={(e) => form.setData('trongrid_api_key', e.target.value)} />
                        </Field>
                    </div>
                </Card>
                <Card title={t('settings.service')}>
                    <div className="grid gap-4 md:grid-cols-3">
                        {NUMBERS.map((key) => (
                            <Field key={key} label={t(`settings.${key}`)} error={form.errors[key]}>
                                <Input type="number" value={form.data[key]} onChange={(e) => form.setData(key, Number(e.target.value))} />
                            </Field>
                        ))}
                    </div>
                </Card>
                <Card title={t('settings.apps')}>
                    <div className="grid gap-4 md:grid-cols-3">
                        {TEXTS.map((key) => (
                            <Field key={key} label={t(`settings.${key}`)} error={form.errors[key]}>
                                <Input dir="ltr" value={form.data[key]} onChange={(e) => form.setData(key, e.target.value)} />
                            </Field>
                        ))}
                    </div>
                    <p className="mt-4 break-all text-xs text-slate-500" dir="ltr">
                        VAPID: {vapid_public ?? t('settings.vapid_missing')}
                    </p>
                </Card>
                {canEdit && (
                    <Button type="submit" disabled={form.processing}>
                        {t('admin.save')}
                    </Button>
                )}
            </form>
        </>
    );
}
