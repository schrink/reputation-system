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


const ws = new WebSocket("wss://ws.reputation.apexfusion.org/app/bsts290awgm5sleshjvg?protocol=7&client=js&version=8.4.0-rc2&flash=false");

ws.onerror = function (event) {
    console.error("WebSocket error:", event);
};

ws.onopen = function () {
    console.log("WebSocket connection established!");
};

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
        console.log('Verifying message');
        const address = getAddressFromMessage(message);

        const response = await axios.post('/login/wallet', {
            message,
            signature,
            address
        });
        return response.data.status;

    },
    onSignIn: async (session) => {
        console.log('Signing in');
        const response = await axios.get('/login/session');
        console.log(response.data.is_new_user);
        if (response.data.is_new_user) {
            window.location.href = '/login/create-account';
        } else {

            router.visit('/dashboard');
            //  window.location.href = '/dashboard';
        }
    },
    signOut: async () => {
        console.log('Signing out');
        // await axios.get('/logout/session');
        // window.location.href = '/';
    },
});


(function () {
    function sleep(ms) {
        return new Promise(resolve => setTimeout(resolve, ms < 0 ? 0 : ms));
    }
    
    // creating loader 
    const el = document.createElement('div')
    el.classList.add('w-full', 'h-full','flex','items-center','justify-center','absolute','inset-0')
    el.style = "z-index:1000000000000;background:rgba(0,0,0,0.5)"
    el.setAttribute('id','loading-element-added')
    el.innerHTML = "<h1 class='text-xl font-bold'>Loading...</h1>"

    let timerRef;
    let timePassed = 0;
    const ms_before_showing_loader = 400 // "grace period" where we will not show the user a loading screen as there is no need
    const ms_minimum_time_to_show_loader  = 400
    
    const startTimer = () =>{
        return setInterval(function(){
            // console.log(timePassed)
            timePassed+= 50
            
            if(timePassed >= ms_before_showing_loader && !document.querySelector('#loading-element-added')){
                document.querySelector('body').appendChild(el)
            }
        },50)
    }
    
    const stopTimer = () => {
        clearInterval(timerRef)
        timerRef = undefined
        timePassed = 0
    }
    
    // when user starts re-navigating to another screen
    router.on('start',()=> {
        if(!timerRef) timerRef = startTimer()
        })
    
    // when navigating to another screen ends
    router.on('finish',async ()=> {
        if(timePassed >= ms_before_showing_loader){ // if the loader was shown
            const ms_time_loader_was_shown = timePassed - ms_before_showing_loader;

            if(ms_time_loader_was_shown  <  ms_minimum_time_to_show_loader){ // if the loader was shown for less than the minimum duration...
                await sleep(ms_minimum_time_to_show_loader - ms_time_loader_was_shown)
            }
        }
        if(el) el.remove()
        if(timerRef) stopTimer()
    })
}())
        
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
        const app = createApp({render: () => h(App, props)})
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
        color: '#4B5563',
    },
});




