<script setup>
import {ref} from 'vue';
import {Head} from '@inertiajs/vue3';
import RepScoreLayout from '@/Layouts/RepScoreLayout.vue';
import WalletAccountLink from '@/Components/WalletAccountLink.vue';
import imageUrl from '../../../assets/rep-score/login.webp';
import {useWallet} from '@/Composables/useWallet';
import RepModal from '@/Components/RepModal.vue';

const {connectWallet, walletAddress} = useWallet();
const walletConnected = ref(false);
const linkingAccount = ref(false);


const onWalletConnect = async () => {
    try {
        const {success, isNewUser} = await connectWallet();

        if (success) {
            walletConnected.value = true;
            if (isNewUser) {
                linkingAccount.value = true;
            } else {
                window.location.href = '/name-service';
            }
        }
    } catch (error) {
        console.error('Failed to connect wallet:', error);
    }
};

const onAccountLinked = () => {
    window.location.href = '/name-service';
};

const closeModal = () => {
    linkingAccount.value = false;
    walletConnected.value = false;
};
</script>

<template>
    <rep-score-layout title="">
        <Head>
            <title>Reputation Score</title>
        </Head>
        <div class="min-h-screen text-white flex items-center justify-center">
            <div class="flex justify-center items-center">
                <div class="w-1/2 flex justify-center image-container">
                    <img :src="imageUrl" alt="Cyberpunk Scene" class="object-cover"/>
                </div>
                <div class="w-1/2">
                    <div>
                        <h1 class="text-6xl text-left font-brand ml-[-4px]">
                            Activity brings credibility
                        </h1>
                        <p class="mt-8 text-white font-secondary">
                            Don't let yours go unnoticed.
                        </p>
                    </div>
                    <div v-if="!walletConnected && !linkingAccount">
                        <div class="mt-8">
                            <button
                                @click="onWalletConnect"
                                class="px-8 py-4 bg-rep_primary text-white text-lg rounded-lg hover:bg-rep_primary hover:saturate-150 transition"
                            >
                                Connect Nexus Wallet
                            </button>
                        </div>
                        <p class="text-white mt-4">
                            Don't have a Nexus wallet?
                            <a href="#" class="text-rep_primary hover:underline">Create one</a>
                        </p>
                    </div>
                    <div v-if="linkingAccount">
                        <RepModal :isOpen="true" hasOverlay hasClose  @close="closeModal" class="w-1/3 m-auto">
                            <wallet-account-link
                                @account-linked="onAccountLinked"
                                :wallet-address="walletAddress"
                            />
                        </RepModal>
                    </div>
                </div>
            </div>
        </div>
    </rep-score-layout>
</template>

<style scoped>
.image-container {
    position: relative;
}

.image-container::after {
    content: "";
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: linear-gradient(to right, transparent, rgb(22, 22, 22) 85%);
}
</style>
