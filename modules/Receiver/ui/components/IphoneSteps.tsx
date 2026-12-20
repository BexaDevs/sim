import { useT } from "../../../../resources/js/lib/i18n";
import { Dot, Phone, Row, Step } from "./Mockup";

const Share = () => (
    <svg viewBox="0 0 24 24" className="h-3.5 w-3.5" fill="none" stroke="currentColor" strokeWidth="2.2" aria-hidden>
        <path d="M12 3v12M7 8l5-5 5 5" strokeLinecap="round" strokeLinejoin="round" />
        <rect x="4" y="11" width="16" height="10" rx="2" />
    </svg>
);

/** App icon drawn small, as it looks on the Home Screen. */
const MiniIcon = () => (
    <svg viewBox="0 0 512 512" className="h-7 w-7 rounded-[22%]" aria-hidden>
        <rect width="512" height="512" fill="#0f172a" />
        <path d="M182 96h148a36 36 0 0 1 36 36v248a36 36 0 0 1-36 36h-148a36 36 0 0 1-36-36v-248a36 36 0 0 1 36-36z" fill="none" stroke="#34d399" strokeWidth="28" />
        <path d="M210 176h92a14 14 0 0 1 14 14v68a14 14 0 0 1-14 14h-92a14 14 0 0 1-14-14v-68a14 14 0 0 1 14-14z" fill="#34d399" />
    </svg>
);

/** iPhone: open in Safari → Share → Add to Home Screen → open from the icon → allow notifications. */
export default function IphoneSteps({ start = 1 }: { start?: number }) {
    const { t } = useT();
    return (
        <ol className="space-y-3">
            <Step n={start} title={t("ig.s1.title")} text={t("ig.s1.text")}>
                <Phone>
                    <div className="flex-1 rounded-lg bg-white p-2">
                        <div className="mb-1 h-2 w-16 rounded bg-neutral-200" />
                        <div className="h-2 w-24 rounded bg-neutral-100" />
                    </div>
                    <div className="rounded-lg bg-white/90 px-2 py-1 text-center text-[8px] text-neutral-500">s.bexaplus.com</div>
                    <div className="flex items-center justify-around rounded-lg bg-white py-1.5 text-[#007aff]">
                        <span>‹</span>
                        <span>›</span>
                        <span className="relative">
                            <Share />
                            <Dot />
                        </span>
                        <span>▢</span>
                    </div>
                </Phone>
            </Step>
            <Step n={start + 1} title={t("ig.s2.title")} text={t("ig.s2.text")}>
                <Phone>
                    <div className="mt-auto space-y-1 rounded-xl bg-white/80 p-1.5">
                        <Row muted>
                            <span>{t("ig.mock.copy")}</span>
                        </Row>
                        <Row muted>
                            <span>{t("ig.mock.bookmark")}</span>
                        </Row>
                        <Row tap>
                            <span className="font-semibold">{t("ig.mock.add_home")}</span>
                            <span className="rounded border border-neutral-400 px-0.5">＋</span>
                        </Row>
                    </div>
                </Phone>
            </Step>
            <Step n={start + 2} title={t("ig.s3.title")} text={t("ig.s3.text")}>
                <Phone>
                    <div className="flex items-center justify-between rounded-lg bg-white px-2 py-1.5">
                        <span className="text-[#007aff]">{t("ig.mock.cancel")}</span>
                        <span className="font-semibold">{t("ig.mock.add_home")}</span>
                        <span className="relative font-semibold text-[#007aff]">
                            {t("ig.mock.add")}
                            <Dot />
                        </span>
                    </div>
                    <div className="flex items-center gap-2 rounded-lg bg-white p-2">
                        <MiniIcon />
                        <span className="font-semibold">SimPing</span>
                    </div>
                </Phone>
            </Step>
            <Step n={start + 3} title={t("ig.s4.title")} text={t("ig.s4.text")}>
                <Phone>
                    <div className="grid grid-cols-4 gap-2 rounded-lg bg-gradient-to-b from-sky-300 to-indigo-400 p-2">
                        {Array.from({ length: 7 }).map((_, i) => (
                            <span key={i} className="h-7 w-7 rounded-[22%] bg-white/50" />
                        ))}
                        <span className="relative flex flex-col items-center">
                            <MiniIcon />
                            <Dot />
                        </span>
                    </div>
                    <div className="mt-auto rounded-xl bg-white p-2 text-center shadow">
                        <div className="mb-1 font-semibold">{t("ig.mock.notify_q")}</div>
                        <div className="grid grid-cols-2 gap-1">
                            <span className="rounded bg-neutral-100 py-1 text-[#007aff]">{t("ig.mock.dont")}</span>
                            <span className="relative rounded bg-neutral-100 py-1 font-semibold text-[#007aff]">
                                {t("ig.mock.allow")}
                                <Dot />
                            </span>
                        </div>
                    </div>
                </Phone>
            </Step>
        </ol>
    );
}
