import { Head } from '@inertiajs/react';
import QRCode from 'qrcode';
import { useEffect, useState } from 'react';
import { Button } from '../../../../resources/js/components/ui';
import { useT } from '../../../../resources/js/lib/i18n';
import { apiFetch } from '../../../../resources/js/receiver/api';
import AppNav from '../components/AppNav';
import SetupGate from '../components/SetupGate';

type Code = { code: string; expires_at: string };

function secondsLeft(iso: string): number {
    return Math.max(0, Math.floor((new Date(iso).getTime() - Date.now()) / 1000));
}

export default function Pair({ appUrl, apkUrl }: { appUrl: string; apkUrl: string | null }) {
    const { t } = useT();
    const [code, setCode] = useState<Code | null>(null);
    const [qr, setQr] = useState<string | null>(null);
    const [left, setLeft] = useState(0);
    const [error, setError] = useState(false);

    async function newCode() {
        setError(false);
        try {
            const c = await apiFetch<Code>('/app/api/pairing-codes', { method: 'POST' });
            setCode(c);
            setLeft(secondsLeft(c.expires_at));
            setQr(await QRCode.toDataURL(`simping:pair?code=${encodeURIComponent(c.code)}&server=${encodeURIComponent(appUrl)}`, { margin: 1, width: 240 }));
        } catch {
            setError(true);
        }
    }

    useEffect(() => {
        if (!code) return;
        const timer = setInterval(() => setLeft(secondsLeft(code.expires_at)), 1000);
        return () => clearInterval(timer);
    }, [code]);

    const expired = code !== null && left === 0;
    return (
        <SetupGate>
            <Head title={t('app.nav.pair')} />
            <AppNav current="pair" />
            <div className="space-y-4 rounded-2xl bg-white p-5 shadow-sm">
                <h1 className="text-xl font-bold">{t('pair.title')}</h1>
                <ol className="list-decimal space-y-2 ps-5 text-slate-700">
                    <li>
                        {t('pair.step1')}{' '}
                        {apkUrl && (
                            <a href={apkUrl} className="font-semibold text-emerald-700 underline" dir="ltr">
                                {t('pair.download')}
                            </a>
                        )}
                    </li>
                    <li>{t('pair.step2')}</li>
                    <li>{t('pair.step3')}</li>
                </ol>
                {code && !expired ? (
                    <div className="space-y-3 text-center">
                        {qr && <img src={qr} alt="QR" className="mx-auto h-56 w-56" />}
                        <div dir="ltr" className="font-mono text-4xl font-bold tracking-[0.3em]">
                            {code.code}
                        </div>
                        <p className="text-sm text-slate-500">{t('pair.expires_in')}{' '}
                            <span dir="ltr" className="font-mono">
                                {Math.floor(left / 60)}:{String(left % 60).padStart(2, '0')}
                            </span></p>
                    </div>
                ) : (
                    <Button onClick={newCode} className="w-full py-3 text-base">
                        {expired ? t('pair.new_code') : t('pair.get_code')}
                    </Button>
                )}
                {error && <p className="text-sm text-red-600">{t('app.error')}</p>}
            </div>
        </SetupGate>
    );
}
