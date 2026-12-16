import type React from 'react';
import type { ButtonHTMLAttributes, InputHTMLAttributes, ReactNode } from 'react';

/** Small shared UI kit in the tasharok.org admin style (Tailwind, RTL-aware via logical classes). */

export function Card({ title, actions, children }: { title?: ReactNode; actions?: ReactNode; children: ReactNode }) {
    return (
        <section className="rounded-2xl border border-slate-200 bg-white shadow-sm">
            {(title || actions) && (
                <header className="flex items-center justify-between gap-3 border-b border-slate-100 px-5 py-3">
                    <h2 className="text-base font-semibold">{title}</h2>
                    <div className="flex items-center gap-2">{actions}</div>
                </header>
            )}
            <div className="p-5">{children}</div>
        </section>
    );
}

export function Button({ variant = 'primary', className = '', ...props }: ButtonHTMLAttributes<HTMLButtonElement> & { variant?: 'primary' | 'ghost' | 'danger' }) {
    const styles = {
        primary: 'bg-slate-900 text-white hover:bg-slate-700',
        ghost: 'border border-slate-300 bg-white text-slate-800 hover:bg-slate-50',
        danger: 'bg-rose-600 text-white hover:bg-rose-500',
    }[variant];
    return <button className={`inline-flex items-center justify-center gap-2 rounded-xl px-4 py-2 text-sm font-medium transition disabled:opacity-50 ${styles} ${className}`} {...props} />;
}

export function Field({ label, error, children }: { label: string; error?: string; children: ReactNode }) {
    return (
        <label className="block space-y-1">
            <span className="text-sm font-medium text-slate-700">{label}</span>
            {children}
            {error && <span className="block text-sm text-rose-600">{error}</span>}
        </label>
    );
}

export function Input(props: InputHTMLAttributes<HTMLInputElement>) {
    return <input className="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm outline-none focus:border-slate-900 focus:ring-2 focus:ring-slate-200" {...props} />;
}

export function Badge({ tone = 'slate', children }: { tone?: 'slate' | 'green' | 'red' | 'amber'; children: ReactNode }) {
    const styles = { slate: 'bg-slate-100 text-slate-700', green: 'bg-emerald-100 text-emerald-800', red: 'bg-rose-100 text-rose-800', amber: 'bg-amber-100 text-amber-800' }[tone];
    return <span className={`inline-flex rounded-full px-2.5 py-0.5 text-xs font-medium ${styles}`}>{children}</span>;
}

export function Table({ head, children, empty }: { head: ReactNode[]; children: ReactNode; empty?: string | false }) {
    return (
        <div className="overflow-x-auto">
            <table className="w-full text-sm">
                <thead>
                    <tr className="border-b border-slate-200 text-start text-slate-500">
                        {head.map((h, i) => (
                            <th key={i} className="px-3 py-2 text-start font-medium">
                                {h}
                            </th>
                        ))}
                    </tr>
                </thead>
                <tbody className="divide-y divide-slate-100">{children}</tbody>
            </table>
            {empty && <p className="py-8 text-center text-slate-500">{empty}</p>}
        </div>
    );
}

export function Stat({ label, value, tone }: { label: string; value: ReactNode; tone?: 'red' | 'green' }) {
    const color = tone === 'red' ? 'text-rose-600' : tone === 'green' ? 'text-emerald-600' : 'text-slate-900';
    return (
        <div className="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <p className="text-sm text-slate-500">{label}</p>
            <p className={`mt-1 text-2xl font-semibold ${color}`}>{value}</p>
        </div>
    );
}

export type Paginated<T> = { data: T[]; links: { url: string | null; label: string; active: boolean }[]; total: number };

export function Pagination({ links }: { links: Paginated<unknown>['links'] }) {
    if (links.length <= 3) return null;
    return (
        <nav className="mt-4 flex flex-wrap gap-1">
            {links.map((l, i) =>
                l.url ? (
                    <a key={i} href={l.url} className={`rounded-lg px-3 py-1 text-sm ${l.active ? 'bg-slate-900 text-white' : 'border border-slate-200 hover:bg-slate-50'}`} dangerouslySetInnerHTML={{ __html: l.label }} />
                ) : (
                    <span key={i} className="rounded-lg px-3 py-1 text-sm text-slate-400" dangerouslySetInnerHTML={{ __html: l.label }} />
                ),
            )}
        </nav>
    );
}

export function Select(props: React.SelectHTMLAttributes<HTMLSelectElement>) {
    return <select className="rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm" {...props} />;
}

const toneOf: Record<string, 'green' | 'red' | 'amber' | 'slate'> = { active: 'green', paid: 'green', matched: 'green', resolved: 'green', expired: 'red', suspended: 'amber', review: 'amber', pending: 'slate' };

export function StatusBadge({ status, label }: { status: string; label: string }) {
    return <Badge tone={toneOf[status] ?? 'slate'}>{label}</Badge>;
}
