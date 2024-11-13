import {defineConfig} from 'vite';
import laravel from 'laravel-vite-plugin';
import vue from '@vitejs/plugin-vue';
import {nodePolyfills} from 'vite-plugin-node-polyfills';

export default defineConfig({
    plugins: [
        laravel({
            input: [
                'resources/css/nova-custom.css',
                'resources/js/app.js',
                'resources/css/app.css',
            ],
            refresh: true,
        }),
        vue(),
        nodePolyfills({
            protocolImports: true,
        }),
    ],
    resolve: {
        alias: {
            process: 'rollup-plugin-node-polyfills/polyfills/process-es6',
            buffer: 'rollup-plugin-node-polyfills/polyfills/buffer-es6',
        },
    },
    define: {
        global: 'globalThis',
    },
});
