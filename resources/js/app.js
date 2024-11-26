import './bootstrap';
import '../css/fonts.css';
import '../css/app.css';

import Bugsnag from '@bugsnag/js';
import BugsnagPluginVue from '@bugsnag/plugin-vue';

window.global = window;
import {Buffer} from 'buffer';

window.Buffer = Buffer;

import {createApp, h} from 'vue';
import {createInertiaApp} from '@inertiajs/vue3';
import {resolvePageComponent} from 'laravel-vite-plugin/inertia-helpers';
import {ZiggyVue} from '../../vendor/tightenco/ziggy';
import FloatingVue from 'floating-vue';
import 'floating-vue/dist/style.css';
// import function to register Swiper custom elements
import { register } from 'swiper/element/bundle';

// register Swiper custom elements
register();

// Import Reown AppKit dependencies
import {createAppKit} from '@reown/appkit/vue';
import {EthersAdapter} from '@reown/appkit-adapter-ethers';
import {defineChain} from '@reown/appkit/networks';

const metadata = {
    name: 'Apex Fusion',
    description: 'ApexFusion RepSys',
    url: 'https://reputation.apexfusion.org',
    icons: ['https://reputation.apexfusion.org/favicon.ico'],
};

const nexusTestnet = defineChain({
    id: 9070, // Chain ID
    name: 'Nexus Testnet',
    chainNamespace: 'eip155',
    caipNetworkId: 'eip155:9070',
    rpcUrls: {
        default: {
            http: ['https://rpc.nexus.testnet.apexfusion.org/'],
            webSocket: [],
        },
    },
    nativeCurrency: {
        name: 'tAP3X',
        symbol: 'tAP3X',
        decimals: 18,
    },
    blockExplorers: {
        default: {
            name: 'Nexus Explorer',
            url: 'https://explorer.nexus.testnet.apexfusion.org',
        },
    },
    contracts: {},
});

const projectId = '8fc1d5803629addfa1302f5091d63b56';

createAppKit({
    adapters: [new EthersAdapter()],
    networks: [nexusTestnet],
    defaultNetwork: nexusTestnet,
    metadata,
    projectId,
    customWallets: [
        {
            desktop_link: "",
            id: "custom",
            image_url: "",
            mobile_link: "route3wallet://",
            name: "route3wallet",
            webapp_link: "",
            app_store: "https://apps.apple.com/us/app/route3-wallet/id6737125674",
        },
    ],
    debug: false,
    featuredWalletIds: [],
    features: {
        email: false,
        socials: [],
        emailShowWallets: false, // default is true
    },
});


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
    resolve: (name) =>
        resolvePageComponent(`./Pages/${name}.vue`, import.meta.glob('./Pages/**/*.vue')),
    setup({el, App, props, plugin}) {
        const app = createApp({render: () => h(App, props)})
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

        app.mount(el);
    },
    progress: {
        color: '#4B5563',
    },
});
