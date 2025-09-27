import { defineConfig, splitVendorChunkPlugin } from 'vite';
import laravel from 'laravel-vite-plugin';
import vue from '@vitejs/plugin-vue';
import { nodePolyfills } from 'vite-plugin-node-polyfills';

export default defineConfig({
    theme: {
        extend: {
            screens: {
                xs: '540px',
            },
        },
    },
    plugins: [
        laravel({
            input: [
                'resources/css/nova-custom.css',
                'resources/js/app.js',
                'resources/css/app.css',
                'resources/js/wallet-sign.js',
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
                    isCustomElement: (tag) =>
                        ['swiper-slide', 'swiper-container', 'appkit-connect-button', 'appkit-account-button'].includes(tag),
                },
            },
        }),
        nodePolyfills({
            protocolImports: true,
        }),
        splitVendorChunkPlugin(),
    ],
    resolve: {
        alias: {},
    },
    build: {
        commonjsOptions: {
            transformMixedEsModules: true,
        },
        chunkSizeWarningLimit: 2000,
        minify: false,
    },
    define: {
        'window.LIT_DEV_MODE': false,
        global: 'globalThis',
    },
    /* server: {
        https: {
            key: process.env.VITE_DEV_SERVER_KEY,
            cert: process.env.VITE_DEV_SERVER_CERT,
        },
        host: true,
        port: 5173,
    }, */
    optimizeDeps: {
        include: ['color', 'mersenne-twister', 'tslib'],
        allowNodeBuiltins: ['stream'],
    },
});