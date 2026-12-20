import type { ReactNode } from "react";
import { useT, withLang } from "../lib/i18n";

/** Minimal shell for login/register and the receiver app: translucent bar, centered phone-width column. */
export default function PublicLayout({ children }: { children: ReactNode }) {
    const { dir, languages, locale } = useT();
    return (
        <div dir={dir} className="min-h-screen">
            <header className="glass sticky top-0 z-10 flex items-center justify-between border-b border-ios-sep px-5 pb-2.5 pt-[max(0.625rem,env(safe-area-inset-top))]">
                <span className="flex items-center gap-2 text-[17px] font-semibold">
                    <span className="flex h-7 w-7 items-center justify-center rounded-[8px] bg-gradient-to-br from-[#34c759] to-[#0a9d3c] text-xs font-bold text-white">
                        S
                    </span>
                    SimPing
                </span>
                <div className="flex gap-3 text-[15px]">
                    {Object.entries(languages)
                        .filter(([code]) => code !== locale)
                        .map(([code, name]) => (
                            <a
                                key={code}
                                href={withLang(code)}
                                className="text-accent"
                            >
                                {name}
                            </a>
                        ))}
                </div>
            </header>
            <main className="mx-auto max-w-lg px-4 pb-28 pt-4">{children}</main>
        </div>
    );
}
