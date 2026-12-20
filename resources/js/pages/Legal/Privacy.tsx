import { Head } from '@inertiajs/react';
import { useT } from '../../lib/i18n';

type Section = { h: string; p: string[] };

const UPDATED = '2026-12-20';

const TEXT: Record<'ar' | 'en', { title: string; intro: string; sections: Section[] }> = {
    ar: {
        title: 'سياسة الخصوصية',
        intro: 'SimPing خدمة بتحوّل رسائل SMS من جوال أندرويد فيه شريحتك إلى أجهزتك التانية (آيفون أو أندرويد أو كمبيوتر). هالصفحة بتشرح شو منجمع، وليش، وكيف منحميه.',
        sections: [
            { h: 'شو منجمع', p: [
                'حسابك: الاسم والإيميل وكلمة السر (محفوظة مشفّرة بطريقة لا ترجع).',
                'من جوال الأندرويد المرسِل: رسائل SMS الواردة على الشرائح، ومعلومات الشريحة (رقم المنفذ واسم الشركة)، وحالة الجوال (البطارية، نوع الشبكة، الصلاحيات، نسخة التطبيق) لحتى نبيّنلك إذا الجوال شغّال.',
                'من أجهزة الاستقبال: اسم الجهاز، ومفتاح التشفير العام، واشتراك الإشعارات.',
                'الدفع: سجل الاشتراكات والقسائم ومبلغ وعنوان التحويل بالـ USDT إذا دفعت فيه.',
            ] },
            { h: 'محتوى رسائلك مشفّر من طرف لطرف', p: [
                'كل رسالة بتتشفّر على جوال الأندرويد قبل ما تطلع منه، بمفتاح جهاز الاستقبال تبعك. مفتاح فك التشفير ما بيطلع أبداً من جهاز الاستقبال.',
                'سيرفرنا بيخزّن ويوصّل الرسالة المشفّرة بس، وما بيقدر يقراها، ولا الإدارة بتقدر.',
            ] },
            { h: 'ليش منستعمل البيانات', p: [
                'بس لتشغيل الخدمة: تحويل الرسائل، وإرسال الإشعارات، وتنبيهك إذا الجوال المرسِل انقطع أو الاشتراك قرب يخلص، وإدارة الاشتراك.',
                'ما منبيع أي بيانات، وما منستعملها للإعلانات، وما منشاركها مع حدا إلا خدمات الإشعارات (Apple وGoogle وMozilla) اللي بتوصّل إشعار مشفّر لجهازك.',
            ] },
            { h: 'مدة الحفظ', p: [
                'الرسائل المشفّرة بتنمسح من السيرفر بعد ما توصل أو بعد 7 أيام كحد أقصى.',
                'بيانات الحساب والاشتراكات بتضل طول ما حسابك موجود، وبتنمسح لما تحذف الحساب. النسخ الاحتياطية بتنحذف تلقائياً بعد 7 أيام.',
            ] },
            { h: 'حقوقك', p: [
                'فيك تلغي ربط أي جهاز بأي وقت، وتوقف التحويل فوراً.',
                'فيك تحذف حسابك وكل بياناته من: الإعدادات ← حذف الحساب، أو من صفحة s.bexaplus.com/account/delete.',
            ] },
            { h: 'الأمان', p: ['الاتصال دايماً عبر HTTPS. الرسائل اللي بتستنى على جوال الأندرويد مشفّرة بمفتاح محفوظ بشريحة الأمان بالجوال، والنسخ الاحتياطي لبيانات التطبيق مسكّر.'] },
            { h: 'الأطفال', p: ['الخدمة مش موجّهة لمن هم دون 18 سنة.'] },
            { h: 'التواصل', p: ['لأي سؤال عن الخصوصية تواصل معنا عن طريق الدعم بصفحة الحساب.'] },
        ],
    },
    en: {
        title: 'Privacy policy',
        intro: 'SimPing forwards SMS from an Android phone that holds your SIM to your other devices (iPhone, Android or computer). This page explains what we collect, why, and how we protect it.',
        sections: [
            { h: 'What we collect', p: [
                'Your account: name, email and password (stored as a one-way hash).',
                'From the Android sender phone: incoming SMS on its SIM cards, SIM details (slot and carrier), and phone status (battery, network type, permissions, app version) so we can show whether the phone is working.',
                'From receiving devices: device name, its public encryption key and its push subscription.',
                'Payments: subscription and voucher history, and the USDT amount and address if you pay with it.',
            ] },
            { h: 'Your messages are end-to-end encrypted', p: [
                'Every message is encrypted on the Android phone before it leaves, with your receiving device\'s key. The key that decrypts it never leaves the receiving device.',
                'Our server only stores and delivers the encrypted message; neither the server nor our staff can read it.',
            ] },
            { h: 'How we use data', p: [
                'Only to run the service: forwarding messages, sending notifications, warning you when the sender phone goes offline or a subscription is about to end, and managing subscriptions.',
                'We do not sell data, use it for ads, or share it, except with the push services (Apple, Google, Mozilla) that deliver an encrypted notification to your device.',
            ] },
            { h: 'Retention', p: [
                'Encrypted messages are deleted from the server once delivered, or after 7 days at most.',
                'Account and subscription data are kept while your account exists and deleted with it. Backups are deleted automatically after 7 days.',
            ] },
            { h: 'Your choices', p: [
                'Unlink any device at any time to stop forwarding immediately.',
                'Delete your account and all its data from Settings → Delete account, or at s.bexaplus.com/account/delete.',
            ] },
            { h: 'Security', p: ['Connections always use HTTPS. Messages waiting on the Android phone are encrypted with a key kept in the phone\'s secure hardware, and app data backup is disabled.'] },
            { h: 'Children', p: ['The service is not intended for anyone under 18.'] },
            { h: 'Contact', p: ['For privacy questions, contact us through support in your account.'] },
        ],
    },
};

export default function Privacy() {
    const { locale } = useT();
    const c = TEXT[locale === 'en' ? 'en' : 'ar'];
    return (
        <>
            <Head title={c.title} />
            <h1 className="mb-1 px-1 text-[30px] font-bold tracking-tight">{c.title}</h1>
            <p className="mb-4 px-1 text-[13px] text-ios-label" dir="ltr">{UPDATED}</p>
            <div className="space-y-4">
                <p className="rounded-[14px] bg-white p-4 text-[15px] leading-relaxed">{c.intro}</p>
                {c.sections.map((s) => (
                    <section key={s.h} className="rounded-[14px] bg-white p-4">
                        <h2 className="mb-2 text-[17px] font-semibold">{s.h}</h2>
                        <ul className="list-disc space-y-1.5 ps-5 text-[15px] leading-relaxed text-neutral-700">
                            {s.p.map((x) => (
                                <li key={x}>{x}</li>
                            ))}
                        </ul>
                    </section>
                ))}
            </div>
        </>
    );
}
