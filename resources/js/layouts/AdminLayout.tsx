import { Link, router, usePage } from '@inertiajs/react';
import type { ReactNode } from 'react';
import { useT, withLang } from '../lib/i18n';
import type { SharedProps } from '../lib/types';

/** Admin shell: sidebar of module nav entries (from the server), top bar, flash messages. */
export default function AdminLayout({ children }: { children: ReactNode }) {
    const { nav, auth, flash, url } = usePage<SharedProps & { url?: string }>().props as SharedProps & { url?: string };
    const page = usePage();
    const { t, L, dir, languages, locale } = useT();

    return (
        <div dir={dir} className="min-h-screen md:flex">
            <aside className="border-slate-200 bg-slate-900 text-slate-100 md:min-h-screen md:w-60 md:shrink-0">
                <div className="px-5 py-4 text-lg font-bold">SimPing</div>
                <nav className="flex gap-1 overflow-x-auto px-2 pb-3 md:flex-col">
                    {nav.map((item) => {
                        const active = page.url === item.href || (item.href !== '/admin' && page.url.startsWith(item.href));
                        return (
                            <Link key={item.id} href={item.href} className={`whitespace-nowrap rounded-lg px-3 py-2 text-sm ${active ? 'bg-white/15 font-semibold' : 'hover:bg-white/10'}`}>
                                {L(item.label)}
                            </Link>
                        );
                    })}
                </nav>
            </aside>
            <div className="flex-1">
                <header className="flex items-center justify-between gap-3 border-b border-slate-200 bg-white px-5 py-3">
                    <span className="text-sm text-slate-500">{t('admin.title')}</span>
                    <div className="flex items-center gap-3 text-sm">
                        {Object.entries(languages)
                            .filter(([code]) => code !== locale)
                            .map(([code, name]) => (
                                <a key={code} href={withLang(code)} className="text-slate-600 hover:underline">
                                    {name}
                                </a>
                            ))}
                        <span className="text-slate-700">{auth?.user.name}</span>
                        <button onClick={() => router.post('/logout')} className="text-rose-600 hover:underline">
                            {t('auth.logout')}
                        </button>
                    </div>
                </header>
                <main className="space-y-5 p-5">
                    {flash.success && <div className="rounded-xl bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{flash.success}</div>}
                    {flash.error && <div className="rounded-xl bg-rose-50 px-4 py-3 text-sm text-rose-800">{flash.error}</div>}
                    {children}
                </main>
            </div>
        </div>
    );
}
