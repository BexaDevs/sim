import type { ReactNode } from "react";

/** Simplified phone drawings for illustrated guides: a pulsing dot marks where to tap. */

export function Phone({ children }: { children: ReactNode }) {
    return (
        <div
            className="mx-auto w-40 shrink-0 rounded-[26px] border-[5px] border-neutral-800 bg-[#f2f2f7] p-2 shadow-lg"
            aria-hidden
        >
            <div className="mx-auto mb-2 h-1.5 w-10 rounded-full bg-neutral-800" />
            <div className="flex h-60 flex-col gap-1.5 overflow-hidden text-[9px] leading-tight text-neutral-800">
                {children}
            </div>
        </div>
    );
}

export function Row({
    children,
    tap,
    muted,
}: {
    children: ReactNode;
    tap?: boolean;
    muted?: boolean;
}) {
    return (
        <div
            className={`relative flex items-center justify-between gap-1 rounded-lg bg-white px-2 py-1.5 ${tap ? "ring-2 ring-[#007aff]" : ""} ${muted ? "opacity-50" : ""}`}
        >
            {children}
            {tap && <Dot />}
        </div>
    );
}

export function Dot() {
    return (
        <span className="absolute -end-1.5 -top-1.5 flex h-3.5 w-3.5">
            <span className="absolute inline-flex h-full w-full animate-ping rounded-full bg-[#007aff] opacity-60" />
            <span className="relative inline-flex h-3.5 w-3.5 rounded-full border-2 border-white bg-[#007aff]" />
        </span>
    );
}

export function Toggle({ on }: { on: boolean }) {
    return (
        <span
            className={`inline-flex h-3.5 w-6 items-center rounded-full p-0.5 ${on ? "justify-end bg-[#34c759]" : "justify-start bg-neutral-300"}`}
        >
            <span className="h-2.5 w-2.5 rounded-full bg-white shadow" />
        </span>
    );
}

export function Step({
    n,
    title,
    text,
    children,
}: {
    n: number;
    title: string;
    text: string;
    children: ReactNode;
}) {
    return (
        <li className="flex flex-col items-center gap-3 rounded-2xl bg-white p-4 sm:flex-row sm:items-start">
            {children}
            <div className="space-y-1 text-center sm:text-start">
                <span className="inline-flex h-6 w-6 items-center justify-center rounded-full bg-[#007aff] text-xs font-bold text-white">
                    {n}
                </span>
                <h3 className="font-semibold">{title}</h3>
                <p className="text-sm text-neutral-600">{text}</p>
            </div>
        </li>
    );
}
