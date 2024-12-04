<script setup>
import { ref, watch } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import RepScoreLayout from '@/Layouts/RepScoreLayout.vue';
import imageUrl from '../../../assets/rep-score/login.webp';
import RepModal from '@/Components/RepModal.vue';
import WalletAccountLink from "@/Components/WalletAccountLink.vue";
import { useWallet, walletAddress, walletConnected } from '@/Composables/useWallet';
import Bugsnag from "@bugsnag/js";

const { connectWallet, providerType } = useWallet();
const linkingAccount = ref(false);

const onWalletConnect = async (type) => {
  try {

      Bugsnag.notify('User clicked connect wallet button', function (report) {
        report.metadata = {
          type: type,
        };
      });
    await connectWallet(type);
  } catch (error) {
    console.error('Failed to connect wallet:', error);
  }
};

const onAccountLinked = () => {
    router.get('/dashboard');
};

const closeModal = () => {
  linkingAccount.value = false;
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
          <img :src="imageUrl" alt="Cyberpunk Scene" class="object-cover" />
        </div>
        <div class="w-1/2">
          <h1 class="text-6xl text-left font-brand ml-[-4px]">Activity brings credibility</h1>
          <p class="mt-8 text-white font-secondary">Don't let yours go unnoticed.</p>
          <div v-if="!walletConnected && !linkingAccount">
<!--            <button-->
<!--              @click="onWalletConnect('metamask')"-->
<!--              class="px-8 py-4 bg-rep_primary text-white text-lg rounded-lg hover:bg-rep_primary hover:saturate-150 transition mr-4"-->
<!--            >-->
<!--              Connect MetaMask-->
<!--            </button>-->
            <button
              @click="onWalletConnect('walletconnect')"
              class="px-8 py-4 mt-4 bg-rep_primary text-white text-lg rounded-lg hover:bg-rep_primary hover:saturate-150 transition"
            >
              Connect Wallet
            </button>
          </div>
          <RepModal v-if="linkingAccount" :isOpen="true" hasOverlay hasClose @close="closeModal" class="w-1/3 m-auto">
            <wallet-account-link @account-linked="onAccountLinked" :wallet-address="walletAddress" />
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
