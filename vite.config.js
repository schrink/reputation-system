import {defineConfig} from 'vite';
import laravel from 'laravel-vite-plugin';
import vue from '@vitejs/plugin-vue';
import {nodePolyfills} from 'vite-plugin-node-polyfills';

export default defineConfig({
    theme:{
        extend:{
            screens:{
                'xs':'540px'
            }
        }
    },
    plugins: [
        laravel({
            input: [
                'resources/css/nova-custom.css',
                'resources/js/app.js',
                'resources/css/app.css',
                'resources/js/wallet-sign.js'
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
                    isCustomElement: (tag) => ['swiper-slide', 'swiper-container', 'appkit-connect-button', 'appkit-account-button'].includes(tag)
                }
            },
        }),
        nodePolyfills({
            protocolImports: true, // Enables protocol imports for Node modules
        }),
    ],
    resolve: {
        alias: {
            // Use polyfill paths for browser compatibility
            // process: 'rollup-plugin-node-polyfills/polyfills/process-es6',
            // buffer: 'rollup-plugin-node-polyfills/polyfills/buffer-es6',
        },
    },
    build: {
        commonjsOptions: {
            transformMixedEsModules: true, // Enables compatibility with mixed modules
        },
        rollupOptions: {
            external: [], // Avoid marking essential modules like Vue as external
            output: {
                manualChunks: (id) => {
                    if (id.includes('node_modules')) {
                        if (id.includes('ethers')) return 'ethers';
                        if (id.includes('viem')) return 'viem';
                        if (id.includes('@reown/appkit')) return 'appkit';
                        if (id.includes('@harmoniclabs')) return 'crypto';
                        if (id.includes('ox')) return 'ox';
                        return 'vendor';
                    }
                }
            }
        },
        chunkSizeWarningLimit: 2000,
        minify: false
    },
    define: {
        'window.LIT_DEV_MODE': false,
        global: 'globalThis', // For Node compatibility in the browser
    },
    optimizeDeps: {
        include: ['color', 'mersenne-twister'],
        // @ts-ignore
        allowNodeBuiltins: ['stream']
    }
});
