import { usePage } from "@inertiajs/react";
import { useEffect, useState, type ReactNode } from "react";
import { Button } from "../../../../resources/js/components/ui";
import { useT } from "../../../../resources/js/lib/i18n";
import type { SharedProps } from "../../../../resources/js/lib/types";
import {
    currentEnv,
    deviceName,
    enableDevice,
    refreshDevice,
    setupState,
    type SetupState,
} from "../../../../resources/js/receiver/setup";
import { getDevice, setLocale } from "../../../../resources/js/receiver/store";
import InstallGuide from "./InstallGuide";
import LiveToast from "./LiveToast";

// The push subscription is checked when the app opens and when it comes back to the front, not on every page change:
// an iPhone keeps the app in memory for days, and a lost subscription would otherwise stay lost.
const REFRESH_EVERY_MS = 10 * 60_000;
let refreshedAt = 0;

/** Shows the receiver page only once this browser can receive notifications; otherwise the step that is missing. */
export default function SetupGate({ children }: { children: ReactNode }) {
    const { auth, vapidPublicKey, locale } = usePage<
        SharedProps & { vapidPublicKey: string | null }
    >().props;
    const { t } = useT();
    const userId = auth?.user.id ?? 0;
    const [state, setState] = useState<SetupState | "loading">("loading");
    const [busy, setBusy] = useState(false);
    const [error, setError] = useState<string | null>(null);
    const [wake, setWake] = useState(0);

    useEffect(() => {
        const onVisible = () => {
            if (document.visibilityState === "visible" && Date.now() - refreshedAt > REFRESH_EVERY_MS) setWake((n) => n + 1);
        };
        document.addEventListener("visibilitychange", onVisible);
        return () => document.removeEventListener("visibilitychange", onVisible);
    }, []);

    useEffect(() => {
        let cancelled = false;
        (async () => {
            await setLocale(locale === "en" ? "en" : "ar").catch(() => null);
            let device = await getDevice().catch(() => null);
            let next = setupState(currentEnv(device, userId));
            if (
                next === "ready" &&
                device &&
                vapidPublicKey &&
                Date.now() - refreshedAt > REFRESH_EVERY_MS
            ) {
                refreshedAt = Date.now();
                device = await refreshDevice(device, vapidPublicKey);
                next = setupState(currentEnv(device, userId));
            }
            if (!cancelled) setState(next);
        })();
        return () => {
            cancelled = true;
        };
    }, [userId, vapidPublicKey, locale, wake]);

    async function enable() {
        if (!vapidPublicKey) {
            setError(t("setup.not_configured"));
            return;
        }
        setBusy(true);
        setError(null);
        try {
            await enableDevice(userId, vapidPublicKey, deviceName());
            setState("ready");
        } catch {
            setState(
                setupState(currentEnv(null, userId)) === "denied"
                    ? "denied"
                    : "ask",
            );
            setError(t("setup.failed"));
        } finally {
            setBusy(false);
        }
    }

    if (state === "ready")
        return (
            <>
                <LiveToast />
                {children}
            </>
        );
    if (state === "loading")
        return <p className="py-10 text-center text-ios-label">…</p>;
    if (state === "install") return <InstallGuide />;

    return (
        <div className="space-y-4 rounded-[14px] bg-white p-5">
            {state === "ask" && (
                <>
                    <h1 className="text-[26px] font-bold tracking-tight">
                        {t("setup.ask.title")}
                    </h1>
                    <p className="text-slate-600">{t("setup.ask.body")}</p>
                    <Button
                        onClick={enable}
                        disabled={busy}
                        className="w-full py-3 text-base"
                    >
                        {busy ? "…" : t("setup.ask.button")}
                    </Button>
                    <p className="text-xs text-ios-label">
                        {t("setup.ask.old_messages")}
                    </p>
                </>
            )}
            {state === "denied" && (
                <>
                    <h1 className="text-[26px] font-bold tracking-tight">
                        {t("setup.denied.title")}
                    </h1>
                    <p className="text-slate-600">{t("setup.denied.body")}</p>
                </>
            )}
            {state === "unsupported" && (
                <>
                    <h1 className="text-[26px] font-bold tracking-tight">
                        {t("setup.unsupported.title")}
                    </h1>
                    <p className="text-slate-600">
                        {t("setup.unsupported.body")}
                    </p>
                </>
            )}
            {error && <p className="text-sm text-ios-red">{error}</p>}
        </div>
    );
}
