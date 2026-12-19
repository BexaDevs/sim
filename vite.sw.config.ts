import { defineConfig } from 'vite';

// The service worker is one self-contained file at /sw.js (scope "/"), built apart from the app bundle:
// classic (IIFE) script, so it also runs where module service workers are not supported.
export default defineConfig({
    publicDir: false,
    build: {
        outDir: 'public',
        emptyOutDir: false,
        copyPublicDir: false,
        lib: {
            entry: 'resources/js/sw/sw.ts',
            formats: ['iife'],
            name: 'SimPingSW',
            fileName: () => 'sw.js',
        },
    },
});
