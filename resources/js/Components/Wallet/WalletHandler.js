/** 
 * WalletHandler.js - this wallet handler has method to handle the display of the interface for appkit, as well as loging in or loging out, etc
 * */

import { ref } from 'vue';
import { usePage, router } from '@inertiajs/vue3';
import { useAppKit, useDisconnect } from "@reown/appkit/vue";
import { BrowserWallet } from '@meshsdk/core';

/**
 * Utility: Convert a string to a hex string for signData()
 */
function stringToHex(str) {
  return Array.from(new TextEncoder().encode(str))
    .map(byte => byte.toString(16).padStart(2, '0'))
    .join('');
}

// Create a wallet handler store
const isInitialized = ref(false)
const showDropdown = ref(false);
const connectedWallet = ref(null);
const wallets = ref([]);
const preferredRole = ref(1);

const appkit = useAppKit();
const { disconnect } = useDisconnect();
const page = usePage();

/**
 * Initialize the store with page props - only called once, 
 * in the exported useWalletHandler() function when imported into another component.
 * Not callable twice (after isInitialized is once set to true)
 */
const initializeStore = () => {
  if (isInitialized.value) return;

  wallets.value = page.props.wallets || [];
  preferredRole.value = (page.props.auth.user.profile && page.props.auth.user.profile.preferredRole) ?? 1;

  isInitialized.value = true;
};


/**
 * Fetches the currently connected Eternl wallet (if available) using Mesh
 * and stores the address as returned (which is in hex format per CIP‑30).
 */
const getConnectedWallet = async () => {
  try {
    if (!window?.cardano?.eternl) {
      console.warn('Eternl wallet extension not found.');
      connectedWallet.value = null;
      return;
    }

    try {
      await window.cardano.eternl.enable();
    } catch (error) {
      if (error?.info === 'no account set') {
        connectedWallet.value = null;
        return;
      }
    }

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

    connectedWallet.value = usedAddresses[0];
    console.log('Connected CIP-30 address (hex):', connectedWallet.value);
  } catch (error) {
    console.info('Failed to get connected wallet:', error);
    connectedWallet.value = null;
  }
};

/**
 * Shows/hides the dropdown and fetches wallet info only when opening depending on the state argument you pass in Shows/hides -> true/false
 */
const handleWalletDropdown = async (state) => {
  showDropdown.value = state;
  if (state) {
    await getConnectedWallet();
  }
};

/**
 * Toggles the dropdowns current visibility. Takes current value of newState and calls handleWalletDropdown with the newState argument
 */
const toggleWalletDropdown = async () => {
  const newState = !showDropdown.value
  handleWalletDropdown(newState)
}

/** Shortcut to open appkit */
const openWalletAppKit = () => {
  appkit.open()
}

/**
 * Connect to Eternl wallet and sign a message using Mesh's CIP‑30.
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
    const hexAddress = usedAddresses[0];
    const message = `Connect:${connectedWallet.value}`;
    const hexMessage = stringToHex(message);
    const signedData = await eternlApi.signData(hexAddress, hexMessage);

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

// Export the store functions and state
export const useWalletHandler = () => {
  initializeStore()

  return {
    showDropdown,
    connectedWallet,
    wallets,
    preferredRole,
    initializeStore,
    handleWalletDropdown,
    toggleWalletDropdown,
    openWalletAppKit,
    connectEternl,
    connectEvm,
    logout,
  };
};

