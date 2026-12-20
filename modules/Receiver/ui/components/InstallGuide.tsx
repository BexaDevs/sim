import { useT } from "../../../../resources/js/lib/i18n";
import IphoneSteps from "./IphoneSteps";

/** iPhone: notifications only work from the Home Screen app, so this comes before anything else. */
export default function InstallGuide() {
    const { t } = useT();
    return (
        <div className="space-y-4">
            <div className="rounded-[18px] bg-white p-5">
                <h1 className="text-[26px] font-bold tracking-tight">{t("setup.install.title")}</h1>
                <p className="mt-1 text-[15px] text-ios-label">{t("setup.install.why")}</p>
            </div>
            <IphoneSteps />
        </div>
    );
}
