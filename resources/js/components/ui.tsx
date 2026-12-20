import type React from "react";
import type {
    ButtonHTMLAttributes,
    InputHTMLAttributes,
    ReactNode,
} from "react";

/** Shared UI kit in an iOS-like style: grouped white cards on grey, blue accent, soft pills (RTL-aware). */

export function Card({
    title,
    actions,
    children,
}: {
    title?: ReactNode;
    actions?: ReactNode;
    children: ReactNode;
}) {
    return (
        <section>
            {(title || actions) && (
                <header className="mb-2 flex items-end justify-between gap-3 px-1">
                    <h2 className="text-[13px] font-semibold uppercase tracking-wide text-ios-label">
                        {title}
                    </h2>
                    <div className="flex items-center gap-2">{actions}</div>
                </header>
            )}
            <div className="rounded-[14px] bg-white p-4 shadow-[0_1px_2px_rgb(0_0_0/0.04)] sm:p-5">
                {children}
            </div>
        </section>
    );
}

export function Button({
    variant = "primary",
    className = "",
    ...props
}: ButtonHTMLAttributes<HTMLButtonElement> & {
    variant?: "primary" | "ghost" | "danger";
}) {
    const styles = {
        primary: "bg-accent text-white hover:bg-accent-dark",
        ghost: "bg-accent/10 text-accent hover:bg-accent/15",
        danger: "bg-ios-red/10 text-ios-red hover:bg-ios-red/15",
    }[variant];
    return (
        <button
            className={`inline-flex items-center justify-center gap-2 rounded-xl px-4 py-2 text-[15px] font-semibold transition active:scale-[0.97] active:opacity-80 disabled:opacity-40 ${styles} ${className}`}
            {...props}
        />
    );
}

export function Field({
    label,
    error,
    children,
}: {
    label: string;
    error?: string;
    children: ReactNode;
}) {
    return (
        <label className="block space-y-1.5">
            <span className="px-1 text-[13px] text-ios-label">{label}</span>
            {children}
            {error && (
                <span className="block px-1 text-sm text-ios-red">{error}</span>
            )}
        </label>
    );
}

export function Input(props: InputHTMLAttributes<HTMLInputElement>) {
    return (
        <input
            className="w-full rounded-[10px] bg-ios-bg px-3 py-2.5 text-[15px] outline-none transition placeholder:text-ios-label focus:bg-white focus:ring-2 focus:ring-accent/40"
            {...props}
        />
    );
}

export function Badge({
    tone = "slate",
    children,
}: {
    tone?: "slate" | "green" | "red" | "amber";
    children: ReactNode;
}) {
    const styles = {
        slate: "bg-ios-bg text-neutral-600",
        green: "bg-ios-green/15 text-[#1e7d36]",
        red: "bg-ios-red/12 text-[#c4271d]",
        amber: "bg-ios-orange/15 text-[#a35f00]",
    }[tone];
    return (
        <span
            className={`inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold ${styles}`}
        >
            {children}
        </span>
    );
}

export function Table({
    head,
    children,
    empty,
}: {
    head: ReactNode[];
    children: ReactNode;
    empty?: string | false;
}) {
    return (
        <div className="-mx-4 overflow-x-auto sm:-mx-5">
            <table className="w-full text-[14px]">
                <thead>
                    <tr className="text-ios-label">
                        {head.map((h, i) => (
                            <th
                                key={i}
                                className="px-4 pb-2 text-start text-[12px] font-medium sm:px-5"
                            >
                                {h}
                            </th>
                        ))}
                    </tr>
                </thead>
                <tbody className="divide-y divide-ios-sep border-t border-ios-sep [&_td:first-child]:ps-4 sm:[&_td:first-child]:ps-5 [&_td:last-child]:pe-4 sm:[&_td:last-child]:pe-5">
                    {children}
                </tbody>
            </table>
            {empty && (
                <p className="py-8 text-center text-ios-label">{empty}</p>
            )}
        </div>
    );
}

export function Stat({
    label,
    value,
    tone,
    icon,
}: {
    label: string;
    value: ReactNode;
    tone?: "red" | "green";
    /** Optional icon tile shown beside the label (iOS widget style). */
    icon?: ReactNode;
}) {
    const color =
        tone === "red"
            ? "text-ios-red"
            : tone === "green"
              ? "text-ios-green"
              : "text-neutral-900";
    return (
        <div className="rounded-[18px] bg-white p-4 shadow-[0_1px_3px_rgb(0_0_0/0.05),0_8px_24px_-12px_rgb(0_0_0/0.08)]">
            <div className="flex items-center gap-2">
                {icon}
                <p className="text-[13px] font-medium text-ios-label">{label}</p>
            </div>
            <p className={`mt-3 text-[30px] font-bold leading-none tracking-tight ${color}`}>
                {value}
            </p>
        </div>
    );
}

export type Paginated<T> = {
    data: T[];
    links: { url: string | null; label: string; active: boolean }[];
    total: number;
};

export function Pagination({ links }: { links: Paginated<unknown>["links"] }) {
    if (links.length <= 3) return null;
    return (
        <nav className="mt-4 flex flex-wrap gap-1">
            {links.map((l, i) =>
                l.url ? (
                    <a
                        key={i}
                        href={l.url}
                        className={`rounded-lg px-3 py-1 text-sm ${l.active ? "bg-accent text-white" : "bg-white hover:bg-ios-bg"}`}
                        dangerouslySetInnerHTML={{ __html: l.label }}
                    />
                ) : (
                    <span
                        key={i}
                        className="rounded-lg px-3 py-1 text-sm text-ios-label"
                        dangerouslySetInnerHTML={{ __html: l.label }}
                    />
                ),
            )}
        </nav>
    );
}

export function Select(props: React.SelectHTMLAttributes<HTMLSelectElement>) {
    return (
        <select
            className="rounded-[10px] bg-ios-bg px-3 py-2.5 text-[15px] outline-none focus:ring-2 focus:ring-accent/40"
            {...props}
        />
    );
}

const toneOf: Record<string, "green" | "red" | "amber" | "slate"> = {
    active: "green",
    paid: "green",
    matched: "green",
    resolved: "green",
    expired: "red",
    suspended: "amber",
    review: "amber",
    pending: "slate",
};

export function StatusBadge({
    status,
    label,
}: {
    status: string;
    label: string;
}) {
    return <Badge tone={toneOf[status] ?? "slate"}>{label}</Badge>;
}
