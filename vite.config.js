import tailwindcss from '@tailwindcss/vite';
import react from '@vitejs/plugin-react';
import laravel from 'laravel-vite-plugin';
import { bunny } from 'laravel-vite-plugin/fonts';
import { fileURLToPath } from 'node:url';
import { defineConfig, lazyPlugins } from 'vite-plus';

const atheer = fileURLToPath(new URL('./resources/js/atheer', import.meta.url));

export default defineConfig({
    plugins: lazyPlugins(() => [
        laravel({
            input: [
                'resources/css/app.css',
                'resources/js/app.js',
                // ATHEER's editors (React), loaded only on ATHEER project pages.
                'resources/js/atheer/main.tsx',
            ],
            refresh: true,
            fonts: [
                bunny('Instrument Sans', {
                    weights: [400, 500, 600],
                }),
            ],
        }),
        react({ include: /resources\/js\/atheer\/.*\.(t|j)sx?$/ }),
        tailwindcss(),
    ]),
    resolve: {
        alias: [
            // ATHEER's code imports from "@/…" and a few Next.js modules, as in the desktop app.
            { find: /^next\/navigation$/, replacement: `${atheer}/shims/next-navigation.ts` },
            { find: /^next\/link$/, replacement: `${atheer}/shims/next-link.tsx` },
            { find: /^next\/dynamic$/, replacement: `${atheer}/shims/next-dynamic.tsx` },
            { find: /^@\//, replacement: `${atheer}/` },
        ],
    },
    server: {
        cors: true,
        watch: {
            ignored: [
                '**/.agents/**',
                '**/.claude/**',
                '**/.cursor/**',
                '**/.junie/**',
                '**/storage/framework/views/**',
                '**/vendor/**',
            ],
        },
    },
});
