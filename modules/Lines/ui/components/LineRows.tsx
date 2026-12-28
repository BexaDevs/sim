import { Link } from '@inertiajs/react';
import { Badge, StatusBadge, Table } from '../../../../resources/js/components/ui';
import { useT } from '../../../../resources/js/lib/i18n';
import type { AdminLine } from './types';

/** Shared line table for the lines list and the customer page. */
export function LineRows({ lines, showUser = true }: { lines: AdminLine[]; showUser?: boolean }) {
    const { t, date } = useT();
    return (
        <Table
            head={[t('lines.label'), ...(showUser ? [t('lines.customer')] : []), t('lines.status'), t('lines.expires'), t('lines.sender'), t('lines.last_seen')]}
            empty={lines.length === 0 && t('admin.empty')}
        >
            {lines.map((l) => (
                <tr key={l.id}>
                    <td className="px-3 py-2">
                        <Link href={`/admin/lines/${l.id}`} className="font-medium underline">
                            {l.label}
                        </Link>
                        {l.phone_number && l.phone_number !== l.label && (
                            <span className="ms-2 text-slate-500" dir="ltr">
                                {l.phone_number}
                            </span>
                        )}
                        {l.carrier && <span className="ms-2 text-slate-500">{l.carrier}</span>}
                        {l.detached && (
                            <span className="ms-2">
                                <Badge tone="red">{t('lines.sim_missing')}</Badge>
                            </span>
                        )}
                    </td>
                    {showUser && (
                        <td className="px-3 py-2">
                            {l.user && (
                                <Link href={`/admin/customers/${l.user.id}`} className="underline">
                                    {l.user.email}
                                </Link>
                            )}
                        </td>
                    )}
                    <td className="px-3 py-2">
                        <StatusBadge status={l.status} label={t(`status.${l.status}`)} />
                    </td>
                    <td className="px-3 py-2">{date(l.expires_at)}</td>
                    <td className="px-3 py-2">
                        <Badge tone={!l.linked ? 'amber' : l.online ? 'green' : 'red'}>{!l.linked ? t('lines.not_linked') : l.online ? t('lines.online') : t('lines.offline')}</Badge>
                        <span className="ms-2 text-slate-500">{l.sender_name}</span>
                    </td>
                    <td className="px-3 py-2">{date(l.last_seen_at, true)}</td>
                </tr>
            ))}
        </Table>
    );
}
