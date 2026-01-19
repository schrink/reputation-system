import './bootstrap';
import '../css/fonts.css';
import '../css/app.css';

// Bugsnag imports
import Bugsnag from '@bugsnag/js';
import BugsnagPluginVue from '@bugsnag/plugin-vue';
import BugsnagPerformance from '@bugsnag/browser-performance';

// ==========================================
// OAUTH + WALLET CONNECT COEXISTENCE SOLUTION
// ==========================================
// Note: OAuth URL remembering is now handled in HTML head for early execution.
// The backend is now the single source of truth for the final redirect URL.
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
    url: window.location.origin, // Use current domain (local or production)
    icons: [window.location.origin + '/sample-profile.png'],
};

const nexusMainnet = defineChain({
    id: 9069, // Chain ID - Nexus Mainnet
    name: 'Nexus Mainnet',
    chainNamespace: 'eip155',
    caipNetworkId: 'eip155:9069',
    rpcUrls: {
        default: {
            http: ['https://rpc.nexus.mainnet.apexfusion.org/'],
            webSocket: [],
        },
    },
    nativeCurrency: {
        name: 'AP3X',
        symbol: 'AP3X',
        decimals: 18,
    },
    blockExplorers: {
        default: {
            name: 'Nexus Explorer',
            url: 'https://explorer.nexus.mainnet.apexfusion.org',
        },
    },
    contracts: {},
});

const projectId = '8fc1d5803629addfa1302f5091d63b56';

// Only initialize AppKit for reputation system domain
let appKit = null;
if (window.location.hostname === 'reputation.apexfusion.org') {
    appKit = createAppKit({
    adapters: [new EthersAdapter()],
    networks: [nexusMainnet],
    defaultNetwork: nexusMainnet,
    metadata,
    projectId,
    // siweConfig, // DISABLED - Using SIWX in version 1.7.x, cannot use both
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
    debug: false, // Enable debug to see more info
    featuredWalletIds: [],
    privacyPolicyUrl: 'https://reputation.apexfusion.org/privacy-policy',
    termsConditionsUrl: 'https://reputation.apexfusion.org/terms-of-service',
    enableNetworksView: false, // Disable network view which might help
    features: {
        email: false, // No email login
        socials: ['google', 'apple'], // Only Google and Apple social login
        emailShowWallets: true,
        swaps: false,
        onramp: false,
        legalCheckbox: true,
    },
    themeVariables: {
        '--w3m-accent': '#F25041',
        '--w3m-border-radius-master': '1px',
    }
});

// Make AppKit globally accessible
window.appKit = appKit;
} else {
    console.log('Wallet Connect disabled for domain:', window.location.hostname);
}

// Remove Reown/AppKit "UX by" branding that lives inside shadow DOM
function hideAppKitBrandingOnce() {
    try {
        const selectors = ['wui-ux-by-reown', 'a[data-testid="ux-branding-reown"]'];

        const hideInRoot = (root) => {
            if (!root || !root.querySelectorAll) return false;
            let removedAny = false;
            for (const selector of selectors) {
                const nodes = root.querySelectorAll(selector);
                if (nodes && nodes.length) {
                    nodes.forEach((el) => {
                        try {
                            el.remove();
                        } catch (_) {
                            try { el.style.setProperty('display', 'none', 'important'); } catch (__){/* ignore */}
                        }
                        removedAny = true;
                    });
                }
            }
            return removedAny;
        };

        let removed = false;
        removed = hideInRoot(document) || removed;

        const shadowHosts = Array.from(document.querySelectorAll('w3m-modal, appkit-modal'));
        for (const host of shadowHosts) {
            const root = host && (host.shadowRoot || host);
            removed = hideInRoot(root) || removed;
            // Also scan one level deeper for nested components with their own shadow roots
            if (root && root.querySelectorAll) {
                const nestedHosts = root.querySelectorAll('*');
                nestedHosts.forEach((el) => {
                    if (el && el.shadowRoot) {
                        removed = hideInRoot(el.shadowRoot) || removed;
                    }
                });
            }
        }

        return removed;
    } catch (_) {
        return false;
    }
}

function scheduleHideAppKitBranding() {
    let attempts = 0;
    const maxAttempts = 100; // ~10s total
    const intervalMs = 100;
    const intervalId = setInterval(() => {
        attempts += 1;
        const removed = hideAppKitBrandingOnce();
        if (removed || attempts >= maxAttempts) {
            clearInterval(intervalId);
        }
    }, intervalMs);
}

// Run once on load in case modal is already present
scheduleHideAppKitBranding();

// ==========================================
// CENTRALIZED EVENT HANDLING
// ==========================================

// This flag prevents duplicate event handling
let loginInProgress = false;

// Only setup event handling if AppKit is initialized
if (appKit) {
    appKit.subscribeEvents((event) => {
    try {
        console.log('🔔 AppKit Event:', JSON.parse(JSON.stringify(event)));
    } catch (_) {
        console.log('🔔 AppKit Event (raw):', event);
    }

    const eventType = event?.data?.event || event?.type;
    if (eventType === 'MODAL_OPEN') {
        scheduleHideAppKitBranding();
    }
    const properties = event?.data?.properties || {};

    // --- Primary Handler for Social Login ---
    if (eventType === 'SOCIAL_LOGIN_SUCCESS') {
        if (loginInProgress) return;
        loginInProgress = true;
        
        const provider = properties.provider || 'unknown';
        console.log(`🔥 SOCIAL_LOGIN_SUCCESS event detected for provider: ${provider}`);
        handleSocialLoginSuccess(provider);
        return;
    }

    // --- Handler for All Other Connection Types ---
    if ((eventType === 'ACCOUNT_CONNECTED' || eventType === 'CONNECT_SUCCESS') && !loginInProgress) {
        loginInProgress = true;

        if (!appKit) {
            console.warn('Connection event fired but AppKit not initialized');
            loginInProgress = false;
            return;
        }

        const address = appKit.getAddress && appKit.getAddress();
        if (!address) {
            console.warn('Connection event fired, but no address found.');
            loginInProgress = false;
            return;
        }

        const connectorName = properties.connector?.name?.toLowerCase() || '';
        const isGoogle = connectorName.includes('google');
        const isApple = connectorName.includes('apple');
        const isSocial = isGoogle || isApple;

        if (isSocial) {
            const provider = isGoogle ? 'google' : 'apple';
            console.log(`✅ Fallback: Social login detected via connector: ${provider}`);
            handleSocialLoginSuccess(provider);
        } else {
            console.log(`✅ Wallet connection detected via connector: ${connectorName || 'unknown'}`);
            handleRegularWalletLogin(address);
        }
    }
});
}

/**
 * Checks the current window URL to see if it's an OAuth authorization request.
 * Laravel's intended URL system will handle session storage automatically.
 * @returns {string|null} The full OAuth URL if it matches, otherwise null.
 */
function getIntendedRedirectUrl() {
    if (window.location.pathname.startsWith('/oauth/authorize')) {
        console.log('Found OAuth intent URL directly from window.location:', window.location.href);
        return window.location.href;
    }
    return null;
}

async function handleSocialLoginSuccess(provider) {
    try {
        if (!appKit) {
            console.warn('handleSocialLoginSuccess: AppKit not initialized');
            loginInProgress = false;
            return;
        }

        const address = appKit.getAddress && appKit.getAddress();
        if (!address) {
            console.warn('handleSocialLoginSuccess: no address found');
            loginInProgress = false;
            return;
        }

        console.log('🌟 Processing SOCIAL_LOGIN_SUCCESS for provider:', provider, 'address:', address);

        const uniqueEmail = `social-${provider}-${address.slice(2, 8)}-${Date.now()}@universal.wallet`;
        const intendedRedirect = getIntendedRedirectUrl();
        
        const requestData = {
            email: uniqueEmail,
            social_provider: provider,
            universal_wallet_address: address,
            auth_method: 'social'
        };

        // Attach client timezone diagnostics
        try {
            requestData.client_tz_offset_minutes = new Date().getTimezoneOffset();
            requestData.client_local_date = (function () {
                const d = new Date();
                const yyyy = d.getFullYear();
                const mm = String(d.getMonth() + 1).padStart(2, '0');
                const dd = String(d.getDate()).padStart(2, '0');
                return `${yyyy}-${mm}-${dd}`;
            })();
        } catch (_) {
            // ignore tz capture failures
        }

        if (intendedRedirect) {
            requestData.intended_redirect = intendedRedirect;
            console.log('🎯 Adding intended_redirect to social login request:', intendedRedirect);
        }

        await ensureCsrfCookie();
        const response = await axios.post('/login/social', requestData, buildAxiosConfig());

        if (response.data.status && response.data.redirect_url) {
            console.log('🎉 Social login successful! Redirecting to URL from backend:', response.data.redirect_url);
            window.location.href = response.data.redirect_url;
        } else {
            loginInProgress = false;
        }
    } catch (error) {
        console.error('❌ Error processing social login success:', error);
        loginInProgress = false;
    }
}

async function handleRegularWalletLogin(address) {
    try {
        if (!appKit) {
            console.warn('handleRegularWalletLogin: AppKit not initialized');
            loginInProgress = false;
            return;
        }

        console.log('🔐 Attempting SIWE verification for wallet:', address);

        const nonceResponse = await fetch('/siwe/nonce', {method: 'GET'});
        const {nonce} = await nonceResponse.json();

        const message = `Apex Fusion wants you to sign in with your Ethereum account:\n${address}\n\nSign in to Apex Fusion Reputation System\n\nURI: ${window.location.origin}\nVersion: 1\nChain ID: 9069\nNonce: ${nonce}\nIssued At: ${new Date().toISOString()}`;

        const provider = appKit.getWalletProvider && appKit.getWalletProvider();
        if (!provider) throw new Error('No wallet provider available');
        
        const signature = await provider.request({ method: 'personal_sign', params: [message, address] });
        
        const intendedRedirect = getIntendedRedirectUrl();
        const requestData = { message, signature, address };

        // Attach client timezone diagnostics
        try {
            requestData.client_tz_offset_minutes = new Date().getTimezoneOffset();
            requestData.client_local_date = (function () {
                const d = new Date();
                const yyyy = d.getFullYear();
                const mm = String(d.getMonth() + 1).padStart(2, '0');
                const dd = String(d.getDate()).padStart(2, '0');
                return `${yyyy}-${mm}-${dd}`;
            })();
        } catch (_) {
            // ignore tz capture failures
        }

        if (intendedRedirect) {
            requestData.intended_redirect = intendedRedirect;
            console.log('🎯 Adding intended_redirect to wallet login request:', intendedRedirect);
        }

        await ensureCsrfCookie();
        const verifyResponse = await axios.post('/login/wallet', requestData, buildAxiosConfig());
        
        if (verifyResponse.data.status && verifyResponse.data.redirect_url) {
            console.log('🎉 Wallet login successful! Redirecting to URL from backend:', verifyResponse.data.redirect_url);
            window.location.href = verifyResponse.data.redirect_url;
        } else {
            loginInProgress = false;
        }
    } catch (error) {
        console.error('❌ Wallet login failed:', error);
        loginInProgress = false;
    }
}

// helper
function buildAxiosConfig() {
    let token = null;

    const cookieMatch = document.cookie.match(/XSRF-TOKEN=([^;]+)/);
    if (cookieMatch) {
        try {
            token = decodeURIComponent(cookieMatch[1]);
        } catch (_) {
            token = cookieMatch[1];
        }
    }

    if (!token) {
        const meta = document.querySelector('meta[name="csrf-token"]');
        token = meta ? meta.getAttribute('content') : null;
    }

    const cfg = { withCredentials: true };
    if (token) {
        cfg.headers = { 'X-XSRF-TOKEN': token };
    }
    return cfg;
}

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

// Dummy placeholder to prevent ReferenceError after rollback; does nothing.
function ensureCsrfCookie() {
    return Promise.resolve();
}

createInertiaApp({
    title: (title) => {
        const isLocal = import.meta.env.VITE_APP_ENV === 'local';
        const baseTitle = `${title} - ${appName}`;
        return isLocal ? `🧪 ${baseTitle}` : baseTitle;
    },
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




