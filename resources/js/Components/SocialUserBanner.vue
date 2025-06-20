<template>
    <div 
        v-if="showBanner && user.account_type === 'social'" 
        class="bg-[#262626E5] border border-gray-700 rounded-lg p-6 mb-6 relative mt-6"
    >
        <button 
            @click="dismissBanner"
            class="absolute top-2 right-2 text-gray-500 hover:text-gray-300 text-xl leading-none"
        >
            ×
        </button>
        
        <div class="flex items-start space-x-4">
            <div class="flex-shrink-0">
                <div class="w-12 h-12 bg-gray-800 rounded-lg flex items-center justify-center">
                    <svg class="w-6 h-6 text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"></path>
                    </svg>
                </div>
            </div>
            
            <div class="flex-grow">
                <h3 class="text-lg font-semibold text-white mb-2">
                    You're registered with email!
                </h3>
                <p class="text-gray-400 mb-4">
                    That's a great start, but this is a Web3 platform. To unlock all features, like AFNS registration and full reputation tracking, you need to connect a wallet on the Nexus blockchain network. You can use any compatible wallet (e.g., MetaMask, WalletConnect). When you're ready, click the button below.
                </p>
                
                <div class="flex flex-col sm:flex-row gap-3">
                    <RepPrimaryButton 
                        @click="connectWallet"
                        :disabled="connectingWallet"
                        class="inline-flex items-center"
                    >
                        <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"></path>
                        </svg>
                        {{ connectingWallet ? 'Connecting...' : 'Connect Wallet' }}
                    </RepPrimaryButton>
                    
                </div>
            </div>
        </div>
    </div>
</template>

<script setup>
import { ref } from 'vue';
import { router } from '@inertiajs/vue3';
import RepPrimaryButton from '@/Components/RepPrimaryButton.vue';
import { ethers } from 'ethers';
import axios from 'axios';
import { Notyf } from 'notyf';
import 'notyf/notyf.min.css';

const notyf = new Notyf({
    duration: 5000,
    position: {
        x: 'right',
        y: 'top',
    },
});

const props = defineProps({
    user: Object
});

const showBanner = ref(true);
const connectingWallet = ref(false);

const checkBannerState = () => {
    const dismissedUntil = localStorage.getItem('socialWalletBannerDismissedUntil');
    if (dismissedUntil && new Date().getTime() < parseInt(dismissedUntil, 10)) {
        showBanner.value = false;
    } else {
        showBanner.value = true;
    }
};

// Check banner state on component mount
checkBannerState();

const connectWallet = async () => {
    console.log('🔘 Social user clicked connect wallet');
    connectingWallet.value = true;
    
    if (typeof window.ethereum === 'undefined') {
        notyf.error('MetaMask is not installed. Please install it to connect your wallet.');
        connectingWallet.value = false;
        return;
    }

    try {
        const provider = new ethers.BrowserProvider(window.ethereum);
        await provider.send('eth_requestAccounts', []);
        const signer = await provider.getSigner();
        const address = await signer.getAddress();
        const network = await provider.getNetwork();
        const chainId = network.chainId;
        
        // 1. Fetch nonce from the server
        const nonceRes = await axios.get('/api/nonce');
        const nonce = nonceRes.data.nonce;
        
        // 2. Create SIWE message string
        const message = `${window.location.host} wants you to sign in with your Ethereum account:
${address}

Please sign this message to link your wallet to your account. This does not cost any gas fees.

URI: ${window.location.origin}
Version: 1
Chain ID: ${chainId}
Nonce: ${nonce}`;
        
        // 3. Sign the message
        const signature = await signer.signMessage(message);
        
        // 4. Send to server
        const response = await axios.post('/link-wallet-to-social', {
            address,
            message: message,
            signature
        });
        
        if (response.data.success) {
            notyf.success('Wallet linked successfully! Redirecting...');
            router.visit(response.data.redirect_url);
        } else {
            notyf.error(response.data.error || 'An unknown error occurred.');
        }

    } catch (error) {
        console.error('Wallet connection or signing failed:', error);
        if (error.code === 4001) { // EIP-1193 user rejected request
            notyf.error('You rejected the request in your wallet.');
        } else if(error.response && error.response.data && error.response.data.error){
            notyf.error(error.response.data.error);
        }
        else {
            notyf.error('An error occurred while connecting your wallet.');
        }
    } finally {
        connectingWallet.value = false;
    }
};

const dismissBanner = () => {
    const oneDay = 24 * 60 * 60 * 1000;
    const dismissUntil = new Date().getTime() + oneDay;
    localStorage.setItem('socialWalletBannerDismissedUntil', dismissUntil.toString());
    showBanner.value = false;
};
</script> 