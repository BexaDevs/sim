import { Head, Link } from "@inertiajs/react";
import { useEffect } from "react";
import { useT } from "../../../../resources/js/lib/i18n";
import { saveLines } from "../../../../resources/js/receiver/store";
import type { LineDTO } from "../../../../resources/js/receiver/types";
import AppNav from "../components/AppNav";
import LineCard from "../components/LineCard";
import SetupGate from "../components/SetupGate";

export default function Home({ lines }: { lines: LineDTO[] }) {
    const { t } = useT();
    // The service worker names notifications after the line, so it needs the lines too.
    useEffect(() => {
        void saveLines(lines).catch(() => null);
    }, [lines]);

    return (
        <SetupGate>
            <Head title={t("app.nav.lines")} />
            <AppNav current="home" title={t("app.nav.lines")} />
            {lines.length === 0 ? (
                <div className="rounded-[14px] bg-white p-6 text-center">
                    <p className="mb-4 text-slate-600">{t("app.empty")}</p>
                    <Link
                        href="/app/pair"
                        className="inline-block rounded-xl bg-accent px-5 py-3 font-semibold text-white"
                    >
                        {t("app.add_phone")}
                    </Link>
                </div>
            ) : (
                <div className="divide-y divide-ios-sep overflow-hidden rounded-[14px] bg-white">
                    {lines.map((line) => (
                        <LineCard key={line.id} line={line} />
                    ))}
                </div>
            )}
            <Link
                href="/app/guide"
                className="mt-4 flex min-h-12 items-center justify-between rounded-[14px] bg-white px-4 text-[15px]"
            >
                <span className="flex items-center gap-3">
                    <span className="flex h-7 w-7 items-center justify-center rounded-[8px] bg-[#0f172a] text-[13px] text-white">?</span>
                    {t("guide.link")}
                </span>
                <span className="text-ios-label rtl:rotate-180">›</span>
            </Link>
        </SetupGate>
    );
}
