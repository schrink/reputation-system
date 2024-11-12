import {defineConfig} from 'vite';
import laravel from 'laravel-vite-plugin';
import vue from '@vitejs/plugin-vue';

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

    ],

    optimizeDeps: {
        include: ['color', 'mersenne-twister'],
        // @ts-ignore
        allowNodeBuiltins: ['stream']
    }
});
