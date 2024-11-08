import './bootstrap';
import '../css/fonts.css';
import '../css/app.css';

window.global = window;
import {Buffer} from 'buffer';

window.Buffer = Buffer;

import {createApp, h} from 'vue';
import {createInertiaApp} from '@inertiajs/vue3';
import {resolvePageComponent} from 'laravel-vite-plugin/inertia-helpers';
import {ZiggyVue} from '../../vendor/tightenco/ziggy';
import FloatingVue from 'floating-vue'
import 'floating-vue/dist/style.css'
// FloatingVue.options.themes.tooltip.trigger = 'click';

// import function to register Swiper custom elements
import { register } from 'swiper/element/bundle';
// register Swiper custom elements
register();

const appName = import.meta.env.VITE_APP_NAME || 'Laravel';

createInertiaApp({
    title: (title) => `${title} - ${appName}`,
    resolve: (name) => resolvePageComponent(`./Pages/${name}.vue`, import.meta.glob('./Pages/**/*.vue')),
    setup({el, App, props, plugin}) {
        return createApp({render: () => h(App, props)})
            .use(plugin)
            .use(ZiggyVue)
            .use(FloatingVue, {
                themes: {
                    'my-theme': {
                        $extend: 'tooltip',
                        // Other options (see the 'Global options' section)
                    },
                },
            })
            .mount(el);
    },
    progress: {
        color: '#4B5563',
    },
});

