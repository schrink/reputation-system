<script setup>
import { ref } from 'vue';
import { usePage, router } from '@inertiajs/vue3';
import { useAppKit, useAppKitAccount, useDisconnect } from "@reown/appkit/vue";
import Avatar from "@/Components/RepScore/Avatar.vue";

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
const toggleWalletDropdown = async () => {
    const newState = !showDropdown.value;
    showDropdown.value = newState;
    if (newState) {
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
    <div class="relative inline-block" @click="toggleWalletDropdown()">
        <!-- Wallet Trigger -->
        <div class="flex items-center lg:relative bg-gray-800 text-white lg:px-3 lg:py-2 p-2 rounded-full cursor-pointer"
            style="border: 2px solid transparent; border-radius: 9999px; background-clip: padding-box; position: relative;">
            <!-- chevron - for smaller screens-->
            <svg class="block lg:hidden absolute bottom-0 right-0 z-20 w-[16px] h-[17px]" width="16" height="17"
                viewBox="0 0 16 17" fill="none" xmlns="http://www.w3.org/2000/svg">
                <rect x="0.666667" y="0.666667" width="14.6667" height="14.6667" rx="7.33333" fill="#353535"
                    stroke="#353535" stroke-width="1.33333" />
                <path d="M8 11.2666L4 7.26659L4.93333 6.33325L8 9.39992L11.0667 6.33325L12 7.26659L8 11.2666Z"
                    fill="white" />
            </svg>

            <!-- Gradient border effect -->
            <div class="absolute inset-0 rounded-full pointer-events-none"
                style="border: 2px solid transparent; background: linear-gradient(180deg, #524D4D, rgba(105, 67, 68, 0.1)) border-box; mask-image: radial-gradient(white, black); border-radius: inherit; z-index: 0;">
                <div class="absolute inset-0 rounded-full bg-gray-800 pointer-events-none"
                    style="border-radius: inherit; z-index: -1;"></div>
            </div>
            <div class="flex items-center z-10">
                <Avatar :category-id="preferredRole" :size="30" />
                <span class="hidden lg:block ml-2">{{ formattedAddress }}</span>

            </div>
        </div>
    </div>
</template>
