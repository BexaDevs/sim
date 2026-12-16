import { Head } from '@inertiajs/react';
import { Card } from '../../../../resources/js/components/ui';
import { useT } from '../../../../resources/js/lib/i18n';

/** Admin home. Task 9 replaces this with the real counts. */
export default function Index() {
    const { t } = useT();
    return (
        <>
            <Head title={t('admin.title')} />
            <Card title={t('admin.title')}>SimPing</Card>
        </>
    );
}
