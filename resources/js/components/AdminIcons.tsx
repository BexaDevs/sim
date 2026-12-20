import type { ReactNode } from "react";

/** Line icons for the admin sections (SF-Symbols-like, 24px grid, stroke follows currentColor). */
const PATHS: Record<string, ReactNode> = {
    "/admin": (
        <>
            <rect x="3.5" y="3.5" width="7" height="7" rx="2" />
            <rect x="13.5" y="3.5" width="7" height="7" rx="2" />
            <rect x="3.5" y="13.5" width="7" height="7" rx="2" />
            <rect x="13.5" y="13.5" width="7" height="7" rx="2" />
        </>
    ),
    "/admin/lines": (
        <>
            <rect x="6.5" y="2.5" width="11" height="19" rx="2.5" />
            <path d="M10.5 18.5h3" />
        </>
    ),
    "/admin/customers": (
        <>
            <circle cx="12" cy="8" r="3.5" />
            <path d="M5 20c.8-3.6 3.6-5.5 7-5.5s6.2 1.9 7 5.5" />
        </>
    ),
    "/admin/billing/vouchers": (
        <>
            <path d="M3.5 8.5a2 2 0 0 1 2-2h13a2 2 0 0 1 2 2v1.5a2 2 0 0 0 0 4v1.5a2 2 0 0 1-2 2h-13a2 2 0 0 1-2-2V14a2 2 0 0 0 0-4z" />
            <path d="M14.5 6.5v11" strokeDasharray="2 2" />
        </>
    ),
    "/admin/billing/payments": (
        <>
            <rect x="2.5" y="5.5" width="19" height="13" rx="2.5" />
            <path d="M2.5 10h19M6.5 15h4" />
        </>
    ),
    "/admin/settings": (
        <>
            <circle cx="12" cy="12" r="3" />
            <path d="M12 2.8v2.4M12 18.8v2.4M2.8 12h2.4M18.8 12h2.4M5.5 5.5l1.7 1.7M16.8 16.8l1.7 1.7M5.5 18.5l1.7-1.7M16.8 7.2l1.7-1.7" />
        </>
    ),
    message: <path d="M4 5.5h16a1.5 1.5 0 0 1 1.5 1.5v9a1.5 1.5 0 0 1-1.5 1.5H9l-4.5 3.5V17.5H4A1.5 1.5 0 0 1 2.5 16V7A1.5 1.5 0 0 1 4 5.5z" />,
    bell: (
        <>
            <path d="M6 16.5V11a6 6 0 0 1 12 0v5.5l1.5 1.5h-15z" />
            <path d="M10 20.5a2 2 0 0 0 4 0" />
        </>
    ),
    clock: (
        <>
            <circle cx="12" cy="12" r="8.5" />
            <path d="M12 7.5V12l3 2" />
        </>
    ),
    offline: (
        <>
            <path d="M2.5 9a14 14 0 0 1 19 0M5.5 12.5a9.5 9.5 0 0 1 13 0M9 16a4.5 4.5 0 0 1 6 0" />
            <path d="M3.5 3.5l17 17" />
        </>
    ),
    expired: (
        <>
            <rect x="6.5" y="2.5" width="11" height="19" rx="2.5" />
            <path d="M10 10l4 4M14 10l-4 4" />
        </>
    ),
};

/** iOS settings-style tile colours per section. */
export const TILE_COLOR: Record<string, string> = {
    "/admin": "#007aff",
    "/admin/lines": "#34c759",
    "/admin/customers": "#ff9500",
    "/admin/billing/vouchers": "#af52de",
    "/admin/billing/payments": "#30b0c7",
    "/admin/settings": "#8e8e93",
};

export function AdminIcon({ href, className = "h-[18px] w-[18px]" }: { href: string; className?: string }) {
    return (
        <svg viewBox="0 0 24 24" className={className} fill="none" stroke="currentColor" strokeWidth="1.8" strokeLinecap="round" strokeLinejoin="round" aria-hidden>
            {PATHS[href] ?? <circle cx="12" cy="12" r="4" />}
        </svg>
    );
}

/** Rounded coloured square holding a white icon, like the iPhone Settings app. */
export function IconTile({ href, color, size = "h-7 w-7" }: { href: string; color?: string; size?: string }) {
    return (
        <span className={`flex ${size} shrink-0 items-center justify-center rounded-[8px] text-white shadow-sm`} style={{ backgroundColor: color ?? TILE_COLOR[href] ?? "#8e8e93" }}>
            <AdminIcon href={href} />
        </span>
    );
}
