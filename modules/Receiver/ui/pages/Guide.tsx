import { Head, Link } from "@inertiajs/react";
import QRCode from "qrcode";
import { useEffect, useState, type ReactNode } from "react";
import Logo from "../../../../resources/js/components/Logo";
import { useT } from "../../../../resources/js/lib/i18n";
import AppNav from "../components/AppNav";
import IphoneSteps from "../components/IphoneSteps";
import { Dot, Phone, Row, Step } from "../components/Mockup";
import PlayProtectGuide from "../components/PlayProtectGuide";

/** A link the customer moves to another phone: QR to scan with the camera, system share sheet, copy. */
function ShareLink({ url, label }: { url: string; label: string }) {
    const { t } = useT();
    const [qr, setQr] = useState<string | null>(null);
    const [copied, setCopied] = useState(false);
    useEffect(() => {
        QRCode.toDataURL(url, { margin: 1, width: 220 }).then(setQr).catch(() => setQr(null));
    }, [url]);
    const canShare = typeof navigator !== "undefined" && "share" in navigator;

    return (
        <div className="flex flex-col items-center gap-3 rounded-2xl bg-white p-4 sm:flex-row sm:items-center">
            {qr && <img src={qr} alt="" className="h-36 w-36 rounded-xl ring-1 ring-black/5" />}
            <div className="w-full min-w-0 space-y-2">
                <p className="text-[13px] text-ios-label">{t("guide.scan")}</p>
                <p dir="ltr" className="truncate rounded-lg bg-ios-bg px-3 py-2 text-[13px] font-medium">
                    {url}
                </p>
                <div className="flex gap-2">
                    {canShare && (
                        <button
                            type="button"
                            onClick={() => navigator.share({ title: "SimPing", text: label, url }).catch(() => null)}
                            className="min-h-11 flex-1 rounded-xl bg-accent px-3 text-[15px] font-semibold text-white active:opacity-80"
                        >
                            {t("guide.share")}
                        </button>
                    )}
                    <button
                        type="button"
                        onClick={() =>
                            navigator.clipboard
                                ?.writeText(url)
                                .then(() => {
                                    setCopied(true);
                                    setTimeout(() => setCopied(false), 2000);
                                })
                                .catch(() => null)
                        }
                        className="min-h-11 flex-1 rounded-xl bg-accent/10 px-3 text-[15px] font-semibold text-accent active:opacity-80"
                    >
                        {copied ? `✓ ${t("guide.copied")}` : t("guide.copy")}
                    </button>
                </div>
            </div>
        </div>
    );
}

function Section({ n, title, text, children }: { n: number; title: string; text: string; children: ReactNode }) {
    return (
        <section className="space-y-3">
            <div className="flex items-start gap-3 px-1">
                <span className="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-[#0f172a] text-[15px] font-bold text-white">
                    {n}
                </span>
                <div>
                    <h2 className="text-[20px] font-bold tracking-tight">{title}</h2>
                    <p className="text-[15px] text-ios-label">{text}</p>
                </div>
            </div>
            {children}
        </section>
    );
}

export default function Guide({ iphoneUrl, apkUrl, welcome }: { iphoneUrl: string; apkUrl: string; welcome: boolean }) {
    const { t } = useT();
    return (
        <>
            <Head title={t("guide.title")} />
            <AppNav current={null} />
            <div className="space-y-7">
                <div className="relative overflow-hidden rounded-[22px] bg-[#0f172a] p-5 text-white">
                    <div className="pointer-events-none absolute -end-10 -top-10 h-40 w-40 rounded-full bg-emerald-400/20 blur-2xl" />
                    <Logo className="relative mb-3 h-14 w-14 ring-1 ring-white/15" />
                    <h1 className="relative text-[26px] font-bold tracking-tight">
                        {welcome ? t("guide.welcome") : t("guide.title")}
                    </h1>
                    <p className="relative mt-1 text-[15px] text-slate-300">{t("guide.intro")}</p>
                </div>

                <Section n={1} title={t("guide.iphone.title")} text={t("guide.iphone.text")}>
                    <ShareLink url={iphoneUrl} label={t("guide.iphone.title")} />
                    <IphoneSteps />
                </Section>

                <Section n={2} title={t("guide.android.title")} text={t("guide.android.text")}>
                    <ShareLink url={apkUrl} label={t("guide.android.title")} />
                    <ol className="space-y-3">
                        <Step n={1} title={t("guide.a1.title")} text={t("guide.a1.text")}>
                            <Phone>
                                <div className="mt-6 rounded-xl bg-white p-2 text-center shadow">
                                    <div className="mb-1 font-semibold">simping.apk</div>
                                    <div className="mb-2 text-[8px] text-neutral-500">{t("guide.mock.download_q")}</div>
                                    <div className="relative rounded-md bg-[#dbe7ff] py-1 font-semibold text-[#1f4fbf]">
                                        {t("guide.mock.download")}
                                        <Dot />
                                    </div>
                                </div>
                            </Phone>
                        </Step>
                        <Step n={2} title={t("guide.a2.title")} text={t("guide.a2.text")}>
                            <Phone>
                                <div className="mt-6 rounded-xl bg-white p-2 text-center shadow">
                                    <div className="mb-2 font-semibold">{t("guide.mock.install_q")}</div>
                                    <div className="grid grid-cols-2 gap-1">
                                        <span className="py-1 text-neutral-500">{t("ig.mock.cancel")}</span>
                                        <span className="relative py-1 font-semibold text-[#1f4fbf]">
                                            {t("guide.mock.install")}
                                            <Dot />
                                        </span>
                                    </div>
                                </div>
                            </Phone>
                        </Step>
                        <Step n={3} title={t("guide.a3.title")} text={t("guide.a3.text")}>
                            <Phone>
                                <div className="rounded-lg bg-[#0f172a] p-2 text-center font-semibold text-white">SimPing</div>
                                <Row tap>
                                    <span className="font-semibold">{t("guide.mock.scan")}</span>
                                    <span>⌗</span>
                                </Row>
                                <Row muted>
                                    <span>{t("guide.mock.code")}</span>
                                </Row>
                            </Phone>
                        </Step>
                    </ol>
                    <PlayProtectGuide />
                </Section>

                <Section n={3} title={t("guide.pair.title")} text={t("guide.pair.text")}>
                    <Link
                        href="/app/pair"
                        className="flex min-h-12 items-center justify-center rounded-2xl bg-accent px-4 text-[17px] font-semibold text-white active:opacity-80"
                    >
                        {t("app.add_phone")}
                    </Link>
                </Section>

                <Link href="/app" className="block py-2 text-center text-[15px] text-accent">
                    {t("guide.done")}
                </Link>
            </div>
        </>
    );
}
