import QRCode from "qrcode";
import { useEffect, useState } from "react";
import { Button } from "../../../../resources/js/components/ui";
import { useT } from "../../../../resources/js/lib/i18n";
import { apiFetch } from "../../../../resources/js/receiver/api";

type Code = { code: string; expires_at: string };

function secondsLeft(iso: string): number {
    return Math.max(0, Math.floor((new Date(iso).getTime() - Date.now()) / 1000));
}

/** Button that fetches a one-time pairing code and shows it as QR, text and countdown (customer app and admin). */
export default function PairingQr({ endpoint, appUrl }: { endpoint: string; appUrl: string }) {
    const { t } = useT();
    const [code, setCode] = useState<Code | null>(null);
    const [qr, setQr] = useState<string | null>(null);
    const [left, setLeft] = useState(0);
    const [error, setError] = useState(false);

    async function newCode() {
        setError(false);
        try {
            const c = await apiFetch<Code>(endpoint, { method: "POST" });
            setCode(c);
            setLeft(secondsLeft(c.expires_at));
            setQr(await QRCode.toDataURL(`simping:pair?code=${encodeURIComponent(c.code)}&server=${encodeURIComponent(appUrl)}`, { margin: 1, width: 240 }));
        } catch {
            setError(true);
        }
    }

    useEffect(() => {
        if (!code) return;
        const timer = setInterval(() => setLeft(secondsLeft(code.expires_at)), 1000);
        return () => clearInterval(timer);
    }, [code]);

    const expired = code !== null && left === 0;
    return (
        <div className="space-y-4">
            {code && !expired ? (
                <div className="space-y-3 text-center">
                    {qr && <img src={qr} alt="QR" className="mx-auto h-56 w-56" />}
                    <div dir="ltr" className="font-mono text-4xl font-bold tracking-[0.3em]">
                        {code.code}
                    </div>
                    <p className="text-sm text-ios-label">
                        {t("pair.expires_in")}{" "}
                        <span dir="ltr" className="font-mono">
                            {Math.floor(left / 60)}:{String(left % 60).padStart(2, "0")}
                        </span>
                    </p>
                </div>
            ) : (
                <Button type="button" onClick={newCode} className="w-full py-3 text-base">
                    {expired ? t("pair.new_code") : t("pair.get_code")}
                </Button>
            )}
            {error && <p className="text-sm text-ios-red">{t("app.error")}</p>}
        </div>
    );
}
