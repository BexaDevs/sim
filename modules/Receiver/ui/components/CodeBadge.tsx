import { useState } from 'react';
import { useT } from '../../../../resources/js/lib/i18n';

/** Copy text to the clipboard with a short "copied" state. */
export function CopyButton({ text, className = '' }: { text: string; className?: string }) {
    const { t } = useT();
    const [copied, setCopied] = useState(false);
    return (
        <button
            type="button"
            className={`rounded-lg bg-slate-900 px-3 py-1.5 text-sm text-white active:scale-95 ${className}`}
            onClick={async () => {
                await navigator.clipboard.writeText(text).catch(() => null);
                setCopied(true);
                setTimeout(() => setCopied(false), 1500);
            }}
        >
            {copied ? t('app.copied') : t('app.copy')}
        </button>
    );
}

export default function CodeBadge({ code }: { code: string }) {
    return (
        <div className="my-2 flex items-center justify-between rounded-xl bg-emerald-50 px-4 py-3">
            <span dir="ltr" className="font-mono text-3xl font-bold tracking-widest text-emerald-800">
                {code}
            </span>
            <CopyButton text={code} />
        </div>
    );
}
