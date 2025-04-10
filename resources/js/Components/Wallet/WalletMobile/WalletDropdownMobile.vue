<script setup>
import { Link } from '@inertiajs/vue3';
import Jazzicon from 'vue3-jazzicon/src/components';
import RepPrimaryButton from "@/Components/RepPrimaryButton.vue";
import { onMounted, onBeforeUnmount} from 'vue';
import { useWalletHandler } from '../WalletHandler';
const {handleWalletDropdown} = useWalletHandler()

defineProps({
  user: {
    type: Object,
    required: true,
    validator: (user) => {
      return 'wallet_address' in user && 'afns' in user;
    }
  },
  wallets: {
    type: Array,
    default: () => []
  },
  accountData: {
    type: Object,
    default: () => ({ address: null })
  },
  connectedWallet: {
    type: String,
    default: null
  }
});

defineEmits([
  'connect-utxo',
  'connect-evm',
  'logout',
  'wallet-selected',
  'open-appkit'
]);


// Function to close the dropdown
const closeWalletDropdown = () => {
  handleWalletDropdown(false)
};

// Function to handle clicks outside the dropdown
const handleClickOutside = (event) => {
  const dropdown = document.getElementById('wallet-dropdown'); // Assuming you give an ID to your dropdown
  if (dropdown && !dropdown.contains(event.target)) {
    closeWalletDropdown();
  }
};

// Add event listener on mount and remove it on unmount
onMounted(() => {
  setTimeout(()=>{
    document.addEventListener('click', handleClickOutside);
  },100)
});

onBeforeUnmount(() => {
  document.removeEventListener('click', handleClickOutside);
});
</script>

<template>
  <div class="block sm:hidden absolute bottom-0 w-full mt-0 text-white z-50" id="wallet-dropdown">
    <div class="bg-[#1B1B1B] p-6 rounded-lg border-[#353535] border shadow-lg z-50 pb-[80px]">
      <h2 class="cursor-default mb-3 flex items-center">
        Operational wallet
        <span class="ml-2">
          <slot name="operational-wallet-icon"></slot>
        </span>
      </h2>

      <!-- Existing operational wallet display -->
      <div
        class="flex items-center justify-between rounded-full bg-[#262626] cursor-pointer py-2 px-4 border-transparent hover:border-green-500 border transition-all"
        @click="$emit('open-appkit')">
        <div class="flex items-center">
          <Jazzicon :address="user.wallet_address" :diameter="24" class="mr-2 flex justify-center items-center" />
          <div class="leading-[15px]">
            <div>{{ user.afns }}.apex</div>
            <div class="mt-0 text-xs text-gray-400 font-mono">
              {{
                user.wallet_address?.slice(0, 8) +
                '...' +
                user.wallet_address?.slice(-6)
              }}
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
        @click="$emit('wallet-selected', wallet)">
        <Jazzicon :address="wallet.address" :diameter="24" class="mr-2 flex justify-center items-center" />
        <div class="leading-[15px] w-3/4">
          <div class="mt-0 text-sm">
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
          <RepPrimaryButton :inversed="true" class="w-full justify-center" @click="$emit('connect-utxo')">
            UTXO
          </RepPrimaryButton>
          <div class="text-gray-400 text-center text-xs mt-1">
            Prime, Vector
          </div>
        </div>
        <div class="w-1/2">
          <RepPrimaryButton :inversed="true" class="w-full justify-center" @click="$emit('connect-evm')">
            EVM
          </RepPrimaryButton>
          <div class="text-gray-400 text-center text-xs mt-1">
            Nexus
          </div>
        </div>
      </div>

      <!-- Other menu items -->
      <ul class="py-2">
        <li class="rounded">
          <Link href="/profile/edit"
            class="hover:bg-[#262626] text-white active:text-primary px-4 py-2 flex items-center space-x-2 transition-all">
          <span>Settings</span>
          </Link>
        </li>
        <li class="rounded">
          <button
            class="hover:bg-[#262626] text-white active:text-primary px-4 py-2 w-full text-left flex items-center space-x-2 transition-all"
            @click="$emit('logout')">
            <span>Logout</span>
          </button>
        </li>
      </ul>
    </div>
  </div>
</template>