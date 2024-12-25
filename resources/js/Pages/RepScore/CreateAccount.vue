<script setup>
import { ref, watch, onMounted } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import RepScoreLayout from '@/Layouts/RepScoreLayout.vue';
import imageUrl from '../../../assets/rep-score/login.webp';
import RepModal from '@/Components/RepModal.vue';
import WalletAccountLink from "@/Components/WalletAccountLink.vue";


const walletAddress = ref(null);
const walletConnected = ref(false);

onMounted(async () => {
     const response = await axios.get('/login/session');
        walletAddress.value = response.data.address;
});

const onAccountLinked = () => {
    router.visit('/name-service')
};


const closeModal = () => {
  walletConnected.value = false;
};

// Watch walletConnected to update linkingAccount
watch(walletConnected, (newVal) => {
  if (newVal) {
    linkingAccount.value = true;
  } else {
    linkingAccount.value = false;
  }
});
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
                    <h1 class="text-6xl text-left font-brand ml-[-4px]">Activity brings credibility</h1>
                    <p class="mt-8 mb-4 text-white font-secondary">Don't let yours go unnoticed.</p>

                    <RepModal :isOpen="true" hasOverlay :hasClose="false" @close="closeModal"
                              class="w-1/3 m-auto">
<!--                         <appkit-account-button />-->
                        <wallet-account-link @account-linked="onAccountLinked" :wallet-address="walletAddress"/>
                    </RepModal>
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
