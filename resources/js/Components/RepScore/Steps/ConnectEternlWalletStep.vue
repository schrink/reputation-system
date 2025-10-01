<template>
    <div class="min-h-60 pt-12">
        <h2 class="text-3xl text-center font-mono">{{ step.title }}</h2>
        <div class="text-sm mt-4 mb-8 text-center w-3/4 m-auto">{{ step.description }}</div>

        <div class="flex flex-col items-center justify-center h-40">
            <button
                @click="connectEternlWallet"
                :class="[
                    'p-4 rounded',
                    'bg-blue-500 text-white',
                    'hover:bg-blue-600'
                ]"
            >
                Connect Eternl Wallet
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
import RepPrimaryButton from '@/Components/RepPrimaryButton.vue';
import { usePage } from '@inertiajs/vue3';
import axios from 'axios';

const $page = usePage();
const reputationScoreCategory = $page.props.reputationScoreCategory;

const props = defineProps({
    step: Object
});

const emit = defineEmits(['stepCompleted']);

const walletAddress = ref(null);

const connectEternlWallet = async () => {
    if (window.cardano && window.cardano.eternl) {
        try {
            const api = await window.cardano.eternl.enable();
            const addresses = await api.getUsedAddresses();
            // You may need to decode the addresses from base58
            walletAddress.value = addresses[0]; // Use the first address
        } catch (error) {
            console.error('User rejected request', error);
        }
    } else {
        alert('Please install the Eternl wallet extension!');
    }
};

const submitWalletAddress = async () => {
    try {
        const response = await axios.post('/api/quests/connect-eternl-wallet', {
            script_path: props.step.script_path,
            step_id: props.step.step_id,
            wallet_address: walletAddress.value,
        });

        if (response.data.status === 'completed') {
            emit('stepCompleted'); // Emit to notify parent
        } else {
            // alert('Step was rejected.');
            router.reload(); // Reload page using Inertia router
        }
    } catch (error) {
        console.error('Error submitting wallet address:', error);
    }
};
</script>
