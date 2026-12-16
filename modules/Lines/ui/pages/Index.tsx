import { Head, router } from '@inertiajs/react';
import { Card, Input, Pagination, Select, type Paginated } from '../../../../resources/js/components/ui';
import { useT } from '../../../../resources/js/lib/i18n';
import { LineRows } from '../components/LineRows';
import type { AdminLine } from '../components/types';

type Filters = { status?: string; online?: string; q?: string };

export default function Index({ lines, filters }: { lines: Paginated<AdminLine>; filters: Filters }) {
    const { t } = useT();
    const apply = (next: Filters) => router.get('/admin/lines', { ...filters, ...next }, { preserveState: true, replace: true });

    return (
        <>
            <Head title={t('lines.title')} />
            <Card
                title={`${t('lines.title')} (${lines.total})`}
                actions={
                    <>
                        <Input placeholder={t('admin.search')} defaultValue={filters.q ?? ''} onKeyDown={(e) => e.key === 'Enter' && apply({ q: e.currentTarget.value })} />
                        <Select value={filters.status ?? ''} onChange={(e) => apply({ status: e.target.value || undefined })}>
                            <option value="">{t('lines.all_statuses')}</option>
                            {['active', 'expired', 'suspended'].map((s) => (
                                <option key={s} value={s}>
                                    {t(`status.${s}`)}
                                </option>
                            ))}
                        </Select>
                        <Select value={filters.online ?? ''} onChange={(e) => apply({ online: e.target.value || undefined })}>
                            <option value="">{t('lines.any_connection')}</option>
                            <option value="yes">{t('lines.online')}</option>
                            <option value="no">{t('lines.offline')}</option>
                        </Select>
                    </>
                }
            >
                <LineRows lines={lines.data} />
                <Pagination links={lines.links} />
            </Card>
        </>
    );
}
