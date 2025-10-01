<script setup>
import { Link } from '@inertiajs/vue3';
import Jazzicon from 'vue3-jazzicon/src/components';
import RepPrimaryButton from "@/Components/RepPrimaryButton.vue";
import { useWalletHandler } from '../WalletHandler';

const {connectEternl, connectEvm, logout, openWalletAppKit, wallets, connectedWallet} = useWalletHandler()

defineProps({
  user: {
    type: Object,
    required: true
  },
  accountData: {
    type: Object,
    default: () => ({ address: null })
  },
  reputationScoreCategoryColor:{
    type: String,
    required: true
  }
});

</script>

<template>
  <div class="absolute right-0 top-full mt-0 pt-2 text-white z-50">
    <div class="bg-[#1B1B1B] p-6 rounded-lg border-[#353535] border shadow-lg z-50">
      <template v-if="user.afns">
        <h2 class="cursor-default mb-3 flex items-center">
          {{ user.wallet_address ? 'Operational wallet' : 'Account' }}
          <span class="ml-2">
            <slot name="operational-wallet-icon"></slot>
          </span>
        </h2>

        <!-- Existing operational wallet display -->
        <div
          class="flex items-center justify-between rounded-full bg-[#262626] cursor-pointer py-2 px-4 border-transparent hover:border-green-500 border transition-all"
          @click="openWalletAppKit">
          <div class="flex items-center">
            <Jazzicon :address="user.wallet_address || user.email" :diameter="24" class="mr-2 flex justify-center items-center" />
            <div class="leading-[15px]">
              <!-- Display AFNS if available -->
              <div v-if="user.afns" data-matomo-mask="true">{{ user.afns }}.apex</div>
              <!-- Display email for social users -->
              <div v-else-if="user.email && !user.wallet_address" data-matomo-mask="true">{{ user.email.length > 20 ? user.email.slice(0, 17) + '...' : user.email }}</div>
              <!-- Display wallet address if no AFNS -->
              <div v-else-if="user.wallet_address" data-matomo-mask="true">{{ user.wallet_address.slice(0, 8) + '...' + user.wallet_address.slice(-6) }}</div>
              <div v-else>Social Account</div>
              
              <!-- Secondary info -->
              <div v-if="user.wallet_address" class="mt-0 text-xs text-gray-400 font-mono" data-matomo-mask="true">
                {{ user.wallet_address.slice(0, 8) + '...' + user.wallet_address.slice(-6) }}
              </div>
              <div v-else-if="user.email" class="mt-0 text-xs text-gray-400" data-matomo-mask="true">
                Social Login
              </div>
            </div>
          </div>
          <div class="rounded-full w-3 h-3 ml-4"
            :class="user.wallet_address?.toLowerCase() === accountData.address?.toLowerCase() ? 'bg-green-500' : 'bg-gray-500'">
          </div>
        </div>

        <h2 class="cursor-default my-3" v-if="wallets.length > 0">
          Other wallets
        </h2>
        <div v-for="wallet in wallets" :key="wallet.id"
          class="flex mb-2 items-center rounded-full bg-[#262626] cursor-pointer py-2 px-4 border-transparent hover:border-green-500 border transition-all"
          @click="(wallet) => console.log('Wallet selected', wallet)">
          <Jazzicon :address="wallet.address" :diameter="24" class="mr-2 flex justify-center items-center" />
          <div class="leading-[15px] w-3/4">
            <div class="mt-0 text-sm" data-matomo-mask="true">
              {{ wallet.address?.slice(0, 8) + '...' + wallet.address?.slice(-6) }}
            </div>
          </div>
          <div v-if="wallet.network === 'nexus'"
            :class="wallet.address.toLowerCase() === accountData.address?.toLowerCase() ? 'bg-green-500' : 'bg-gray-500'"
            class="rounded-full w-3 h-3 ml-4"></div>
          <div v-else
            :class="wallet.address.toLowerCase() === connectedWallet?.toLowerCase() ? 'bg-green-500' : 'bg-gray-500'"
            class="rounded-full w-3 h-3 ml-4"></div>
        </div>

        <h2 class="cursor-default my-3">
          Connect new wallet
        </h2>
        <div class="flex space-x-2">
          <div class="w-1/2">
            <RepPrimaryButton :inversed="true" class="w-full justify-center" :color="reputationScoreCategoryColor" @click="connectEternl">
              UTXO
            </RepPrimaryButton>
            <div class="text-gray-400 text-center text-xs mt-1">
              Prime, Vector
            </div>
          </div>
          <div class="w-1/2">
            <RepPrimaryButton :inversed="true" class="w-full justify-center" :color="reputationScoreCategoryColor" @click="connectEvm">
              EVM
            </RepPrimaryButton>
            <div class="text-gray-400 text-center text-xs mt-1">
              Nexus
            </div>
          </div>
        </div>
      </template>

      <!-- Other menu items -->
      <ul class="py-2">
        <li class="rounded" v-if="user.afns">
          <Link href="/profile/edit"
            class="hover:bg-[#262626] text-white active:text-primary px-4 py-2 flex items-center space-x-2 transition-all">
          <span>Settings</span>
          </Link>
        </li>
        <li class="rounded">
          <button
            class="hover:bg-[#262626] text-white active:text-primary px-4 py-2 w-full text-left flex items-center space-x-2 transition-all"
            @click="logout">
            <span>Logout</span>
          </button>
        </li>
      </ul>
    </div>
  </div>
</template>