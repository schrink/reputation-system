import './bootstrap';
import '../css/fonts.css';
import '../css/app.css';

// ==========================================
// OAUTH + WALLET CONNECT COEXISTENCE SOLUTION
// ==========================================

// 1. Remember original OAuth URL before WC can overwrite it
(function rememberIntended() {
  if (!localStorage.getItem('intendedRedirect') && location.pathname.startsWith('/oauth')) {
    localStorage.setItem('intendedRedirect', location.href);
    console.log('🔒 OAuth URL remembered:', location.href);
    console.log('🔒 localStorage now contains:', localStorage.getItem('intendedRedirect'));
  } else {
    console.log('🔍 Not remembering URL:', {
      hasExisting: !!localStorage.getItem('intendedRedirect'),
      currentPath: location.pathname,
      isOAuth: location.pathname.startsWith('/oauth'),
      currentHref: location.href
    });
  }
})();

// 2. If we're back on /?connect=true, restore the original OAuth URL
(function restoreOnConnect() {
  const url = new URL(location.href);
  const intended = localStorage.getItem('intendedRedirect');
  if (url.searchParams.get('connect') === 'true' && intended) {
    console.log('🔄 Restoring OAuth URL from:', location.href, 'to:', intended);
    localStorage.removeItem('intendedRedirect');
    // Remove connect param to prevent WC from looping
    url.searchParams.delete('connect');
    location.replace(intended);
    return; // Stop execution here
  }
})();

// 3. Helper function to check and handle intended redirect after successful login
function handleIntendedRedirect() {
  const stored = localStorage.getItem('intendedRedirect');
  if (stored) {
    console.log('🎯 Found intended redirect, redirecting to:', stored);
    localStorage.removeItem('intendedRedirect');
    window.location.href = stored;
    return true; // Signal that redirect was handled
  }
  return false; // No intended redirect found
}

// ==========================================
// END OAUTH + WALLET CONNECT SOLUTION
// ==========================================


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
    url: window.location.origin, // Use current domain (local or production)
    icons: [window.location.origin + '/sample-profile.png'],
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

// COMMENTED OUT - Using new event-based approach with AppKit 1.7.x
/*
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
        const currentPath = window.location.pathname;
        const userIdMeta = document.querySelector('meta[name="user-id"]');
        const csrfMeta = document.querySelector('meta[name="csrf-token"]');
        const isLoggedIn = (
            userIdMeta !== null ||
            window.Laravel?.user !== undefined ||
            document.body.classList.contains('logged-in')
        );
        
        console.log('🎯 GET NONCE CALLED');
        console.log('🔍 Current path:', currentPath);
        console.log('🔍 User ID meta exists:', userIdMeta !== null, 'value:', userIdMeta?.content);
        console.log('🔍 CSRF meta exists:', csrfMeta !== null);
        console.log('🔍 Laravel user:', window.Laravel?.user);
        console.log('🔍 Body classes:', document.body.className);
        console.log('🔍 Is logged in (computed):', isLoggedIn);
        console.log('🔍 Stack trace:', new Error().stack);
        
        if (isLoggedIn) {
            console.log('🚫 BLOCKING NONCE - User already authenticated via regular login');
            console.log('🚫 Returning fake nonce to prevent SIWE verification');
            return 'SOCIAL_LOGIN_BYPASS_NONCE'; // Return fake nonce instead of throwing
        }
        
        console.log('✅ Proceeding with nonce generation for regular wallet');
        const response = await fetch('/siwe/nonce', {method: 'GET'});
        const {nonce} = await response.json();
        console.log('✅ Nonce generated:', nonce);
        return nonce;
    },
    getSession: async () => {
        const response = await fetch('/login/session', {method: 'GET'});

        return response.ok ? response.json() : null;
    },
    verifyMessage: async ({message, signature}) => {
        const currentPath = window.location.pathname;
        const userIdMeta = document.querySelector('meta[name="user-id"]');
        const csrfMeta = document.querySelector('meta[name="csrf-token"]');
        const isLoggedIn = (
            userIdMeta !== null ||
            window.Laravel?.user !== undefined ||
            document.body.classList.contains('logged-in')
        );
        
        console.log('🔐 VERIFY MESSAGE CALLED');
        console.log('🔍 Current path:', currentPath);
        console.log('🔍 User ID meta exists:', userIdMeta !== null, 'value:', userIdMeta?.content);
        console.log('🔍 CSRF meta exists:', csrfMeta !== null);
        console.log('🔍 Laravel user:', window.Laravel?.user);
        console.log('🔍 Body classes:', document.body.className);
        console.log('🔍 Is logged in (computed):', isLoggedIn);
        console.log('🔍 Message:', message);
        console.log('🔍 Stack trace:', new Error().stack);
        
        if (isLoggedIn) {
            console.log('🚫 BLOCKING VERIFY MESSAGE - User already authenticated via regular login');
            console.log('🚫 Returning true to skip SIWE verification');
            return true; // Skip SIWE verification but return success
        }
        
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
            await ensureCsrfCookie();
            const response = await axios.post('/login/wallet', requestData, buildAxiosConfig());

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
        console.log('🚀 ONSIGNIN CALLBACK TRIGGERED');
        window.onSignInWasCalled = true; // Mark that onSignIn was called
        
        console.log('📦 Full session object:', JSON.stringify(session, null, 2));
        console.log('📦 Session keys:', session ? Object.keys(session) : 'session is null');
        console.log('📦 Session type:', typeof session);
        
        // Log all potential social login indicators
        if (session) {
            console.log('🔍 Detailed social login indicators:', {
                email: session.email,
                socialProvider: session.socialProvider,
                social_provider: session.social_provider,
                connector: session.connector,
                connectorName: session.connector?.name,
                connectorType: session.connector?.type,
                connectorId: session.connector?.id,
                address: session.address,
                hasWallet: !!session.wallet,
                walletInfo: session.wallet,
                // Check all possible social indicators
                hasAnyEmail: !!session.email,
                hasAnySocialProvider: !!(session.socialProvider || session.social_provider),
                connectorNameLower: session.connector?.name?.toLowerCase(),
                connectorTypeLower: session.connector?.type?.toLowerCase(),
                // Raw session for debugging
                rawSession: session
            });
        }
        
        // Enhanced social login detection (more comprehensive)
        const isSocialLogin = session && (
            // Check for email/social provider
            session.email ||
            session.socialProvider ||
            session.social_provider ||
            // Check connector indicators
            session.connector?.name?.toLowerCase().includes('auth') ||
            session.connector?.name?.toLowerCase().includes('social') ||
            session.connector?.name?.toLowerCase().includes('google') ||
            session.connector?.name?.toLowerCase().includes('apple') ||
            session.connector?.type === 'AUTH' ||
            session.connector?.type === 'SOCIAL' ||
            session.connector?.id?.includes('google') ||
            session.connector?.id?.includes('apple')
        );
        
        console.log('🎯 Enhanced social login detection result:', isSocialLogin);
        
        // Mark social login detection for the monitoring system IMMEDIATELY
        if (isSocialLogin) {
            console.log('🔥 MARKING AS SOCIAL LOGIN - setting global flags');
            window.socialLoginDetected = true;
            window.socialLoginEmail = session.email;
            window.socialLoginAttempted = true; // Additional flag
        } else {
            console.log('🔐 MARKING AS WALLET LOGIN - clearing social flags');
            window.socialLoginDetected = false;
            window.socialLoginEmail = false;
            window.socialLoginAttempted = false;
        }
        
        // Regular wallet connection - SIWE was already verified
        console.log('🔐 Regular wallet connection - SIWE verification completed');
        window.siweVerificationCompleted = true;
        
        // Handle regular wallet login redirect logic
        if (window.isNewUser) {
            window.isNewUser = null;
            window.location.href = '/login/create-account';
            return;
        }
        
        if (window.authRedirectUrl) {
            const target = window.authRedirectUrl;
            window.authRedirectUrl = null;
            window.location.href = target;
            return;
        }
        
        if (isSocialLogin) {
            console.log('🔥 SOCIAL LOGIN DETECTED - handling via social API');
            
            try {
                // Create unique email if not provided
                const email = session.email || `social-${session.address?.slice(2, 8)}-${Date.now()}@universal.wallet`;
                const socialProvider = session.socialProvider || session.social_provider || 'universal_wallet';
                
                console.log('📤 Sending social login request with:', {
                    email,
                    social_provider: socialProvider,
                    universal_wallet_address: session.address,
                    auth_method: 'social'
                });
                
                await ensureCsrfCookie();
                const axiosConfig = { withCredentials: true };
                const response = await axios.post('/login/social', {
                    email,
                    social_provider: socialProvider,
                    universal_wallet_address: session.address,
                    auth_method: 'social'
                }, axiosConfig);
                
                console.log('✅ Social login API response:', response.data);
                
                if (response.data.status && response.data.redirect_url) {
                    console.log('🎉 Social login successful! Redirecting to:', response.data.redirect_url);
                    window.location.href = response.data.redirect_url;
                    return;
                }
            } catch (error) {
                console.error('❌ Social login API error:', error);
                console.error('❌ Error response:', error.response?.data);
                return;
            }
        }
        
        // Default redirect for existing users
        router.visit('/dashboard');
    },
    signOut: async () => {
        console.log('Signing out');
        // await axios.get('/logout/session');
        // window.location.href = '/';
    },
});
*/


const appKit = createAppKit({
    adapters: [new EthersAdapter()],
    networks: [nexusTestnet],
    defaultNetwork: nexusTestnet,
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

// Listen for AppKit events directly
console.log('🎧 Setting up AppKit event listeners...');

// global flag
let walletLoginInProgress = false;

// Listen for connection events
appKit.subscribeEvents((event) => {
    try {
        console.log('🔔 AppKit Event:', JSON.parse(JSON.stringify(event)));
    } catch (_) {
        console.log('🔔 AppKit Event (raw):', event);
    }
    
    // Handle SOCIAL_LOGIN_SUCCESS event coming from analytics track
    if (event?.data?.event === 'SOCIAL_LOGIN_SUCCESS') {
        const provider = event?.data?.properties?.provider || 'unknown';
        handleSocialLoginSuccess(provider);
        return;
    }
    
    // Wait until account is fully connected (SIWE finished) before backend login
    if (event?.data?.event === 'ACCOUNT_CONNECTED' || event?.type === 'ACCOUNT_CONNECTED') {
        const address = appKit.getAddress && appKit.getAddress();
        if (address) {
            handleRegularWalletLogin(address);
            walletLoginInProgress = true;
        }
        return;
    }
    
    // Fallback: CONNECT_SUCCESS (MetaMask) – start SIWE if not started yet
    if (!walletLoginInProgress && event?.data?.event === 'CONNECT_SUCCESS' && event?.data?.properties?.method === 'browser') {
        setTimeout(() => {
            const addr = appKit.getAddress && appKit.getAddress();
            if (addr) {
                walletLoginInProgress = true;
                handleRegularWalletLogin(addr);
            }
        }, 300); // slight delay to ensure provider ready
        return;
    }
    
    if (event.type === 'CONNECT_SUCCESS' || event.type === 'ACCOUNT_CONNECTED') {
        console.log('✅ AppKit connection successful');
        
        const address = appKit.getAddress();
        console.log('🔗 Connected address:', address);
        
        // Check if user is already logged in
        const isLoggedIn = document.querySelector('meta[name="user-id"]') !== null;
        if (isLoggedIn) {
            console.log('🚫 User already logged in, skipping');
            return;
        }
        
        // For social login, try the social API first
        handleSocialOrWalletLogin(address);
    }
});

async function handleSocialOrWalletLogin(address) {
    console.log('🔀 Determining login type for address:', address);
    
    // First try social login
    try {
        console.log('🌟 Attempting social login...');
        const uniqueEmail = `social-${address.slice(2, 8)}-${Date.now()}@universal.wallet`;
        
        // Check for intended redirect URL in localStorage
        const intendedRedirect = localStorage.getItem('intendedRedirect');
        const requestData = {
            email: uniqueEmail,
            social_provider: 'universal_wallet',
            universal_wallet_address: address,
            auth_method: 'social'
        };

        if (intendedRedirect) {
            requestData.intended_redirect = intendedRedirect;
            console.log('🎯 Adding intended redirect to social login request:', intendedRedirect);
            console.log('🎯 Full request data:', requestData);
        } else {
            console.log('⚠️ No intended redirect found in localStorage');
        }
        
        await ensureCsrfCookie();
        const axiosConfig = { withCredentials: true };
        const response = await axios.post('/login/social', requestData, axiosConfig);
        
        console.log('✅ Social login response:', response.data);
        
        if (response.data.status && response.data.redirect_url) {
            console.log('🎉 Social login successful! Redirecting to:', response.data.redirect_url);
            
            // Check for intended OAuth redirect first
            if (handleIntendedRedirect()) {
                return; // OAuth redirect handled, stop here
            }
            
            window.location.href = response.data.redirect_url;
            return;
        }
    } catch (error) {
        console.log('⚠️ Social login failed, trying SIWE...', error.response?.data);
        
        // If social login fails, try SIWE
        try {
            await handleRegularWalletLogin(address);
        } catch (siweError) {
            console.error('❌ Both social and SIWE login failed:', siweError);
        }
    }
}

async function handleRegularWalletLogin(address) {
    try {
        console.log('🔐 Attempting SIWE verification for regular wallet');
        
        // Get nonce
        const nonceResponse = await fetch('/siwe/nonce', {method: 'GET'});
        const {nonce} = await nonceResponse.json();
        
        // Create SIWE message
        const message = `Apex Fusion wants you to sign in with your Ethereum account:\n${address}\n\nSign in to Apex Fusion Reputation System\n\nURI: ${window.location.origin}\nVersion: 1\nChain ID: 9070\nNonce: ${nonce}\nIssued At: ${new Date().toISOString()}`;
        
        // Request signature from wallet
        const provider = appKit.getWalletProvider && appKit.getWalletProvider();
        if (!provider) {
            throw new Error('No wallet provider available');
        }
        
        const signature = await provider.request({
            method: 'personal_sign',
            params: [message, address]
        });
        
        console.log('📝 Got signature, verifying with backend');
        
        // Verify with backend
        await ensureCsrfCookie();
        const verifyResponse = await axios.post('/login/wallet', {
            message,
            signature,
            address
        }, buildAxiosConfig());
        
        console.log('✅ SIWE verification response:', verifyResponse.data);
        
        if (verifyResponse.data.status && verifyResponse.data.redirect_url) {
            console.log('🎉 Regular wallet login successful! Redirecting...');
            
            // Check for intended OAuth redirect first
            if (handleIntendedRedirect()) {
                return; // OAuth redirect handled, stop here
            }
            
            window.location.href = verifyResponse.data.redirect_url;
        }
        
    } catch (error) {
        console.error('❌ Regular wallet login failed:', error);
        console.log('🔄 User might have cancelled or wallet not available');
    }
}

// ---------------------------------------------
// Handle SOCIAL_LOGIN_SUCCESS event
// ---------------------------------------------
async function handleSocialLoginSuccess(provider) {
    try {
        // Check for intended OAuth redirect first
        if (handleIntendedRedirect()) {
            return; // OAuth redirect handled, stop here
        }
        
        const address = appKit.getAddress && appKit.getAddress();
        if (!address) {
            console.warn('handleSocialLoginSuccess: no address found');
            return;
        }

        console.log('🌟 Processing SOCIAL_LOGIN_SUCCESS for provider:', provider, 'address:', address);

        const uniqueEmail = `social-${provider}-${address.slice(2, 8)}-${Date.now()}@universal.wallet`;

        // Check for intended redirect URL in localStorage
        const intendedRedirect = localStorage.getItem('intendedRedirect');
        const requestData = {
            email: uniqueEmail,
            social_provider: provider,
            universal_wallet_address: address,
            auth_method: 'social'
        };

        if (intendedRedirect) {
            requestData.intended_redirect = intendedRedirect;
            console.log('🎯 Adding intended redirect to handleSocialLoginSuccess:', intendedRedirect);
        }

        await ensureCsrfCookie();
        const axiosConfig = buildAxiosConfig();
        const response = await axios.post('/login/social', requestData, axiosConfig);

        console.log('✅ Backend social login response:', response.data);

        if (response.data.status && response.data.redirect_url) {
            // Check for intended OAuth redirect first
            if (handleIntendedRedirect()) {
                return; // OAuth redirect handled, stop here
            }
            
            window.location.href = response.data.redirect_url;
        }

    } catch (error) {
        console.error('❌ Error processing social login success:', error);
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

const appName = import.meta.env.VITE_APP_ENV === 'local' 
    ? '🧪 ' + (import.meta.env.VITE_APP_NAME || 'Laravel')
    : (import.meta.env.VITE_APP_NAME || 'Laravel');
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




