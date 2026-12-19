import { Link } from '@inertiajs/react';
import { useT } from '../../../../resources/js/lib/i18n';
import type { LineDTO } from '../../../../resources/js/receiver/types';

export function lineName(line: LineDTO): string {
    return line.label || line.carrier || `SIM ${line.slot_index + 1}`;
}

export function daysLeft(line: LineDTO): number | null {
    return line.expires_at ? Math.ceil((new Date(line.expires_at).getTime() - Date.now()) / 86_400_000) : null;
}

export default function LineCard({ line }: { line: LineDTO }) {
    const { t, date } = useT();
    const left = daysLeft(line);
    return (
        <Link href={`/app/lines/${line.id}`} className="block rounded-2xl bg-white p-4 shadow-sm transition hover:shadow">
            <div className="flex items-center justify-between gap-3">
                <div className="flex items-center gap-2">
                    <span className={`h-2.5 w-2.5 rounded-full ${line.online ? 'bg-emerald-500' : 'bg-slate-300'}`} title={t(line.online ? 'app.online' : 'app.offline')} />
                    <span className="font-semibold">{lineName(line)}</span>
                    {line.carrier && line.label && <span className="text-sm text-slate-500">{line.carrier}</span>}
                </div>
                <span className={`text-xs ${line.status === 'active' ? 'text-emerald-700' : 'text-red-600'}`}>{t(`app.status.${line.status}`)}</span>
            </div>
            <div className={`mt-2 text-sm ${left !== null && left <= 3 ? 'text-red-600' : 'text-slate-500'}`}>
                {line.expires_at ? t('app.expires', { date: date(line.expires_at) }) : t('app.no_expiry')}
                {!line.online && <span className="ms-2 text-slate-400">· {t('app.phone_offline')}</span>}
            </div>
        </Link>
    );
}
