/** 
 * WalletHandler.js - this wallet handler has method to handle the display of the interface for appkit, as well as loging in or loging out, etc
 * */

import { ref, computed } from 'vue';
import { usePage, router } from '@inertiajs/vue3';
import { useAppKit, useDisconnect } from "@reown/appkit/vue";
import { BrowserWallet } from '@meshsdk/core';
import axios from 'axios';

/**
 * Utility: Convert a string to a hex string for signData()
 */
function stringToHex(str) {
  return Array.from(new TextEncoder().encode(str))
    .map(byte => byte.toString(16).padStart(2, '0'))
    .join('');
}

const appkit = useAppKit();
const { disconnect } = useDisconnect();
const page = usePage();

const { VITE_ETERNL_APPKIT_KEY } = import.meta.env;

// Wallet Store wallet state variables
const showDropdown = ref(false); // determines if a desktop (or mobile) dropdown will be visible
const connectedWallet = ref(null); // the wallet which is connected
const wallets = computed(() => page.props.wallets || []); // all wallets the user has connected (example, multiple metamask wallets in the list)


// Wallet Store methods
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
  console.log('🔘 User clicked AppKit wallet connect button');
  window.userClickedWallet = true; // Mark that user explicitly clicked wallet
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
    
    const usedAddresses = await eternlApi.getUsedAddresses(); // @todo - NOT CONFIRMED - consider using eternlApi.getChangeAddress() or eternlApi.getUnusedAddresses()
    if (!usedAddresses.length) {
      alert('No used addresses found in Eternl - an address with a positive balance is required.');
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
  console.log('🔘 User clicked EVM wallet connect button');
  window.userClickedWallet = true; // Mark that user explicitly clicked wallet
  disconnect();
  setTimeout(() => {
    appkit.open();
  }, 400);
};

const logout = async () => {
  await disconnect();
  try {
    await axios.post('/logout');
    window.location.href = "/";
  } catch (error) {
    console.error("Logout failed:", error);
    // still force reload even if logout fails
    window.location.href = "/";
  }
};

// Export the store functions and state
export const useWalletHandler = () => {
  return {
    showDropdown,
    connectedWallet,
    wallets,
    handleWalletDropdown,
    toggleWalletDropdown,
    openWalletAppKit,
    connectEternl,
    connectEvm,
    logout,
  };
};

