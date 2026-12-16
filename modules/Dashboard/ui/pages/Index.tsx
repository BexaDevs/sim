import { Head } from '@inertiajs/react';
import { Stat } from '../../../../resources/js/components/ui';
import { useT } from '../../../../resources/js/lib/i18n';

type Stats = {
    customers: number;
    active_lines: number;
    expired_lines: number;
    offline_senders: number;
    events_24h: number;
    push_failed_24h: number;
    push_latency_ms: number | null;
    payments_in_review: number;
};

export default function Index({ stats }: { stats: Stats }) {
    const { t, number } = useT();
    return (
        <>
            <Head title={t('admin.title')} />
            <div className="grid grid-cols-2 gap-4 lg:grid-cols-4">
                <Stat label={t('dash.customers')} value={number(stats.customers)} />
                <Stat label={t('dash.active_lines')} value={number(stats.active_lines)} tone="green" />
                <Stat label={t('dash.expired_lines')} value={number(stats.expired_lines)} />
                <Stat label={t('dash.offline_senders')} value={number(stats.offline_senders)} tone={stats.offline_senders ? 'red' : undefined} />
                <Stat label={t('dash.events_24h')} value={number(stats.events_24h)} />
                <Stat label={t('dash.push_failed_24h')} value={number(stats.push_failed_24h)} tone={stats.push_failed_24h ? 'red' : undefined} />
                <Stat label={t('dash.push_latency')} value={stats.push_latency_ms == null ? '—' : `${number(stats.push_latency_ms)} ms`} />
                <Stat label={t('dash.payments_review')} value={number(stats.payments_in_review)} tone={stats.payments_in_review ? 'red' : undefined} />
            </div>
        </>
    );
}
