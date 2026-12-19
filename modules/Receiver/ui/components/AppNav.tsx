import { Link } from '@inertiajs/react';
import { useT } from '../../../../resources/js/lib/i18n';

/** Receiver navigation: lines, add a SIM phone, settings. */
export default function AppNav({ current }: { current: 'home' | 'pair' | 'settings' | null }) {
    const { t } = useT();
    const item = (href: string, key: typeof current, label: string) => (
        <Link href={href} className={`rounded-full px-3 py-1.5 text-sm ${current === key ? 'bg-slate-900 text-white' : 'text-slate-600 hover:bg-slate-200'}`}>
            {label}
        </Link>
    );
    return (
        <nav className="mb-4 flex gap-2">
            {item('/app', 'home', t('app.nav.lines'))}
            {item('/app/pair', 'pair', t('app.nav.pair'))}
            {item('/app/settings', 'settings', t('app.nav.settings'))}
        </nav>
    );
}
