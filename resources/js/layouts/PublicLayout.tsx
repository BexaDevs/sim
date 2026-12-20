import { usePage } from "@inertiajs/react";
import type { ReactNode } from "react";
import type { SharedProps } from "../lib/types";
import Logo from "../components/Logo";
import { useT, withLang } from "../lib/i18n";

/** Minimal shell for login/register and the receiver app: translucent bar, centered phone-width column. */
export default function PublicLayout({ children }: { children: ReactNode }) {
    const { dir, languages, locale } = useT();
    const bar = usePage<SharedProps>().props.theme?.sidebar ?? "#0f172a";
    return (
        <div dir={dir} className="min-h-screen">
            <header className="sticky top-0 z-10 flex items-center justify-between px-5 pb-2.5 pt-[max(0.625rem,env(safe-area-inset-top))] text-white shadow-[0_1px_0_rgb(0_0_0/0.2)]" style={{ backgroundColor: bar }}>
                <span className="flex items-center gap-2 text-[17px] font-semibold">
                    <Logo className="h-7 w-7 ring-1 ring-white/15" />
                    SimPing
                </span>
                <div className="flex gap-3 text-[15px]">
                    {Object.entries(languages)
                        .filter(([code]) => code !== locale)
                        .map(([code, name]) => (
                            <a
                                key={code}
                                href={withLang(code)}
                                className="text-sky-300"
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
