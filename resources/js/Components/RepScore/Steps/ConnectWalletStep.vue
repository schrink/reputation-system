<template>
    <div class="min-h-60 pt-12">
        <h2 class="text-3xl text-center font-mono">{{ step.title }}</h2>
        <div class="text-sm mt-4 mb-8 text-center w-3/4 m-auto">{{ step.description }}</div>

        <div class="flex flex-col items-center justify-center h-40">
            <button
                @click="connectWallet"
                :class="[
                    'p-4 rounded',
                    'bg-blue-500 text-white',
                    'hover:bg-blue-600'
                ]"
            >
                Connect Wallet
            </button>
            <div v-if="walletAddress" class="mt-4">
                Connected Address: {{ walletAddress }}
            </div>
        </div>

        <div class="flex mt-4 justify-center">
            <RepPrimaryButton
                @click="submitWalletAddress"
                :disabled="!walletAddress"
                :color="reputationScoreCategory.color"
            >
                Continue
            </RepPrimaryButton>
        </div>
    </div>
</template>

<script setup>
import { ref } from 'vue';
import { ethers } from 'ethers';
import RepPrimaryButton from '@/Components/RepPrimaryButton.vue';
import { usePage } from '@inertiajs/vue3';
import axios from 'axios';
import { toast } from 'vue3-toastify';

const $page = usePage();
const reputationScoreCategory = $page.props.reputationScoreCategory;

const props = defineProps({
    step: Object
});

const emit = defineEmits(['stepCompleted']);

const walletAddress = ref(null);

const connectWallet = async () => {
    if (typeof window.ethereum !== 'undefined') {
        try {
            const accounts = await window.ethereum.request({ method: 'eth_requestAccounts' });
            walletAddress.value = accounts[0];
        } catch (error) {
            console.error('User rejected request');
        }
    } else {
        alert('Please install MetaMask or another Ethereum-compatible wallet extension!');
    }
};

const submitWalletAddress = async () => {
    try {
        const response = await axios.post('/api/quests/connect-wallet', {
            script_path: props.step.script_path,
            step_id: props.step.step_id,
            wallet_address: walletAddress.value,
        });

        if (response.data.status === 'completed') {
            emit('stepCompleted'); // Emit to notify parent
        } else {
            console.log('Wallet connection not completed:', response.data);
            toast.info('Wallet connection failed. Please try connecting your wallet again.', {
                position: 'top-right',
                autoClose: 5000
            });
        }
    } catch (error) {
        console.error('Error submitting wallet address:', error);
    }
};
</script>
