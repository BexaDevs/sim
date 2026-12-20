import { Dot, Phone, Row, Step, Toggle } from "./Mockup";
import { useT } from "../../../../resources/js/lib/i18n";

/**
 * Illustrated help for Google Play Protect's block of apps that receive SMS when they are installed
 * from a browser. The pictures are simplified drawings (not screenshots), so they stay correct across
 * phone brands and Android versions: each shows where to tap, marked with a pulsing dot.
 */

export default function PlayProtectGuide() {
    const { t } = useT();
    return (
        <details className="group rounded-2xl bg-[#fff8e6] p-4 open:pb-5">
            <summary className="flex cursor-pointer list-none items-center justify-between gap-3 font-semibold text-[#8a5a00]">
                <span>⚠️ {t("pp.summary")}</span>
                <span className="text-xl transition group-open:rotate-90 rtl:group-open:-rotate-90">
                    ›
                </span>
            </summary>
            <p className="mt-3 text-sm text-neutral-700">{t("pp.why")}</p>
            <ol className="mt-4 space-y-3">
                <Step n={1} title={t("pp.s1.title")} text={t("pp.s1.text")}>
                    <Phone>
                        <div className="mt-6 rounded-xl bg-white p-2 text-center shadow">
                            <div className="mb-1 font-semibold">
                                {t("pp.mock.blocked")}
                            </div>
                            <div className="mb-2 text-[8px] text-neutral-500">
                                SimPing
                            </div>
                            <div className="relative rounded-md bg-[#dbe7ff] py-1 font-semibold text-[#1f4fbf]">
                                {t("pp.mock.ok")}
                                <Dot />
                            </div>
                        </div>
                    </Phone>
                </Step>
                <Step n={2} title={t("pp.s2.title")} text={t("pp.s2.text")}>
                    <Phone>
                        <div className="flex items-center justify-between rounded-lg bg-white px-2 py-1.5">
                            <span className="font-semibold">▶ Play</span>
                            <span className="relative h-4 w-4 rounded-full bg-gradient-to-br from-amber-400 to-rose-500">
                                <Dot />
                            </span>
                        </div>
                        <div className="h-10 rounded-lg bg-white" />
                        <div className="h-10 rounded-lg bg-white" />
                        <div className="h-10 rounded-lg bg-white" />
                    </Phone>
                </Step>
                <Step n={3} title={t("pp.s3.title")} text={t("pp.s3.text")}>
                    <Phone>
                        <Row muted>{t("pp.mock.account")}</Row>
                        <Row tap>🛡️ Play Protect</Row>
                        <Row muted>{t("pp.mock.settings")}</Row>
                        <Row muted>{t("pp.mock.help")}</Row>
                    </Phone>
                </Step>
                <Step n={4} title={t("pp.s4.title")} text={t("pp.s4.text")}>
                    <Phone>
                        <div className="flex items-center justify-between px-1 font-semibold">
                            <span>Play Protect</span>
                            <span className="relative">
                                ⚙️
                                <Dot />
                            </span>
                        </div>
                        <div className="flex flex-1 flex-col items-center justify-center gap-1 rounded-lg bg-white">
                            <span className="text-2xl">🛡️</span>
                        </div>
                    </Phone>
                </Step>
                <Step n={5} title={t("pp.s5.title")} text={t("pp.s5.text")}>
                    <Phone>
                        <Row tap>
                            <span>{t("pp.mock.scan")}</span>
                            <Toggle on={false} />
                        </Row>
                        <Row muted>
                            <span>{t("pp.mock.improve")}</span>
                            <Toggle on />
                        </Row>
                    </Phone>
                </Step>
                <Step n={6} title={t("pp.s6.title")} text={t("pp.s6.text")}>
                    <Phone>
                        <div className="px-1 font-semibold">
                            {t("pp.mock.downloads")}
                        </div>
                        <Row tap>
                            <span>📦 simping.apk</span>
                            <span className="text-[8px] text-neutral-500">
                                4 MB
                            </span>
                        </Row>
                        <div className="mt-auto rounded-xl bg-white p-2 text-center shadow">
                            <div className="mb-1">SimPing</div>
                            <div className="rounded-md bg-[#007aff] py-1 font-semibold text-white">
                                {t("pp.mock.install")}
                            </div>
                        </div>
                    </Phone>
                </Step>
                <Step n={7} title={t("pp.s7.title")} text={t("pp.s7.text")}>
                    <Phone>
                        <Row tap>
                            <span>{t("pp.mock.scan")}</span>
                            <Toggle on />
                        </Row>
                        <div className="mt-2 text-center text-2xl">✅</div>
                    </Phone>
                </Step>
            </ol>
        </details>
    );
}
