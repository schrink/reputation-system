import './bootstrap';
import '../css/fonts.css';
import '../css/app.css';
import { appKit } from './utils/reownAppkit';
import Bugsnag from '@bugsnag/js';
import BugsnagPluginVue from '@bugsnag/plugin-vue';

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
const bugsnagApiKey = import.meta.env.VITE_BUGSNAG_API_KEY;

let bugsnagVue = null;

if (bugsnagApiKey) {
    Bugsnag.start({
        apiKey: bugsnagApiKey,
        plugins: [new BugsnagPluginVue()],
    });
    bugsnagVue = Bugsnag.getPlugin('vue');
}

createInertiaApp({
    title: (title) => `${title} - ${appName}`,
    resolve: (name) => resolvePageComponent(`./Pages/${name}.vue`, import.meta.glob('./Pages/**/*.vue')),
    setup({ el, App, props, plugin }) {
        const app = createApp({ render: () => h(App, props) })
            .use(plugin)
            .use(ZiggyVue)
            .use(FloatingVue, {
                themes: {
                    'my-theme': {
                        $extend: 'tooltip',
                    },
                },
            });

        if (bugsnagVue) {
            bugsnagVue.installVueErrorHandler(app);
        }

        app.config.globalProperties.$appKit = appKit;
        app.mount(el);
    },
    progress: {
        color: '#4B5563',
    },
});

