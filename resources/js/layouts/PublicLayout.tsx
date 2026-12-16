import type { ReactNode } from 'react';
import { useT, withLang } from '../lib/i18n';

/** Minimal shell for login/register and the receiver page. */
export default function PublicLayout({ children }: { children: ReactNode }) {
    const { dir, languages, locale } = useT();
    return (
        <div dir={dir} className="min-h-screen">
            <header className="flex items-center justify-between px-5 py-4">
                <span className="text-lg font-bold">SimPing</span>
                <div className="flex gap-3 text-sm">
                    {Object.entries(languages)
                        .filter(([code]) => code !== locale)
                        .map(([code, name]) => (
                            <a key={code} href={withLang(code)} className="text-slate-600 hover:underline">
                                {name}
                            </a>
                        ))}
                </div>
            </header>
            <main className="mx-auto max-w-lg px-5 pb-10">{children}</main>
        </div>
    );
}
