<script setup>
import { computed, watch } from 'vue';
import { usePage } from '@inertiajs/vue3';
import WalletDropdownDesktop from './WalletDropdownDesktop.vue';
import Avatar from "@/Components/RepScore/Avatar.vue";
import { useAppKitAccount } from '@reown/appkit/vue';
import { useWalletHandler } from '../WalletHandler.js';

const {
  showDropdown,
  handleWalletDropdown,
} = useWalletHandler();

defineProps({
  reputationScoreCategoryColor:{
    type: String,
    required: true
  }
});

// Inertia + AppKit references
const accountData = useAppKitAccount();
const page = usePage();

// passed to avatar component for setting avatar and background color display based on preferredRole
const preferredRole = computed(() => page.props.auth.user.profile?.['preferredRole'] ?? 1);

const preferredGender = computed(() => page.props.auth.user.profile?.['preferredGender'] ?? 'masculine');

// Format the existing user address or name for display
const formattedAddress = computed(() => {
  const user = page.props.auth.user;
  if (user) {
    // For users with AFNS
    if (user.afns) {
      return `${user.afns}.apex`;
    }
    // For users with wallet address
    if (user.wallet_address) {
      return `${user.wallet_address.slice(0, 6)}...${user.wallet_address.slice(-6)}`;
    }
    // For social users without wallet
    if (user.email) {
      return user.email.length > 20 ? `${user.email.slice(0, 17)}...` : user.email;
    }
  }
  return 'Social User';
});
</script>

<template>
  <div
    class="relative inline-block"
    @mouseenter="handleWalletDropdown(true)"
    @mouseleave="handleWalletDropdown(false)"
  >
    <!-- Wallet Trigger -->
    <div
      class="flex items-center lg:relative bg-gray-800 text-white lg:px-3 lg:py-2 p-2 rounded-full cursor-pointer"
      style="border: 2px solid transparent; border-radius: 9999px; background-clip: padding-box; position: relative;"
    >
      <!-- chevron - for smaller screens-->
      <svg class="block lg:hidden absolute bottom-0 right-0 z-20 w-[16px] h-[17px]" width="16" height="17" viewBox="0 0 16 17" fill="none" xmlns="http://www.w3.org/2000/svg">
        <rect x="0.666667" y="0.666667" width="14.6667" height="14.6667" rx="7.33333" fill="#353535" stroke="#353535" stroke-width="1.33333"/>
        <path d="M8 11.2666L4 7.26659L4.93333 6.33325L8 9.39992L11.0667 6.33325L12 7.26659L8 11.2666Z" fill="white"/>
      </svg>

      <!-- Gradient border effect -->
      <div
        class="absolute inset-0 rounded-full pointer-events-none"
        style="border: 2px solid transparent; background: linear-gradient(180deg, #524D4D, rgba(105, 67, 68, 0.1)) border-box; mask-image: radial-gradient(white, black); border-radius: inherit; z-index: 0;"
      >
        <div
          class="absolute inset-0 rounded-full bg-gray-800 pointer-events-none"
          style="border-radius: inherit; z-index: -1;"
        ></div>
      </div>
      <div class="flex items-center z-10">
        <Avatar :category-id="preferredRole" :preferred-gender="preferredGender" :size="40" :override-size="30" />
        <span class="hidden lg:block ml-2" data-matomo-mask="true">{{ formattedAddress }}</span>
      </div>
    </div>

    <!-- Dropdown desktop-->
    <WalletDropdownDesktop
      v-if="showDropdown"
      :user="page.props.auth.user"
      :account-data="accountData"
      :reputationScoreCategoryColor="reputationScoreCategoryColor"
    />
  </div>
</template>

<style scoped></style>
