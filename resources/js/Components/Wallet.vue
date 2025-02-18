<script setup>
import { ref, onMounted, defineAsyncComponent } from 'vue'
import { usePage, router, Link } from '@inertiajs/vue3'
import Jazzicon from 'vue3-jazzicon/src/components'
import { useAppKit, useAppKitAccount, useDisconnect } from "@reown/appkit/vue"
import RepPrimaryButton from "@/Components/RepPrimaryButton.vue"
import Avatar from "@/Components/RepScore/Avatar.vue"

// Buffer is needed for handling hex conversions
import { Buffer } from 'buffer'

// Lazy load `@emurgo/cardano-serialization-lib-asmjs` only when needed
let CardanoSerializationLib = null;

const loadCardanoLib = async () => {
    if (!CardanoSerializationLib) {
        CardanoSerializationLib = await import("@emurgo/cardano-serialization-lib-asmjs-gc");
    }
    return CardanoSerializationLib;
};

// Wallet and dropdown management
const showDropdown = ref(false);
const appkit = useAppKit();
const accountData = useAppKitAccount();
const { disconnect } = useDisconnect();
const page = usePage();
const wallets = page.props.wallets || [];
const connectedWallet = ref(null);

/**
 * Fetches the currently connected Eternl wallet and converts its address.
 */
const getConnectedWallet = async () => {
    if (!window?.cardano?.eternl) {
        console.warn('Eternl wallet not found.');
        connectedWallet.value = null;
        return;
    }

    try {
        const isWalletEnabled = await window.cardano.eternl.isEnabled();
        if (!isWalletEnabled) {
            console.warn('Eternl is not enabled.');
            connectedWallet.value = null;
            return;
        }

        const eternlApi = await window.cardano.eternl.enable();
        let usedAddresses = [];

        try {
            usedAddresses = await eternlApi.getUsedAddresses();
        } catch (addressError) {
            console.warn('No account selected in Eternl.');
            connectedWallet.value = null;
            return;
        }

        if (!usedAddresses.length) {
            console.warn('No connected addresses in Eternl.');
            connectedWallet.value = null;
            return;
        }

        // Load Cardano serialization library dynamically
        const cardano = await loadCardanoLib();
        const { Address } = cardano;

        const cardanoAddress = usedAddresses[0];
        const addressBytes = Buffer.from(cardanoAddress, 'hex');
        connectedWallet.value = Address.from_bytes(addressBytes).to_bech32();

        console.log("Currently connected wallet:", connectedWallet.value);
    } catch (error) {
        console.error('Failed to get connected wallet:', error);
        connectedWallet.value = null;
    }
};

// Only fetch wallet info when the dropdown is opened
const handleDropdown = async (state) => {
    showDropdown.value = state;
    if (state) {
        await getConnectedWallet();
    }
};

// Format the wallet address for display
let formattedAddress = ''
if (page.props.auth.user) {
    const address = page.props.auth.user.afns ?? page.props.auth.user.wallet_address;
    formattedAddress = page.props.auth.user.afns
        ? `${address}.apex`
        : `${address?.slice(0, 6)}...${address?.slice(-6)}`;
}

// Open the AppKit wallet modal
const openModal = () => {
    appkit.open();
};

const connectEvm = () => {
    disconnect();
    setTimeout(() => {
        appkit.open();
    }, 400);
};

// Logout the user and disconnect the wallet
const logout = async () => {
    await disconnect();
    router.visit('/logout', { method: 'post' });
};

/**
 * Connect to Eternl wallet and sign a message for verification.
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

        const cardano = await loadCardanoLib();
        const { Address } = cardano;

        const cardanoAddress = usedAddresses[0];
        const addressBytes = Buffer.from(cardanoAddress, 'hex');
        const bech32Addr = Address.from_bytes(addressBytes).to_bech32();

        // Create a message for signing
        const message = `Connect:${bech32Addr}`;
        const hexMessage = Buffer.from(message, 'utf8').toString('hex');

        const signedData = await eternlApi.signData(bech32Addr, hexMessage);

        // Send signed data to backend
        router.post('/profile/add-wallet', {
            address: bech32Addr,
            message: message,
            signature: signedData
        });

        console.log('Signed data sent to backend:', signedData);
    } catch (error) {
        console.error('Could not connect or sign data with Eternl wallet:', error);
        alert('Failed to connect or sign data with Eternl.');
    }
};
</script>

<template>
    <div
        class="relative inline-block"
        @mouseenter="handleDropdown(true)"
        @mouseleave="handleDropdown(false)"
    >
        <!-- Wallet Trigger -->
        <div class="flex items-center bg-gray-800 text-white px-4 py-2 rounded-full cursor-pointer">
            <Avatar :category-id="page.props.auth.user.profile.preferredRole" :size="30" class="mr-2" />
            <span>{{ formattedAddress }}</span>
        </div>

        <!-- Dropdown -->
        <div v-if="showDropdown" class="absolute right-0 top-full mt-2 text-white z-50">
            <div class="bg-[#1B1B1B] p-6 rounded-lg border-[#353535] border shadow-lg">
                <h2 class="cursor-default mb-3">Operational wallet</h2>

                <div class="flex items-center bg-[#262626] py-2 px-4 rounded-full cursor-pointer">
                    <Jazzicon :address="page.props.auth.user.wallet_address" :diameter="24" class="mr-2" />
                    <div class="leading-[15px]">
                        <div>{{ page.props.auth.user.afns }}.apex</div>
                        <div class="text-xs text-gray-400">
                            {{
                                page.props.auth.user.wallet_address?.slice(0, 8) + '...' +
                                page.props.auth.user.wallet_address?.slice(-6)
                            }}
                        </div>
                    </div>
                </div>

                <h2 v-if="wallets.length > 0" class="cursor-default my-3">Other wallets</h2>
                <div v-for="wallet in wallets" :key="wallet.id" class="flex mb-2 items-center py-2 px-4 rounded-full bg-[#262626] cursor-pointer">
                    <Jazzicon :address="wallet.address" :diameter="24" class="mr-2" />
                    <div class="text-sm">{{ wallet.address?.slice(0, 8) }}...{{ wallet.address?.slice(-6) }}</div>
                </div>

                <h2 class="cursor-default my-3">Connect new wallet</h2>
                <div class="flex space-x-2">
                    <RepPrimaryButton class="w-1/2" @click="connectEternl">UTXO</RepPrimaryButton>
                    <RepPrimaryButton class="w-1/2" @click="connectEvm">EVM</RepPrimaryButton>
                </div>

                <ul class="py-2">
                    <li><Link href="/profile/edit" class="block px-4 py-2">Settings</Link></li>
                    <li><button @click="logout" class="block px-4 py-2 w-full text-left">Logout</button></li>
                </ul>
            </div>
        </div>
    </div>
</template>

<style scoped></style>
