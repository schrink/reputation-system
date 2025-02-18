import {defineConfig} from 'vite';
import laravel from 'laravel-vite-plugin';
import vue from '@vitejs/plugin-vue';
import {nodePolyfills} from 'vite-plugin-node-polyfills';
import {visualizer} from 'rollup-plugin-visualizer';
import viteCompression from 'vite-plugin-compression';

export default defineConfig({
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
            protocolImports: true,
        }),
        // visualizer({
        //     open: true,
        //     gzipSize: true,
        //     brotliSize: true,
        // }),
        viteCompression({
            algorithm: 'brotliCompress',
        })
    ],
    resolve: {
        alias: {
            // process: 'rollup-plugin-node-polyfills/polyfills/process-es6',
            // buffer: 'rollup-plugin-node-polyfills/polyfills/buffer-es6',
        },
    },
    build: {
        sourcemap: false,
        chunkSizeWarningLimit: 1500,
        commonjsOptions: {
            transformMixedEsModules: true,
        },
        rollupOptions: {
            output: {
                manualChunks(id) {
                    if (id.includes('node_modules')) {
                        if (id.includes('vue')) {
                            return 'vue';
                        }
                        if (id.includes('@emurgo/cardano-serialization-lib-asmjs-gc')) {
                            return 'cardano-serialization';
                        }
                        if (id.includes('video.js')) {
                            return 'videojs';
                        }
                        if (id.includes('confetti')) {
                            return 'confetti';
                        }
                        if (id.includes('ox')) {
                            return 'ox';
                        }
                        return 'vendor';
                    }
                },
                chunkFileNames: 'assets/[name]-[hash].js',
            }
        },
    },
    define: {
        'window.LIT_DEV_MODE': false,
        global: 'globalThis',
    },
    optimizeDeps: {
        include: [
            'color',
            'mersenne-twister',
            'vue',
            'video.js',
            'confetti',
            'ox'
        ],
        exclude: [
            'vm-browserify' //if not needed
        ]
    }
});
