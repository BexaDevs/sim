export type Translatable = string | Record<string, string> | null | undefined;

export type NavItem = { id: string; label: Record<string, string>; icon: string; href: string };

export type SharedProps = {
    locale: string;
    dir: 'rtl' | 'ltr';
    languages: Record<string, string>;
    t: Record<string, string>;
    auth: null | {
        user: { id: number; name: string; email: string };
        staff: boolean;
        permissions: string[];
        superAdmin: boolean;
    };
    nav: NavItem[];
    flash: { success?: string | null; error?: string | null };
    theme?: { sidebar: string } | null;
    timezone?: string;
    [key: string]: unknown;
};
