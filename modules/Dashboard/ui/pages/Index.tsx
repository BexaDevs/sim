import { Head } from '@inertiajs/react';
import { Stat } from '../../../../resources/js/components/ui';
import { useT } from '../../../../resources/js/lib/i18n';
import { IconTile } from '../../../../resources/js/components/AdminIcons';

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
            <section className="space-y-2">
                <h2 className="px-1 text-[13px] font-semibold uppercase tracking-wide text-ios-label">{t('settings.service')}</h2>
                <div className="grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-4">
                    <Stat icon={<IconTile href="/admin/customers" />} label={t('dash.customers')} value={number(stats.customers)} />
                    <Stat icon={<IconTile href="/admin/lines" />} label={t('dash.active_lines')} value={number(stats.active_lines)} tone="green" />
                    <Stat icon={<IconTile href="expired" color="#8e8e93" />} label={t('dash.expired_lines')} value={number(stats.expired_lines)} />
                    <Stat icon={<IconTile href="offline" color={stats.offline_senders ? '#ff3b30' : '#8e8e93'} />} label={t('dash.offline_senders')} value={number(stats.offline_senders)} tone={stats.offline_senders ? 'red' : undefined} />
                </div>
            </section>
            <section className="space-y-2">
                <h2 className="px-1 text-[13px] font-semibold uppercase tracking-wide text-ios-label">{t('dash.activity')}</h2>
                <div className="grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-4">
                    <Stat icon={<IconTile href="message" color="#007aff" />} label={t('dash.events_24h')} value={number(stats.events_24h)} />
                    <Stat icon={<IconTile href="bell" color={stats.push_failed_24h ? '#ff3b30' : '#ff9500'} />} label={t('dash.push_failed_24h')} value={number(stats.push_failed_24h)} tone={stats.push_failed_24h ? 'red' : undefined} />
                    <Stat icon={<IconTile href="clock" color="#5856d6" />} label={t('dash.push_latency')} value={stats.push_latency_ms == null ? '—' : `${number(stats.push_latency_ms)} ms`} />
                    <Stat icon={<IconTile href="/admin/billing/payments" color={stats.payments_in_review ? '#ff3b30' : undefined} />} label={t('dash.payments_review')} value={number(stats.payments_in_review)} tone={stats.payments_in_review ? 'red' : undefined} />
                </div>
            </section>
        </>
    );
}
