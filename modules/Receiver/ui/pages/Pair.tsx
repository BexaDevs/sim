import { Head } from "@inertiajs/react";
import QRCode from "qrcode";
import { useEffect, useState } from "react";
import { Button } from "../../../../resources/js/components/ui";
import { useT } from "../../../../resources/js/lib/i18n";
import { apiFetch } from "../../../../resources/js/receiver/api";
import AppNav from "../components/AppNav";
import PlayProtectGuide from "../components/PlayProtectGuide";
import SetupGate from "../components/SetupGate";

type Code = { code: string; expires_at: string };

function secondsLeft(iso: string): number {
    return Math.max(
        0,
        Math.floor((new Date(iso).getTime() - Date.now()) / 1000),
    );
}

export default function Pair({
    appUrl,
    apkUrl,
}: {
    appUrl: string;
    apkUrl: string | null;
}) {
    const { t } = useT();
    const [code, setCode] = useState<Code | null>(null);
    const [qr, setQr] = useState<string | null>(null);
    const [left, setLeft] = useState(0);
    const [error, setError] = useState(false);

    async function newCode() {
        setError(false);
        try {
            const c = await apiFetch<Code>("/app/api/pairing-codes", {
                method: "POST",
            });
            setCode(c);
            setLeft(secondsLeft(c.expires_at));
            setQr(
                await QRCode.toDataURL(
                    `simping:pair?code=${encodeURIComponent(c.code)}&server=${encodeURIComponent(appUrl)}`,
                    { margin: 1, width: 240 },
                ),
            );
        } catch {
            setError(true);
        }
    }

    useEffect(() => {
        if (!code) return;
        const timer = setInterval(
            () => setLeft(secondsLeft(code.expires_at)),
            1000,
        );
        return () => clearInterval(timer);
    }, [code]);

    const expired = code !== null && left === 0;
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
                <div className="space-y-4 rounded-[14px] bg-white p-5">
                    {code && !expired ? (
                        <div className="space-y-3 text-center">
                            {qr && (
                                <img
                                    src={qr}
                                    alt="QR"
                                    className="mx-auto h-56 w-56"
                                />
                            )}
                            <div
                                dir="ltr"
                                className="font-mono text-4xl font-bold tracking-[0.3em]"
                            >
                                {code.code}
                            </div>
                            <p className="text-sm text-ios-label">
                                {t("pair.expires_in")}{" "}
                                <span dir="ltr" className="font-mono">
                                    {Math.floor(left / 60)}:
                                    {String(left % 60).padStart(2, "0")}
                                </span>
                            </p>
                        </div>
                    ) : (
                        <Button
                            onClick={newCode}
                            className="w-full py-3 text-base"
                        >
                            {expired ? t("pair.new_code") : t("pair.get_code")}
                        </Button>
                    )}
                    {error && (
                        <p className="text-sm text-ios-red">{t("app.error")}</p>
                    )}
                </div>
            </div>
        </SetupGate>
    );
}
