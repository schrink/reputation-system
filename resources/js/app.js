import './bootstrap';
import '../css/fonts.css';
import '../css/app.css';


window.LIT_DEV_MODE = false;
import Bugsnag from '@bugsnag/js';
import BugsnagPluginVue from '@bugsnag/plugin-vue';
import BugsnagPerformance from '@bugsnag/browser-performance'

window.global = window;
import {Buffer} from 'buffer';

window.Buffer = Buffer;

import {createApp, h} from 'vue';
import {createInertiaApp, router} from '@inertiajs/vue3';
import {resolvePageComponent} from 'laravel-vite-plugin/inertia-helpers';
import {ZiggyVue} from '../../vendor/tightenco/ziggy';
import FloatingVue from 'floating-vue';
import 'floating-vue/dist/style.css';
import {register} from 'swiper/element/bundle';
import AppContainer from './Layouts/AppContainer.vue';

register();

// Import Reown AppKit dependencies
import {createAppKit} from '@reown/appkit/vue';
import {EthersAdapter} from '@reown/appkit-adapter-ethers';
import {defineChain} from '@reown/appkit/networks';
import {createSIWEConfig, formatMessage, getAddressFromMessage} from '@reown/appkit-siwe';


import Vue3Toastify from 'vue3-toastify';
import 'vue3-toastify/dist/index.css';


const metadata = {
    name: 'Apex Fusion',
    description: 'ApexFusion RepSys',
    url: 'https://reputation.apexfusion.org',
    icons: ['https://reputation.apexfusion.org/sample-profile.png'],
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


const siweConfig = createSIWEConfig({
    getMessageParams: async () => {
        return {
            domain: window.location.host,
            uri: window.location.origin,
            chains: [nexusTestnet.id],
            statement: 'Sign in to Apex Fusion Reputation System',
        };
    },
    createMessage: ({address, ...args}) => formatMessage(args, address),
    getNonce: async () => {
        console.log('Fetching nonce');
        const response = await fetch('/siwe/nonce', {method: 'GET'});
        const {nonce} = await response.json();
        console.log('Nonce:', nonce);
        return nonce;
    },
    getSession: async () => {
        const response = await fetch('/login/session', {method: 'GET'});

        return response.ok ? response.json() : null;
    },
    verifyMessage: async ({message, signature}) => {
        console.log('Verifying message via backend...');
        const address = getAddressFromMessage(message);
        
        // Check for intended redirect URL in localStorage
        const intendedRedirect = localStorage.getItem('intendedRedirect');
        const requestData = {
            message,
            signature,
            address
        };

        if (intendedRedirect) {
            requestData.intended_redirect = intendedRedirect;
            console.log('Found intendedRedirect in localStorage, adding to request:', intendedRedirect);
            localStorage.removeItem('intendedRedirect'); // Remove immediately after reading
        }

        try {
            const response = await axios.post('/login/wallet', requestData); // Use updated requestData

            if (response.data.status && response.data.redirect_url) {
                window.authRedirectUrl = response.data.redirect_url;
                window.isNewUser = response.data.is_new_user;
                console.log('Backend verification success, redirect URL stored:', window.authRedirectUrl);
                return true; // Signal success to AppKit
            } else {
                console.error("Backend verification failed or redirect URL missing:", response.data?.message);
                window.authRedirectUrl = null; // Clear any previous URL
                window.isNewUser = null;
                // If verification failed and we had an intended redirect, maybe re-add it?
                // Or assume the user needs to retry the action anyway.
                return false; // Signal failure
            }
        } catch (error) {
            console.error("Error during backend verification:", error);
            window.authRedirectUrl = null; // Clear any previous URL
            window.isNewUser = null;
             // If verification failed and we had an intended redirect, maybe re-add it?
            // Or assume the user needs to retry the action anyway.
            return false; // Signal failure
        }
    },
    onSignIn: async (session) => {
        console.log('Wallet connect/sign-in process complete.');
        if (window.authRedirectUrl) {
            const targetUrl = window.authRedirectUrl;
            console.log(`Redirecting browser via window.location.href to: ${targetUrl}`);

            // Clean up global variables before redirecting
            window.authRedirectUrl = null;
            window.isNewUser = null;

            // Use full browser navigation for OAuth redirects or external URLs
            window.location.href = targetUrl;

            // Don't use router.visit for the OAuth flow:
            // router.visit(targetUrl, { preserveState: false });

        } else {
            // Fallback if something went wrong during verifyMessage or no URL was stored
            console.warn('No redirect URL was stored after sign in. Falling back to Inertia visit for dashboard.');
            // For internal fallbacks like dashboard, router.visit is okay
            router.visit('/dashboard'); // Your default fallback route
        }
    },
    signOut: async () => {
        console.log('Signing out');
        // await axios.get('/logout/session');
        // window.location.href = '/';
    },
});
        
const appKit = createAppKit({
    adapters: [new EthersAdapter()],
    networks: [nexusTestnet],
    defaultNetwork: nexusTestnet,
    metadata,
    projectId,
    siweConfig,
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
    privacyPolicyUrl: 'https://reputation.apexfusion.org/privacy-policy',
    termsConditionsUrl: 'https://reputation.apexfusion.org/terms-of-service',
    features: {
        email: false,
        socials: [],
        emailShowWallets: false,
        swaps: false,
        onramp: false,
        legalCheckbox: true,
    },
    themeVariables: {
        '--w3m-accent': '#F25041',
        '--w3m-border-radius-master': '1px',
    }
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
    BugsnagPerformance.start(bugsnagApiKey)
}


createInertiaApp({
    title: (title) => `${title} - ${appName}`,
    resolve: (name) =>
        resolvePageComponent(`./Pages/${name}.vue`, import.meta.glob('./Pages/**/*.vue')),
    setup({el, App, props, plugin}) {
        const app = createApp({
            render: () => h(AppContainer, null, {
                default: () => h(App, props)
            })
        })
            .use(plugin)
            .use(ZiggyVue)
            .use(FloatingVue, {
                themes: {
                    'my-theme': {
                        $extend: 'tooltip',
                    },
                },
            })
            .use(
                Vue3Toastify,
                {
                    autoClose: 3000,
                    // ...
                }
            )

        if (bugsnagVue) {
            bugsnagVue.installVueErrorHandler(app);
        }

        app.mount(el);
    },
    progress: {
        // color: '#4B5563',
        color: '#657285',
    },
});




