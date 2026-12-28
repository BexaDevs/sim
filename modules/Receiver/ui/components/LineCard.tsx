import { Link } from "@inertiajs/react";
import { useT } from "../../../../resources/js/lib/i18n";
import type { LineDTO } from "../../../../resources/js/receiver/types";

export function lineName(line: LineDTO): string {
    return line.label || line.carrier || `SIM ${(line.slot_index ?? 0) + 1}`;
}

export function daysLeft(line: LineDTO): number | null {
    return line.expires_at
        ? Math.ceil(
              (new Date(line.expires_at).getTime() - Date.now()) / 86_400_000,
          )
        : null;
}

export default function LineCard({ line }: { line: LineDTO }) {
    const { t, date } = useT();
    const left = daysLeft(line);
    return (
        <Link
            href={`/app/lines/${line.id}`}
            className="flex items-center gap-3 px-4 py-3 transition active:bg-ios-bg"
        >
            <span
                className={`flex h-10 w-10 shrink-0 items-center justify-center rounded-[10px] text-lg text-white ${line.status === "active" ? "bg-ios-green" : "bg-ios-label"}`}
            >
                📶
            </span>
            <div className="min-w-0 flex-1">
                <div className="flex items-center gap-2">
                    <span className="truncate text-[17px] font-semibold">
                        {lineName(line)}
                    </span>
                    {line.carrier && line.label && (
                        <span className="truncate text-[13px] text-ios-label">
                            {line.carrier}
                        </span>
                    )}
                </div>
                <div
                    className={`truncate text-[13px] ${left !== null && left <= 3 ? "text-ios-red" : "text-ios-label"}`}
                >
                    <span
                        className={`me-1 inline-block h-2 w-2 rounded-full align-middle ${line.online ? "bg-ios-green" : "bg-neutral-300"}`}
                        title={t(line.online ? "app.online" : "app.offline")}
                    />
                    {line.status !== "active"
                        ? t(`app.status.${line.status}`)
                        : line.expires_at
                          ? t("app.expires", { date: date(line.expires_at) })
                          : t("app.no_expiry")}
                    {!line.linked ? <span> · {t("app.not_linked")}</span> : !line.online && <span> · {t("app.phone_offline")}</span>}
                </div>
            </div>
            <span className="text-xl text-neutral-300 rtl:rotate-180">›</span>
        </Link>
    );
}
