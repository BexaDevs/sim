import { Link, router, usePage } from "@inertiajs/react";
import type { ReactNode } from "react";
import { useT, withLang } from "../lib/i18n";
import type { SharedProps } from "../lib/types";
import Logo from "../components/Logo";
import { IconTile } from "../components/AdminIcons";

/** Admin shell: dark sidebar (colour set in Settings) with the app icon and icon tiles, translucent top bar, flash banners. */
export default function AdminLayout({ children }: { children: ReactNode }) {
    const { nav, auth, flash, theme } = usePage<SharedProps>().props as SharedProps;
    const page = usePage();
    const { t, L, dir, languages, locale } = useT();
    const sidebar = theme?.sidebar ?? "#0f172a";
    const current = nav
        .filter(
            (i) =>
                page.url === i.href ||
                (i.href !== "/admin" && page.url.startsWith(i.href)),
        )
        .sort((a, b) => b.href.length - a.href.length)[0];

    return (
        <div dir={dir} className="min-h-screen md:flex">
            <aside
                className="relative text-slate-200 md:sticky md:top-0 md:h-screen md:w-64 md:shrink-0"
                style={{ backgroundColor: sidebar }}
            >
                {/* soft top-light so any chosen colour gets the same depth */}
                <div className="pointer-events-none absolute inset-0 bg-gradient-to-b from-white/[0.07] to-black/20" />
                <div className="relative flex items-center gap-3 px-5 pb-2 pt-5">
                    <Logo className="h-9 w-9 ring-1 ring-white/15" />
                    <div className="leading-tight">
                        <div className="text-[18px] font-bold tracking-tight text-white">SimPing</div>
                        <div className="text-[12px] text-slate-400">{t("admin.title")}</div>
                    </div>
                </div>
                <nav className="relative flex gap-1 overflow-x-auto px-3 pb-3 md:mt-4 md:flex-col">
                    {nav.map((item) => {
                        const active = current?.href === item.href;
                        return (
                            <Link
                                key={item.id}
                                href={item.href}
                                aria-current={active ? "page" : undefined}
                                className={`flex min-h-11 items-center gap-3 whitespace-nowrap rounded-[11px] px-2.5 py-2 text-[15px] transition active:scale-[0.98] ${active ? "bg-white/[0.14] font-semibold text-white shadow-[inset_0_0_0_1px_rgb(255_255_255/0.08)]" : "text-slate-300 hover:bg-white/[0.07] hover:text-white"}`}
                            >
                                <IconTile href={item.href} />
                                {L(item.label)}
                            </Link>
                        );
                    })}
                </nav>
            </aside>
            <div className="min-w-0 flex-1">
                <header className="glass sticky top-0 z-10 flex items-center justify-between gap-3 border-b border-ios-sep px-5 py-3">
                    <h1 className="flex items-center gap-2 truncate text-[17px] font-semibold">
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
