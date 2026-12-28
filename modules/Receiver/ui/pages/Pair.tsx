import { Head } from "@inertiajs/react";
import { useT } from "../../../../resources/js/lib/i18n";
import AppNav from "../components/AppNav";
import PairingQr from "../components/PairingQr";
import PlayProtectGuide from "../components/PlayProtectGuide";
import SetupGate from "../components/SetupGate";

export default function Pair({
    appUrl,
    apkUrl,
}: {
    appUrl: string;
    apkUrl: string | null;
}) {
    const { t } = useT();
    return (
        <SetupGate>
            <Head title={t("app.nav.pair")} />
            <AppNav current="pair" title={t("pair.title")} />
            <div className="space-y-4">
                <ol className="divide-y divide-ios-sep overflow-hidden rounded-[14px] bg-white">
                    {[t("pair.step1"), t("pair.step2"), t("pair.step3")].map(
                        (text, i) => (
                            <li
                                key={i}
                                className="flex gap-3 px-4 py-3 text-[15px]"
                            >
                                <span className="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-accent text-xs font-bold text-white">
                                    {i + 1}
                                </span>
                                <div className="space-y-2">
                                    <p>{text}</p>
                                    {i === 0 && apkUrl && (
                                        <a
                                            href={apkUrl}
                                            className="inline-flex items-center gap-2 rounded-xl bg-accent px-4 py-2 text-[15px] font-semibold text-white active:opacity-80"
                                        >
                                            ⬇ {t("pair.download")}
                                        </a>
                                    )}
                                </div>
                            </li>
                        ),
                    )}
                </ol>
                <PlayProtectGuide />
                <div className="rounded-[14px] bg-white p-5">
                    <PairingQr endpoint="/app/api/pairing-codes" appUrl={appUrl} />
                </div>
            </div>
        </SetupGate>
    );
}
