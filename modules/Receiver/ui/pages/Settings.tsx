import { Head, router } from "@inertiajs/react";
import { useState } from "react";
import { Button } from "../../../../resources/js/components/ui";
import { useT, withLang } from "../../../../resources/js/lib/i18n";
import { apiFetch } from "../../../../resources/js/receiver/api";
import {
    clearHistory,
    forgetDevice,
    getDevice,
} from "../../../../resources/js/receiver/store";
import AppNav from "../components/AppNav";
import SetupGate from "../components/SetupGate";

export default function Settings() {
    const { t, languages, locale } = useT();
    const [note, setNote] = useState<string | null>(null);

    async function run(action: () => Promise<unknown>, done: string) {
        setNote(null);
        try {
            await action();
            setNote(done);
        } catch {
            setNote(t("app.error"));
        }
    }

    return (
        <SetupGate>
            <Head title={t("app.nav.settings")} />
            <AppNav current="settings" title={t("app.nav.settings")} />
            <div className="space-y-3 rounded-[14px] bg-white p-5">
                <h2 className="font-semibold">{t("mydevice.this_device")}</h2>
                <Button
                    variant="ghost"
                    className="w-full"
                    onClick={() =>
                        run(async () => {
                            const d = await getDevice();
                            if (d)
                                await apiFetch(
                                    `/app/api/devices/${d.id}/test-push`,
                                    { method: "POST" },
                                );
                        }, t("mydevice.test_sent"))
                    }
                >
                    {t("mydevice.test_push")}
                </Button>
                <Button
                    variant="ghost"
                    className="w-full"
                    onClick={() => {
                        if (confirm(t("mydevice.clear_confirm")))
                            void run(clearHistory, t("mydevice.cleared"));
                    }}
                >
                    {t("mydevice.clear_history")}
                </Button>
                <Button
                    variant="danger"
                    className="w-full"
                    onClick={() => {
                        if (!confirm(t("mydevice.remove_confirm"))) return;
                        void run(async () => {
                            const d = await getDevice();
                            if (d)
                                await apiFetch(`/app/api/devices/${d.id}`, {
                                    method: "DELETE",
                                });
                            await clearHistory();
                            await forgetDevice();
                            const reg =
                                await navigator.serviceWorker?.getRegistration();
                            await (
                                await reg?.pushManager.getSubscription()
                            )?.unsubscribe();
                            window.location.href = "/app";
                        }, t("mydevice.removed"));
                    }}
                >
                    {t("mydevice.remove_device")}
                </Button>
                {note && <p className="text-sm text-slate-600">{note}</p>}
            </div>
            <div className="mt-4 space-y-3 rounded-[14px] bg-white p-5">
                <h2 className="font-semibold">{t("mydevice.language")}</h2>
                <div className="flex gap-2">
                    {Object.entries(languages).map(([code, name]) => (
                        <a
                            key={code}
                            href={withLang(code)}
                            className={`rounded-lg px-3 py-1.5 ${code === locale ? "bg-accent text-white" : "bg-slate-100"}`}
                        >
                            {name}
                        </a>
                    ))}
                </div>
            </div>
            <div className="mt-4 space-y-3 rounded-[14px] bg-white p-5">
                <h2 className="font-semibold">{t("account.section")}</h2>
                <Button
                    variant="ghost"
                    className="w-full"
                    onClick={() => router.post("/logout")}
                >
                    {t("auth.logout")}
                </Button>
                <Button
                    variant="danger"
                    className="w-full"
                    onClick={() => {
                        const password = prompt(t("account.delete_confirm"));
                        if (!password) return;
                        void run(async () => {
                            await apiFetch("/app/api/account", {
                                method: "DELETE",
                                body: { password },
                            });
                            await clearHistory();
                            await forgetDevice();
                            const reg =
                                await navigator.serviceWorker?.getRegistration();
                            await (
                                await reg?.pushManager.getSubscription()
                            )?.unsubscribe();
                            window.location.href = "/login";
                        }, t("account.deleted"));
                    }}
                >
                    {t("account.delete_button")}
                </Button>
                <a href="/app/guide" className="block text-center text-[15px] text-accent">
                    {t("guide.link")}
                </a>
                <a href="/privacy" className="block text-center text-[15px] text-accent">
                    {t("privacy.link")}
                </a>
            </div>
        </SetupGate>
    );
}
