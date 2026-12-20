import '@fontsource-variable/cairo';
import { createInertiaApp } from '@inertiajs/react';
import type { ReactNode } from 'react';
import { createRoot } from 'react-dom/client';
import AdminLayout from './layouts/AdminLayout';
import PublicLayout from './layouts/PublicLayout';

type PageModule = { default: { layout?: ((page: ReactNode) => ReactNode) | null } };

/*
 * Page names (same convention as tasharok.org):
 *   "Lines::Index" -> modules/Lines/ui/pages/Index.tsx
 *   "Auth/Login"   -> resources/js/pages/Auth/Login.tsx
 */
const corePages = import.meta.glob<PageModule>('./pages/**/*.tsx');
const modulePages = import.meta.glob<PageModule>('../../modules/*/ui/pages/**/*.tsx');

// Admin screens: modules that only exist in the admin panel, plus anything under ui/pages/Admin/.
const adminModules = ['Dashboard', 'Settings', 'Lines', 'Billing'];

function isAdminPage(name: string) {
    if (!name.includes('::')) return false;
    const [module, page] = name.split('::');
    return adminModules.includes(module) || page.startsWith('Admin/');
}

createInertiaApp({
    title: (title) => (title ? `${title} · SimPing` : 'SimPing'),
    resolve: async (name) => {
        let loader: (() => Promise<PageModule>) | undefined;
        if (name.includes('::')) {
            const [module, page] = name.split('::');
            loader = modulePages[`../../modules/${module}/ui/pages/${page}.tsx`];
        } else {
            loader = corePages[`./pages/${name}.tsx`];
        }
        if (!loader) throw new Error(`Page not found: ${name}`);

        const page = await loader();
        if (page.default.layout === undefined) {
            page.default.layout = isAdminPage(name) ? (p: ReactNode) => <AdminLayout>{p}</AdminLayout> : (p: ReactNode) => <PublicLayout>{p}</PublicLayout>;
        }
        return page;
    },
    setup({ el, App, props }) {
        createRoot(el).render(<App {...props} />);
    },
    progress: { color: '#0f172a', showSpinner: false },
});
