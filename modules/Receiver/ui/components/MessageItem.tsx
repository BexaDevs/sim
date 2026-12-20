import { useT } from "../../../../resources/js/lib/i18n";
import { extractCode } from "../../../../resources/js/receiver/code";
import type { Message } from "../../../../resources/js/receiver/crypto";
import CodeBadge from "./CodeBadge";

export default function MessageItem({
    receivedAt,
    message,
}: {
    receivedAt: string;
    message: Message | null;
}) {
    const { t, date } = useT();
    const code = message ? extractCode(message.body) : null;
    return (
        <li className="rounded-[18px] bg-white px-4 py-3">
            <div className="flex items-center justify-between text-sm">
                <span className="font-semibold text-[15px]" dir="auto">
                    {message ? message.from : "🔒"}
                </span>
                <span className="text-ios-label">{date(receivedAt, true)}</span>
            </div>
            {code && <CodeBadge code={code} />}
            <p
                className={`mt-1 whitespace-pre-wrap break-words ${message ? "" : "text-slate-400"}`}
                dir="auto"
            >
                {message ? message.body : t("app.unreadable")}
            </p>
        </li>
    );
}
