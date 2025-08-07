<script setup>
import { Link } from '@inertiajs/vue3';
import Jazzicon from 'vue3-jazzicon/src/components';
import RepPrimaryButton from "@/Components/RepPrimaryButton.vue";
import { onMounted, onBeforeUnmount } from 'vue';
import { useWalletHandler } from '../WalletHandler';

const { handleWalletDropdown, wallets, logout, connectEvm, connectEternl, openWalletAppKit } = useWalletHandler()

defineProps({
  user: {
    type: Object,
    required: true
  },
  accountData: {
    type: Object,
    default: () => ({ address: null })
  },
  connectedWallet: {
    type: String,
    default: null
  },
  reputationScoreCategoryColor:{
    type: String,
    required: true
  }
});

/** Function to close the dropdown */
const closeWalletDropdown = () => {
  handleWalletDropdown(false)
};

/** Executes the fn function argument passed to it, and closes the modal */
const handleButtonClick = (fn)=> {
  fn()
  closeWalletDropdown()
}

/** Click handler added to the body on mount of WalletDropdownMobile.vue.
 * Used to close the wallet dropdown when clicking outside of the wallet dropdown. */
const handleBodyClick = (event) => {
  const dropdown = document.getElementById('wallet-dropdown-mobile'); // mobile dropdown element
  if (dropdown && !dropdown.contains(event.target)) {
    closeWalletDropdown();
  }
};

// prevent body scroll, and add click event listener on mount
onMounted(() => {
  document.body.classList.add('overflow-hidden')
  setTimeout(() => {
    document.addEventListener('click', handleBodyClick);
  }, 100)

});

// re-enable body scroll, and remove click event listener
onBeforeUnmount(() => {
  document.body.classList.remove('overflow-hidden')
  document.removeEventListener('click', handleBodyClick);
});
</script>

<template>
  <div class="block sm:hidden fixed bottom-0 w-full h-screen bg-black bg-opacity-40 z-[998]">
    <div class="w-full fixed bottom-0 mt-0 text-white z-50" id="wallet-dropdown-mobile">
      <div class="bg-[#1B1B1B] p-6 rounded-lg border-[#353535] border shadow-lg z-50 pb-[80px]">
        <template v-if="user.afns">
          <h2 class="cursor-default mb-3 flex items-center">
            {{ user.wallet_address ? 'Operational wallet' : 'Account' }}
            <span class="ml-2">
              <slot name="operational-wallet-icon"></slot>
            </span>
          </h2>

          <!-- Existing operational wallet display -->
          <button type="button"
            class="flex items-center justify-between w-full rounded-full bg-[#262626] cursor-pointer py-2 px-4 border-transparent hover:border-green-500 border transition-all"
            @click="handleButtonClick(openWalletAppKit)">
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
          </button>

          <h2 class="cursor-default my-3" v-if="wallets.length > 0">
            Other wallets
          </h2>
          <button v-for="wallet in wallets" :key="wallet.id"
            type="button"
            class="flex mb-2 items-center justify-between w-full rounded-full bg-[#262626] cursor-pointer py-2 px-4 border-transparent hover:border-green-500 border transition-all"
            @click="(wallet)=> { handleButtonClick(() => console.log('Wallet selected', wallet)) }">
            <div class="leading-[15px] w-3/4 flex items-center">
              <Jazzicon :address="wallet.address" :diameter="24" class="mr-2 flex justify-center items-center" />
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
          </button>

          <h2 class="cursor-default my-3">
            Connect new wallet
          </h2>
          <div class="flex space-x-2">
            <div class="w-1/2">
              <RepPrimaryButton :inversed="true" class="w-full justify-center" type="button" :color="reputationScoreCategoryColor" @click="handleButtonClick(connectEternl)">
                UTXO
              </RepPrimaryButton>
              <div class="text-gray-400 text-center text-xs mt-1">
                Prime, Vector
              </div>
            </div>
            <div class="w-1/2">
              <RepPrimaryButton :inversed="true" class="w-full justify-center" type="button" :color="reputationScoreCategoryColor" @click="handleButtonClick(connectEvm)">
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
            <Link href="/profile/edit" @click="closeWalletDropdown"
              class="hover:bg-[#262626] text-white active:text-primary px-4 py-2 flex items-center space-x-2 transition-all">
              Settings
            </Link>
          </li>
          <li class="rounded">
            <button
              class="hover:bg-[#262626] text-white active:text-primary px-4 py-2 w-full text-left flex items-center space-x-2 transition-all"
              @click="handleButtonClick(logout)">
              Logout
            </button>
          </li>
        </ul>
        <div>
          <RepPrimaryButton :inversed="false" type="button" class="w-full justify-center closeOnClick"
            :color="reputationScoreCategoryColor"
            @click="closeWalletDropdown">
            Close
          </RepPrimaryButton>
        </div>
      </div>
    </div>
  </div>
</template>