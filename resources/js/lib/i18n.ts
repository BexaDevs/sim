import { usePage } from '@inertiajs/react';
import { useMemo } from 'react';
import type { SharedProps, Translatable } from './types';

/** Pick the current-language text from a per-language value (same helper as tasharok.org). */
export function pick(value: Translatable, locale: string, fallback = 'ar'): string {
    if (value == null) return '';
    if (typeof value === 'string') return value;
    return value[locale] || value[fallback] || Object.values(value).find((v) => !!v) || '';
}

/**
 *   const { t, L, date } = useT();
 *   t('auth.login')                interface text (lang/*.json)
 *   t('lines.count', { n: 3 })
 *   L({ ar: '…', en: '…' })        per-language value
 */
export function useT() {
    const { locale, dir, t: dict, languages, timezone } = usePage<SharedProps>().props;

    return useMemo(() => {
        const numberLocale = locale === 'ar' ? 'ar-u-nu-latn' : locale;
        const t = (key: string, vars?: Record<string, string | number>) => {
            let s = dict[key] ?? key;
            if (vars) for (const [k, v] of Object.entries(vars).sort(([a], [b]) => b.length - a.length)) s = s.replaceAll(`:${k}`, String(v));
            return s;
        };
        const number = (n: number) => new Intl.NumberFormat(numberLocale).format(n);
        const date = (iso: string | null | undefined, withTime = false) =>
            iso
                ? new Intl.DateTimeFormat(numberLocale, {
                      year: 'numeric',
                      month: 'short',
                      day: 'numeric',
                      timeZone: timezone || undefined,
                      ...(withTime ? { hour: '2-digit', minute: '2-digit' } : {}),
                  }).format(new Date(iso))
                : '—';
        return { locale, dir, languages, t, L: (v: Translatable) => pick(v, locale), number, date };
    }, [locale, dir, dict, languages, timezone]);
}

/** Current URL with ?lang=code, used by the language switcher. */
export function withLang(code: string): string {
    const url = new URL(window.location.href);
    url.searchParams.set('lang', code);
    return url.pathname + url.search + url.hash;
}
