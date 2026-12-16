import { Head, Link, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { Button, Card, Field, Input } from '../../components/ui';
import { useT } from '../../lib/i18n';

export default function Register() {
    const { t } = useT();
    const form = useForm({ name: '', email: '', password: '', password_confirmation: '' });
    const submit = (e: FormEvent) => {
        e.preventDefault();
        form.post('/register', { onFinish: () => form.reset('password', 'password_confirmation') });
    };

    return (
        <>
            <Head title={t('auth.register')} />
            <Card title={t('auth.register')}>
                <form onSubmit={submit} className="space-y-4">
                    <Field label={t('auth.name')} error={form.errors.name}>
                        <Input value={form.data.name} onChange={(e) => form.setData('name', e.target.value)} required />
                    </Field>
                    <Field label={t('auth.email')} error={form.errors.email}>
                        <Input type="email" autoComplete="username" value={form.data.email} onChange={(e) => form.setData('email', e.target.value)} required />
                    </Field>
                    <Field label={t('auth.password')} error={form.errors.password}>
                        <Input type="password" autoComplete="new-password" minLength={8} value={form.data.password} onChange={(e) => form.setData('password', e.target.value)} required />
                    </Field>
                    <Field label={t('auth.password_confirm')}>
                        <Input type="password" autoComplete="new-password" value={form.data.password_confirmation} onChange={(e) => form.setData('password_confirmation', e.target.value)} required />
                    </Field>
                    <Button type="submit" disabled={form.processing} className="w-full">
                        {t('auth.register')}
                    </Button>
                    <p className="text-center text-sm text-slate-600">
                        {t('auth.have_account')}{' '}
                        <Link href="/login" className="font-medium text-slate-900 underline">
                            {t('auth.login')}
                        </Link>
                    </p>
                </form>
            </Card>
        </>
    );
}
