import { useT } from "../../../../resources/js/lib/i18n";

const ShareIcon = () => (
    <svg
        viewBox="0 0 24 24"
        className="inline h-5 w-5 align-text-bottom"
        fill="none"
        stroke="currentColor"
        strokeWidth="2"
        aria-hidden
    >
        <path
            d="M12 3v12M7 8l5-5 5 5"
            strokeLinecap="round"
            strokeLinejoin="round"
        />
        <rect x="4" y="11" width="16" height="10" rx="2" />
    </svg>
);

const AddIcon = () => (
    <svg
        viewBox="0 0 24 24"
        className="inline h-5 w-5 align-text-bottom"
        fill="none"
        stroke="currentColor"
        strokeWidth="2"
        aria-hidden
    >
        <rect x="3" y="3" width="18" height="18" rx="4" />
        <path d="M12 8v8M8 12h8" strokeLinecap="round" />
    </svg>
);

/** iPhone: notifications only work from the Home Screen app, so this comes before anything else. */
export default function InstallGuide() {
    const { t } = useT();
    const steps = [
        <>
            {t("setup.install.step1")} <ShareIcon />
        </>,
        <>
            {t("setup.install.step2")} <AddIcon />
        </>,
        <>{t("setup.install.step3")}</>,
        <>{t("setup.install.step4")}</>,
    ];
    return (
        <div className="space-y-4 rounded-[14px] bg-white p-5">
            <h1 className="text-[26px] font-bold tracking-tight">
                {t("setup.install.title")}
            </h1>
            <p className="text-slate-600">{t("setup.install.why")}</p>
            <ol className="space-y-3">
                {steps.map((step, i) => (
                    <li key={i} className="flex items-start gap-3">
                        <span className="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-accent text-sm font-bold text-white">
                            {i + 1}
                        </span>
                        <span className="pt-0.5">{step}</span>
                    </li>
                ))}
            </ol>
        </div>
    );
}
