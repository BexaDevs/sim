import { Head, Link, router } from '@inertiajs/react';
import { Card, Input, Pagination, Table, type Paginated } from '../../../../resources/js/components/ui';
import { useT } from '../../../../resources/js/lib/i18n';

type Customer = { id: number; name: string; email: string; lines_count: number; created_at: string | null };

export default function Customers({ customers, filters }: { customers: Paginated<Customer>; filters: { q: string } }) {
    const { t, date } = useT();
    return (
        <>
            <Head title={t('customers.title')} />
            <Card
                title={`${t('customers.title')} (${customers.total})`}
                actions={<Input placeholder={t('admin.search')} defaultValue={filters.q} onKeyDown={(e) => e.key === 'Enter' && router.get('/admin/customers', { q: e.currentTarget.value }, { replace: true })} />}
            >
                <Table head={[t('auth.name'), t('auth.email'), t('customers.lines'), t('customers.joined')]} empty={customers.data.length === 0 && t('admin.empty')}>
                    {customers.data.map((c) => (
                        <tr key={c.id}>
                            <td className="px-3 py-2">
                                <Link href={`/admin/customers/${c.id}`} className="font-medium underline">
                                    {c.name}
                                </Link>
                            </td>
                            <td className="px-3 py-2">{c.email}</td>
                            <td className="px-3 py-2">{c.lines_count}</td>
                            <td className="px-3 py-2">{date(c.created_at)}</td>
                        </tr>
                    ))}
                </Table>
                <Pagination links={customers.links} />
            </Card>
        </>
    );
}
