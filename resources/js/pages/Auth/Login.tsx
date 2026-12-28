import { Head, Link, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { Button, Card, Field, Input } from '../../components/ui';
import { useT } from '../../lib/i18n';

export default function Login() {
    const { t } = useT();
    const form = useForm({ email: '', password: '', remember: true });
    const submit = (e: FormEvent) => {
        e.preventDefault();
        form.post('/login', { onFinish: () => form.reset('password') });
    };

    return (
        <>
            <Head title={t('auth.login')} />
            <Card title={t('auth.login')}>
                <form onSubmit={submit} className="space-y-4">
                    <Field label={t('auth.email_or_phone')} error={form.errors.email}>
                        <Input type="text" inputMode="email" autoCapitalize="none" autoCorrect="off" dir="ltr" autoComplete="username" value={form.data.email} onChange={(e) => form.setData('email', e.target.value)} required />
                    </Field>
                    <Field label={t('auth.password')} error={form.errors.password}>
                        <Input type="password" autoComplete="current-password" value={form.data.password} onChange={(e) => form.setData('password', e.target.value)} required />
                    </Field>
                    <label className="flex items-center gap-2 text-sm">
                        <input type="checkbox" checked={form.data.remember} onChange={(e) => form.setData('remember', e.target.checked)} />
                        {t('auth.remember')}
                    </label>
                    <Button type="submit" disabled={form.processing} className="w-full">
                        {t('auth.login')}
                    </Button>
                    <p className="text-center text-sm text-slate-600">
                        {t('auth.no_account')}{' '}
                        <Link href="/register" className="font-semibold text-accent">
                            {t('auth.register')}
                        </Link>
                    </p>
                </form>
            </Card>
        </>
    );
}
