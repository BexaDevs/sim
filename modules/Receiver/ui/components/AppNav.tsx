import { Link } from "@inertiajs/react";
import type { ReactNode } from "react";
import { useT } from "../../../../resources/js/lib/i18n";

const Icon = {
    home: <path d="M4 7h16M4 12h16M4 17h10" strokeLinecap="round" />,
    pair: (
        <>
            <rect x="7" y="2.5" width="10" height="19" rx="2.5" />
            <path d="M12 8v6M9 11h6" strokeLinecap="round" />
        </>
    ),
    settings: (
        <>
            <circle cx="12" cy="12" r="3" />
            <path
                d="M12 2.5v3M12 18.5v3M21.5 12h-3M5.5 12h-3M18.7 5.3l-2.1 2.1M7.4 16.6l-2.1 2.1M18.7 18.7l-2.1-2.1M7.4 7.4 5.3 5.3"
                strokeLinecap="round"
            />
        </>
    ),
} satisfies Record<string, ReactNode>;

/** Receiver tab bar fixed at the bottom, like an iPhone app: lines, add a SIM phone, settings. */
export default function AppNav({
    current,
    title,
}: {
    current: "home" | "pair" | "settings" | null;
    title?: string;
}) {
    const { t } = useT();
    const tab = (href: string, key: keyof typeof Icon, label: string) => (
        <Link
            href={href}
            className={`flex flex-1 flex-col items-center gap-0.5 pt-1.5 text-[10px] font-medium ${current === key ? "text-accent" : "text-ios-label"}`}
        >
            <svg
                viewBox="0 0 24 24"
                className="h-6 w-6"
                fill="none"
                stroke="currentColor"
                strokeWidth={current === key ? 2.2 : 1.8}
            >
                {Icon[key]}
            </svg>
            {label}
        </Link>
    );
    return (
        <>
            {title && (
                <h1 className="mb-4 px-1 text-[30px] font-bold tracking-tight">
                    {title}
                </h1>
            )}
            <nav className="glass pb-safe fixed inset-x-0 bottom-0 z-20 flex border-t border-ios-sep">
                <div className="mx-auto flex w-full max-w-lg">
                    {tab("/app", "home", t("app.nav.lines"))}
                    {tab("/app/pair", "pair", t("app.nav.pair"))}
                    {tab("/app/settings", "settings", t("app.nav.settings"))}
                </div>
            </nav>
        </>
    );
}
