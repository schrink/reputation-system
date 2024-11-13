import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import vue from '@vitejs/plugin-vue';
import inject from '@rollup/plugin-inject';

export default defineConfig({
    plugins: [
        laravel({
            input: [
                'resources/js/app.js',
                'resources/css/nova-custom.css'
            ],
            refresh: true,
        }),
        vue({
            template: {
                transformAssetUrls: {
                    base: null,
                    includeAbsolute: false,
                },
                compilerOptions: {
                    isCustomElement: (tag) => ['swiper-slide', 'swiper-container'].includes(tag)
                }
            },
        }),
        inject({
            Buffer: ['buffer', 'Buffer'],
        }),
    ],

    resolve: {
        alias: {
            util: 'util/',
            buffer: 'buffer/',
            stream: 'stream-browserify',
            http: 'http-browserify',
            https: 'https-browserify',
        },
    },

    optimizeDeps: {
        include: ['color', 'mersenne-twister', 'buffer', 'util', 'stream', 'http', 'https'],
        allowNodeBuiltins: ['stream'],
    },

    define: {
        global: {}, // Define 'global' for browser compatibility
    },
});
