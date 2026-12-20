import { Head, Link } from '@inertiajs/react';
import { useT } from '../../lib/i18n';

/** Public page Google Play links to: how to delete a SimPing account and what gets deleted. */
export default function DeleteAccount() {
    const { t } = useT();
    return (
        <>
            <Head title={t('account.delete_title')} />
            <h1 className="mb-4 px-1 text-[30px] font-bold tracking-tight">{t('account.delete_title')}</h1>
            <div className="space-y-4">
                <ol className="divide-y divide-ios-sep overflow-hidden rounded-[14px] bg-white">
                    {[t('account.delete_step1'), t('account.delete_step2'), t('account.delete_step3')].map((s, i) => (
                        <li key={i} className="flex gap-3 px-4 py-3 text-[15px]">
                            <span className="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-accent text-xs font-bold text-white">{i + 1}</span>
                            {s}
                        </li>
                    ))}
                </ol>
                <section className="rounded-[14px] bg-white p-4 text-[15px] leading-relaxed">
                    <h2 className="mb-2 font-semibold">{t('account.delete_what')}</h2>
                    <p className="text-neutral-700">{t('account.delete_what_text')}</p>
                </section>
                <Link href="/app/settings" className="block rounded-xl bg-accent px-4 py-3 text-center text-[15px] font-semibold text-white">
                    {t('account.delete_go')}
                </Link>
            </div>
        </>
    );
}
