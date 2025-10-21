<template>
    <div class="min-h-60 pt-12">
        <h2 class="text-3xl text-center font-mono">{{ step.title }}</h2>
        <div class="text-sm mt-4 mb-8 text-center w-3/4 m-auto">{{ step.description }}</div>

        <p class="text-center w-2/3 pb-4 m-auto text-slate-300">{{ currentDescription }}</p>
        
            <!-- Wallet connection status -->
            <div v-if="walletConnected" class="text-center mb-4">
                <div class="inline-flex items-center px-4 py-2 bg-green-100 text-green-800 rounded-lg mb-2">
                    <svg class="w-5 h-5 mr-2" fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"></path>
                    </svg>
                    Wallet Connected Successfully
                </div>
                <div class="text-sm text-gray-400 mb-2 max-w-md mx-auto">
                    <div class="font-mono text-xs bg-gray-800 p-2 rounded break-all">
                        {{ formatWalletAddress(connectedWalletAddress) }}
                    </div>
                    <div class="mt-2">
                        Want to use a different wallet? You can change it below.
                    </div>
                </div>
            </div>

        <div class="flex flex-col items-center justify-center h-40">
            <RepPrimaryButton
                @click="() => { console.log('Button clicked! walletConnected:', walletConnected); if (walletConnected) { changeWallet(); } else { connectWallet(); } }"
                :disabled="isConnecting"
                :color="getCategoryColors($page.props.auth.user.profile.preferredRole).color"
            >
                <span v-if="isConnecting">Connecting...</span>
                <span v-else-if="walletConnected">Change your wallet address</span>
                <span v-else>{{ actionName }}</span>
            </RepPrimaryButton>
        </div>
    </div>
</template>

<script setup>
import {ref, computed, watch, onMounted} from 'vue';
import RepPrimaryButton from '@/Components/RepPrimaryButton.vue';
import {usePage} from '@inertiajs/vue3';
import axios from 'axios';
import { toast } from 'vue3-toastify';
import useCategoryColors from '@/Composables/useCategoryColors';

const {getCategoryColors} = useCategoryColors();
const $page = usePage();

const props = defineProps({
    step: Object
});

const emit = defineEmits(['stepCompleted']);

const isConnecting = ref(false);
const walletConnected = ref(false);
const connectedWalletAddress = ref('');
const scriptParams = props.step.script_params[0];
const currentDescription = computed(() => scriptParams.attributes.description);
const actionName = computed(() => scriptParams.attributes.action_name);

// Helper to read parameter values from step.script_params[0].attributes.parameters
// Supports both shapes:
// 1) Object: { network: 'prime', isTestnet: 'false', ... }
// 2) Array of fields: [{ attributes: { key: 'network', value: 'prime' }}, ...]
function getStepParamValue(key, defaultValue = null) {
    const params = scriptParams?.attributes?.parameters;
    // Object shape
    if (params && !Array.isArray(params) && typeof params === 'object') {
        if (typeof params[key] !== 'undefined') return params[key];
        if (params?.attributes && typeof params.attributes[key] !== 'undefined') return params.attributes[key];
    }
    // Array of fields shape
    if (Array.isArray(params)) {
        const item = params.find(p => p?.attributes?.key === key);
        if (item && item.attributes && typeof item.attributes.value !== 'undefined') {
            return item.attributes.value;
        }
    }
    return defaultValue;
}

// Check if user already has a Cardano/Prime wallet based on step's network
onMounted(async () => {
    try {
        console.log('CardanoWalletStep: Checking for existing wallet...');
        const networkParam = getStepParamValue('network', 'cardano');
        const response = await axios.get('/cardano-wallet/check', { params: { network: networkParam }});
        console.log('CardanoWalletStep: Check response:', response.data);
        
        if (response.data.has_wallet) {
            walletConnected.value = true;
            connectedWalletAddress.value = response.data.wallet_address || 'Existing Cardano wallet';
            console.log('CardanoWalletStep: Existing wallet found:', response.data.wallet_address);
            console.log('CardanoWalletStep: walletConnected set to:', walletConnected.value);
        } else {
            console.log('CardanoWalletStep: No existing wallet found');
            console.log('CardanoWalletStep: walletConnected set to:', walletConnected.value);
        }
    } catch (error) {
        console.error('CardanoWalletStep: Error checking existing wallet:', error);
    }
});

watch(() => props.step, () => {
    isConnecting.value = false;
});

const connectWallet = async () => {
    console.log('CardanoWalletStep: connectWallet called');
    
    if (walletConnected.value) {
        console.log('CardanoWalletStep: Wallet already connected, completing quest step');
        // If wallet is already connected, try to complete the quest step
        await completeQuestStep();
        return;
    }

    // Check if Eternl wallet is available
    console.log('CardanoWalletStep: Checking for Eternl wallet...');
    if (!window.cardano || !window.cardano.eternl) {
        console.log('CardanoWalletStep: Eternl wallet not found');
        toast.error('Eternl wallet not found. Please install the Eternl extension.', {
            position: 'top-right',
            autoClose: 5000
        });
        return;
    }

    console.log('CardanoWalletStep: Eternl wallet found, starting connection...');
    isConnecting.value = true;

    try {
        const eternlApi = await window.cardano.eternl.enable();
        const addresses = await eternlApi.getUsedAddresses();
        
        if (!addresses.length) {
            toast.error('No addresses found in Eternl wallet.', {
                position: 'top-right',
                autoClose: 5000
            });
            return;
        }

        const hexAddress = addresses[0];
        const message = `Connect:${hexAddress}`;
        const hexMessage = stringToHex(message);
        const signedData = await eternlApi.signData(hexAddress, hexMessage);

        console.log('CardanoWalletStep: Signed data received:', signedData);
        console.log('CardanoWalletStep: Step ID:', props.step.id);
        console.log('CardanoWalletStep: Full step object:', props.step);

        // Determine network from step params (fallback to cardano)
        const networkParam = getStepParamValue('network', 'cardano');

        // Connect wallet through our API
        const response = await axios.post('/cardano-wallet/connect', {
            wallet_address: hexAddress,
            signature: signedData.signature,
            message: message,
            step_id: props.step.id || props.step.step_id || props.step.stepId,
            network: networkParam,
            is_testnet: false,
            is_staking_address: false
        });

        if (response.data.status === 'completed') {
            walletConnected.value = true;
            connectedWalletAddress.value = hexAddress;
            
            const successMsg = networkParam === 'prime' ? 'Prime wallet connected successfully!' : 'Cardano wallet connected successfully!';
            toast.success(successMsg, {
                position: 'top-right',
                autoClose: 3000
            });

            // Emit step completed event
            emit('stepCompleted');
        } else {
            toast.error(response.data.message || 'Failed to connect wallet', {
                position: 'top-right',
                autoClose: 5000
            });
        }
    } catch (error) {
        console.error('Error connecting wallet:', error);
        toast.error('Failed to connect wallet. Please try again.', {
            position: 'top-right',
            autoClose: 5000
        });
    } finally {
        isConnecting.value = false;
    }
};


    const changeWallet = async () => {
        console.log('CardanoWalletStep: changeWallet called');
        console.log('CardanoWalletStep: Step ID:', props.step.id || props.step.step_id || props.step.stepId);
        console.log('CardanoWalletStep: Full step object:', props.step);
        
        try {
            const stepId = props.step.id || props.step.step_id || props.step.stepId;
            const networkParam = getStepParamValue('network', 'cardano');
            console.log('CardanoWalletStep: Sending request with step_id:', stepId);
            
            const response = await axios.post('/cardano-wallet/change', {
                step_id: stepId,
                network: networkParam
            });

            console.log('CardanoWalletStep: Change wallet response:', response.data);

            if (response.data.status === 'success') {
                walletConnected.value = false;
                connectedWalletAddress.value = '';
                
                toast.success(`Wallet removed successfully! ${response.data.quest_deleted ? '(Quest points removed)' : ''}`, {
                    position: 'top-right',
                    autoClose: 5000
                });
            } else {
                toast.error(response.data.message || 'Failed to change wallet', {
                    position: 'top-right',
                    autoClose: 5000
                });
            }
        } catch (error) {
            console.error('Error changing wallet:', error);
            toast.error('Failed to change wallet. Please try again.', {
                position: 'top-right',
                autoClose: 5000
            });
        }
    };

const stringToHex = (str) => {
    return Array.from(str)
        .map(char => char.charCodeAt(0).toString(16).padStart(2, '0'))
        .join('');
};

const formatWalletAddress = (address) => {
    if (!address || address.length < 20) return address;
    return `${address.slice(0, 8)}...${address.slice(-8)}`;
};
</script>
