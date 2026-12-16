import { Head } from '@inertiajs/react';
import { Card } from '../../../../resources/js/components/ui';
import { useT } from '../../../../resources/js/lib/i18n';

/** Placeholder until Plan 2 builds the receiver PWA. */
export default function Home() {
    const { t } = useT();
    return (
        <>
            <Head title="SimPing" />
            <Card>{t('receiver.coming_soon')}</Card>
        </>
    );
}
