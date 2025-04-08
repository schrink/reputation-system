<script setup>
import { ref } from 'vue';
import { usePage, router, Link } from '@inertiajs/vue3';
import Jazzicon from 'vue3-jazzicon/src/components';
import { useAppKit, useAppKitAccount, useDisconnect } from "@reown/appkit/vue";
import RepPrimaryButton from "@/Components/RepPrimaryButton.vue";
import Avatar from "@/Components/RepScore/Avatar.vue";
import { Buffer } from 'buffer';

// Mesh SDK
import { BrowserWallet } from '@meshsdk/core';

/**
 * Utility: Convert a string to a hex string for signData()
 */
function stringToHex(str) {
  return Array.from(new TextEncoder().encode(str))
    .map(byte => byte.toString(16).padStart(2, '0'))
    .join('');
}

// Wallet and dropdown state
const showDropdown = ref(false);
const connectedWallet = ref(null);

// Inertia + AppKit references
const appkit = useAppKit();
const accountData = useAppKitAccount();
const { disconnect } = useDisconnect();
const page = usePage();
const wallets = page.props.wallets || [];

// getting preferredRole to display wallet avatar, setting to 1 if its unset
const preferredRole = (page.props.auth.user.profile && page.props.auth.user.profile.preferredRole && page.props.auth.user.profile.preferredRole) ?? 1;

/**
 * Fetches the currently connected Eternl wallet (if available) using Mesh
 * and stores the address as returned (which is in hex format per CIP‑30).
 */
const getConnectedWallet = async () => {
  try {
    // Check if Eternl is installed first
    if (!window?.cardano?.eternl) {
      console.warn('Eternl wallet extension not found.');
      connectedWallet.value = null;
      return;
    }

    // First try to enable Eternl directly
    try {
      await window.cardano.eternl.enable();
    } catch (error) {
      // console.warn('Failed to enable Eternl directly:', error);
      if (error?.info === 'no account set') {
        connectedWallet.value = null;
        return;
      }
    }

    // Now try with Mesh SDK
    const availableWallets = await BrowserWallet.getAvailableWallets();
    const eternlWallet = availableWallets.find(wallet => wallet.name === 'eternl');
    if (!eternlWallet) {
      console.warn('Eternl wallet not found in available wallets.');
      connectedWallet.value = null;
      return;
    }

    const eternlApi = await BrowserWallet.enable('eternl');
    const usedAddresses = await eternlApi.getUsedAddresses();
    if (!usedAddresses.length) {
      console.warn('No addresses found in Eternl.');
      connectedWallet.value = null;
      return;
    }
    
    // Per CIP-30, usedAddresses are returned as hex strings.
    connectedWallet.value = usedAddresses[0];
    console.log('Connected CIP-30 address (hex):', connectedWallet.value);
  } catch (error) {
    console.info('Failed to get connected wallet:', error);
    connectedWallet.value = null;
  }
};

/**
 * Shows/hides the dropdown and fetches wallet info only when opening.
 */
const handleDropdown = async (state) => {
  showDropdown.value = state;
  if (state) {
    try {
      await getConnectedWallet();
    } catch (error) {
      // If it's our user-friendly error, we can show it directly
      if (error.message.includes('Please create or select')) {
        alert(error.message);
      }
    }
  }
};

// Format the existing user address or name for display
let formattedAddress = '';
if (page.props.auth.user) {
  const address = page.props.auth.user.afns ?? page.props.auth.user.wallet_address;
  formattedAddress = page.props.auth.user.afns
    ? `${address}.apex`
    : `${address?.slice(0, 6)}...${address?.slice(-6)}`;
}

/**
 * Connect to Eternl wallet and sign a message using Mesh's CIP‑30.
 * Since Eternl returns the address in hex, no bech32 conversion is needed.
 */
const connectEternl = async () => {
  if (!window?.cardano?.eternl) {
    alert('Eternl wallet not found. Please install the Eternl extension.');
    return;
  }

  try {
    const eternlApi = await window.cardano.eternl.enable();
    const usedAddresses = await eternlApi.getUsedAddresses();
    if (!usedAddresses.length) {
      alert('No used addresses found in Eternl.');
      return;
    }
    // Use the first address as the hex address
    const hexAddress = usedAddresses[0];
    // Prepare a message; you may adjust the format as needed.
    const message = `Connect:${connectedWallet.value}`;
    const hexMessage = stringToHex(message);

    // Sign the message using CIP-30 signData
    const signedData = await eternlApi.signData(hexAddress, hexMessage);

    // Post the data to your backend
    router.post('/profile/add-wallet', {
      address: connectedWallet.value,
      message: message,
      signature: signedData
    });

    console.log('Signed data submitted:', signedData);
  } catch (error) {
    console.error('Could not connect or sign data with Eternl wallet:', error);
    alert('Failed to connect or sign data with Eternl.');
  }
};

const connectEvm = () => {
  disconnect();
  setTimeout(() => {
    appkit.open();
  }, 400);
};

const logout = async () => {
  await disconnect();
  router.visit('/logout', { method: 'post' });
};
</script>

<template>
  <div
    class="relative inline-block"
    @mouseenter="handleDropdown(true)"
    @mouseleave="handleDropdown(false)"
  >
    <!-- Wallet Trigger -->
    <div
      class="flex items-center bg-gray-800 text-white px-4 py-2 rounded-full cursor-pointer"
      style="border: 2px solid transparent; border-radius: 9999px; background-clip: padding-box; position: relative;"
    >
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
        <Avatar :category-id="preferredRole" :size="30" class="mr-2" />
        <span>{{ formattedAddress }}</span>
      </div>
    </div>

    <!-- Dropdown -->
    <div
      v-if="showDropdown"
      class="absolute right-0 top-full mt-0 pt-2 text-white z-50"
    >
      <div
        class="bg-[#1B1B1B] p-6 rounded-lg border-[#353535] border shadow-lg z-50"
      >
        <h2 class="cursor-default mb-3 flex items-center">
          Operational wallet
          <span class="ml-2">
            <!-- Optional icon here -->
          </span>
        </h2>

        <!-- Existing operational wallet display -->
        <div
          class="flex items-center justify-between rounded-full bg-[#262626] cursor-pointer py-2 px-4 border-transparent hover:border-green-500 border transition-all"
          @click="appkit.open"
        >
          <div class="flex items-center">
            <Jazzicon
              :address="page.props.auth.user.wallet_address"
              :diameter="24"
              class="mr-2 flex justify-center items-center"
            />
            <div class="leading-[15px]">
              <div>{{ page.props.auth.user.afns }}.apex</div>
              <div class="mt-0 text-xs text-gray-400 font-mono">
                {{
                  page.props.auth.user.wallet_address?.slice(0, 8) +
                  '...' +
                  page.props.auth.user.wallet_address?.slice(-6)
                }}
              </div>
            </div>
          </div>
          <div
            class="rounded-full w-3 h-3 ml-4"
            :class="page.props.auth.user.wallet_address?.toLowerCase() === accountData.address?.toLowerCase() ? 'bg-green-500' : 'bg-gray-500'"
          ></div>
        </div>

        <h2 class="cursor-default my-3" v-if="wallets.length > 0">
          Other wallets
        </h2>
        <div
          v-for="wallet in wallets"
          :key="wallet.id"
          class="flex mb-2 items-center rounded-full bg-[#262626] cursor-pointer py-2 px-4 border-transparent hover:border-green-500 border transition-all"
        >
          <Jazzicon :address="wallet.address" :diameter="24" class="mr-2 flex justify-center items-center" />
          <div class="leading-[15px] w-3/4">
            <div class="mt-0 text-sm">
              {{ wallet.address?.slice(0, 8) + '...' + wallet.address?.slice(-6) }}
            </div>
          </div>
          <div
            v-if="wallet.network === 'nexus'"
            :class="wallet.address.toLowerCase() === accountData.address?.toLowerCase() ? 'bg-green-500' : 'bg-gray-500'"
            class="rounded-full w-3 h-3 ml-4"
          ></div>
          <div
            v-else
            :class="wallet.address.toLowerCase() === connectedWallet?.toLowerCase() ? 'bg-green-500' : 'bg-gray-500'"
            class="rounded-full w-3 h-3 ml-4"
          ></div>
        </div>

        <h2 class="cursor-default my-3">
          Connect new wallet
        </h2>
        <div class="flex space-x-2">
          <div class="w-1/2">
            <!-- UTXO button: connect Eternl -->
            <RepPrimaryButton :inversed="true" class="w-full justify-center" @click="connectEternl">
              UTXO
            </RepPrimaryButton>
            <div class="text-gray-400 text-center text-xs mt-1">
              Prime, Vector
            </div>
          </div>
          <div class="w-1/2">
            <!-- EVM button: reownKit logic -->
            <RepPrimaryButton :inversed="true" class="w-full justify-center" @click="connectEvm">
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
            <Link
              href="/profile/edit"
              class="hover:bg-[#262626] text-white active:text-primary px-4 py-2 flex items-center space-x-2 transition-all"
            >
              <span>Settings</span>
            </Link>
          </li>
          <li class="rounded">
            <button
              class="hover:bg-[#262626] text-white active:text-primary px-4 py-2 w-full text-left flex items-center space-x-2 transition-all"
              @click="logout"
            >
              <span>Logout</span>
            </button>
          </li>
        </ul>
      </div>
    </div>
  </div>
</template>

<style scoped></style>
