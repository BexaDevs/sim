import { Link, router, usePage } from "@inertiajs/react";
import type { ReactNode } from "react";
import { useT, withLang } from "../lib/i18n";
import type { SharedProps } from "../lib/types";

/** Colored rounded-square icon per admin section, in the style of a settings app. */
const TILE: Record<string, [string, string]> = {
    "/admin": ["▦", "bg-[#007aff]"],
    "/admin/lines": ["▮", "bg-[#34c759]"],
    "/admin/customers": ["●", "bg-[#ff9500]"],
    "/admin/billing/vouchers": ["✦", "bg-[#af52de]"],
    "/admin/billing/payments": ["$", "bg-[#30b0c7]"],
    "/admin/settings": ["⚙", "bg-[#8e8e93]"],
};

/** Admin shell: light sidebar with icon tiles, translucent top bar, flash banners. */
export default function AdminLayout({ children }: { children: ReactNode }) {
    const { nav, auth, flash } = usePage<SharedProps>().props as SharedProps;
    const page = usePage();
    const { t, L, dir, languages, locale } = useT();
    const current = nav
        .filter(
            (i) =>
                page.url === i.href ||
                (i.href !== "/admin" && page.url.startsWith(i.href)),
        )
        .sort((a, b) => b.href.length - a.href.length)[0];

    return (
        <div dir={dir} className="min-h-screen md:flex">
            <aside className="border-ios-sep bg-white/70 md:sticky md:top-0 md:h-screen md:w-64 md:shrink-0 md:border-e">
                <div className="flex items-center gap-2 px-5 pb-2 pt-5">
                    <span className="flex h-8 w-8 items-center justify-center rounded-[9px] bg-gradient-to-br from-[#34c759] to-[#0a9d3c] text-sm font-bold text-white shadow-sm">
                        S
                    </span>
                    <span className="text-[20px] font-bold tracking-tight">
                        SimPing
                    </span>
                </div>
                <nav className="flex gap-1 overflow-x-auto px-3 pb-3 md:mt-3 md:flex-col">
                    {nav.map((item) => {
                        const active = current?.href === item.href;
                        const [glyph, color] = TILE[item.href] ?? [
                            "•",
                            "bg-[#8e8e93]",
                        ];
                        return (
                            <Link
                                key={item.id}
                                href={item.href}
                                className={`flex items-center gap-3 whitespace-nowrap rounded-[10px] px-2.5 py-2 text-[15px] transition ${active ? "bg-accent text-white" : "text-neutral-900 hover:bg-black/5"}`}
                            >
                                <span
                                    className={`flex h-7 w-7 shrink-0 items-center justify-center rounded-[7px] text-[13px] text-white ${color} ${active ? "ring-2 ring-white/40" : ""}`}
                                >
                                    {glyph}
                                </span>
                                {L(item.label)}
                            </Link>
                        );
                    })}
                </nav>
            </aside>
            <div className="min-w-0 flex-1">
                <header className="glass sticky top-0 z-10 flex items-center justify-between gap-3 border-b border-ios-sep px-5 py-3">
                    <h1 className="truncate text-[17px] font-semibold">
                        {current ? L(current.label) : t("admin.title")}
                    </h1>
                    <div className="flex items-center gap-4 text-[15px]">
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
                        <span className="hidden text-ios-label sm:inline">
                            {auth?.user.name}
                        </span>
                        <button
                            onClick={() => router.post("/logout")}
                            className="text-ios-red"
                        >
                            {t("auth.logout")}
                        </button>
                    </div>
                </header>
                <main className="mx-auto max-w-6xl space-y-6 p-4 sm:p-6">
                    {flash.success && (
                        <div className="rounded-[14px] bg-ios-green/12 px-4 py-3 text-[15px] text-[#1e7d36]">
                            ✓ {flash.success}
                        </div>
                    )}
                    {flash.error && (
                        <div className="rounded-[14px] bg-ios-red/10 px-4 py-3 text-[15px] text-[#c4271d]">
                            {flash.error}
                        </div>
                    )}
                    {children}
                </main>
            </div>
        </div>
    );
}
