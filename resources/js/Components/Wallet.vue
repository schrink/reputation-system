<script setup>
import {ref, onMounted} from 'vue'
import {usePage, router, Link} from '@inertiajs/vue3'
import Jazzicon from 'vue3-jazzicon/src/components'
import {useAppKit, useAppKitAccount, useDisconnect} from "@reown/appkit/vue"
import RepPrimaryButton from "@/Components/RepPrimaryButton.vue"
import Avatar from "@/Components/RepScore/Avatar.vue"
import {Address} from "@emurgo/cardano-serialization-lib-asmjs"


// Possibly needed if you use `Buffer` to convert strings to hex:
import {Buffer} from 'buffer'

const {disconnect} = useDisconnect()

const showDropdown = ref(false)
const appkit = useAppKit()
const accountData = useAppKitAccount()
const page = usePage()
const wallets = page.props.wallets || [];
const connectedWallet = ref(null);

/**
 * Fetch the currently connected wallet from Eternl.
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

        // Try to get the connected addresses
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

        const cardanoAddress = usedAddresses[0];
        const addressBytes = Buffer.from(cardanoAddress, 'hex');
        connectedWallet.value = Address.from_bytes(addressBytes).to_bech32();

        console.log("Currently connected wallet:", connectedWallet.value);
    } catch (error) {
       // console.error('Failed to get connected wallet:', error);
        connectedWallet.value = null;
    }
};
// Run when the component is mounted
onMounted(getConnectedWallet);

let formattedAddress = ''
if (page.props.auth.user) {
    const address = page.props.auth.user.afns ?? page.props.auth.user.wallet_address
    formattedAddress = page.props.auth.user.afns
        ? address + '.apex'
        : address?.slice(0, 6) + '...' + address?.slice(-6)
}

const openModal = () => {
    appkit.open()
}

const connectEvm = () => {
    disconnect()
    setTimeout(() => {
         appkit.open()
    }, 400)

}

const logout = async () => {
    await disconnect()
    router.visit('/logout', {method: 'post'})
}

/**
 * Connect to the Eternl wallet and sign a message so the user
 * can register this Cardano wallet on their account.
 */
const connectEternl = async () => {
    // 1) Check if Eternl is installed
    if (!window?.cardano?.eternl) {
        alert('Eternl wallet not found. Please install the Eternl extension.')
        return
    }


    try {
        // 2) Enable Eternl
        const eternlApi = await window.cardano.eternl.enable()

        // 3) Obtain addresses. getUsedAddresses() returns an array of base58-encoded addresses
        const usedAddresses = await eternlApi.getUsedAddresses()
        if (!usedAddresses.length) {
            alert('No used addresses found in Eternl.')
            return
        }
        const cardanoAddress = usedAddresses[0]
        const addressBytes = Buffer.from(cardanoAddress, 'hex');
        const bech32Addr = Address.from_bytes(addressBytes).to_bech32();

        // Create a message to sign
        const message = `Connect:${bech32Addr}`;


        // CIP-30 signData requires the message in hex
        const hexMessage = Buffer.from(message, 'utf8').toString('hex')

        // 4) Sign the message with the first used address
        const signedData = await eternlApi.signData(bech32Addr, hexMessage)

        // `signedData` usually contains { key: "...", signature: "..." }

        // 5) Send the data to your server for verification/storage
        //    Example: pass the address, original message, and signature
        router.post('/profile/add-wallet', {
            address: bech32Addr,
            message: message,
            signature: signedData
        })

        // If successful, you can show a success message or update UI
        console.log('Signed data sent to backend:', signedData)
    } catch (error) {
        console.error('Could not connect or sign data with Eternl wallet:', error)
        alert('Failed to connect or sign data with Eternl.')
    }
}
</script>

<template>
    <div
        class="relative inline-block"
        @mouseenter="showDropdown = true; getConnectedWallet()"
        @mouseleave="showDropdown = false"
    >
        <!-- Trigger -->
        <div
            class="flex items-center bg-gray-800 text-white px-4 py-2 rounded-full cursor-pointer"
            style="
        border: 2px solid transparent;
        border-radius: 9999px;
        background-clip: padding-box;
        position: relative;
      "
        >
            <!-- Gradient border effect -->
            <div
                class="absolute inset-0 rounded-full pointer-events-none"
                style="
          border: 2px solid transparent;
          background: linear-gradient(180deg, #524D4D, rgba(105, 67, 68, 0.1)) border-box;
          mask-image: radial-gradient(white, black);
          border-radius: inherit;
          z-index: 0;
        "
            >
                <div
                    class="absolute inset-0 rounded-full bg-gray-800 pointer-events-none"
                    style="border-radius: inherit; z-index: -1;"
                ></div>
            </div>

            <div class="flex items-center z-10">
                <Avatar
                    :category-id="page.props.auth.user.profile.preferredRole"
                    :size="30"
                    class="mr-2"
                />
                <span>{{ formattedAddress }}</span>
            </div>
        </div>

        <!-- Dropdown -->
        <div
            v-if="showDropdown"
            class="absolute right-0 top-full mt-0 pt-2 text-white z-50"
        >
            <div class="bg-[#1B1B1B] p-6 rounded-lg border-[#353535] border shadow-lg z-50">
                <h2 class="cursor-default mb-3 flex items-center">
                    Operational wallet
                    <!-- Icon -->
                    <span class="ml-2">
            <!-- ...icon code... -->
          </span>
                </h2>

                <!-- Existing operational wallet display -->
                <div
                    class="flex items-center justify-between rounded-full bg-[#262626] cursor-pointer py-2 px-4 border-transparent hover:border-green-500 border transition-all"
                >
                    <div class="flex items-center" @click="openModal">
                        <Jazzicon
                            :address="page.props.auth.user.wallet_address"
                            :diameter="24"
                            class="mr-2 flex justify-center items-center"
                        />
                        <div class="leading-[15px]">
                            <div>{{ page.props.auth.user.afns }}.apex</div>
                            <div class="mt-0 text-xs text-gray-400 font-mono">
                                {{
                                    page.props.auth.user.wallet_address?.slice(0, 8) + '...' +
                                    page.props.auth.user.wallet_address?.slice(-6)
                                }}
                            </div>
                        </div>
                    </div>
                    <div
                        class="rounded-full w-3 h-3 ml-4"
                        :class="page.props.auth.user.wallet_address?.toLowerCase() == accountData.address?.toLowerCase() ? 'bg-green-500' : 'bg-gray-500'"
                    ></div>
                </div>

                <h2 class="cursor-default my-3" v-if="wallets.length > 0">Other wallets</h2>
                <div v-for="wallet in wallets" :key="wallet.id"
                     class="flex mb-2 items-center rounded-full bg-[#262626] cursor-pointer py-2 px-4 border-transparent hover:border-green-500 border transition-all"
                >
                    <Jazzicon
                        :address="wallet.address"
                        :diameter="24"
                        class="mr-2 flex justify-center items-center"
                    />
                    <div class="leading-[15px] w-3/4">
                        <div class="mt-0 text-sm">
                            {{
                                wallet.address?.slice(0, 8) + '...' +
                                wallet.address?.slice(-6)
                            }}
                        </div>
                    </div>
                    <!-- Highlight connected wallet -->
                    <div v-if="wallet.network === 'nexus'" :class="wallet.address?.toLowerCase() === accountData.address?.toLowerCase() ? 'bg-green-500' : 'bg-gray-500'"
                         class="rounded-full w-3 h-3 ml-4"></div>
                    <div v-else :class="wallet.address?.toLowerCase() === connectedWallet?.toLowerCase() ? 'bg-green-500' : 'bg-gray-500'"
                         class="rounded-full w-3 h-3 ml-4"></div>
                </div>

                <h2 class="cursor-default my-3">Connect new wallet</h2>
                <div class="flex space-x-2">
                    <div class="w-1/2">
                        <!-- UTXO button => connect Eternl -->
                        <RepPrimaryButton
                            :inversed="true"
                            class="w-full justify-center"
                            @click="connectEternl"
                        >
                            UTXO
                        </RepPrimaryButton>
                        <div class="text-gray-400 text-center text-xs mt-1">
                            Prime, Vector
                        </div>
                    </div>

                    <div class="w-1/2">
                        <!-- EVM button => reownKit logic -->
                        <RepPrimaryButton :inversed="true" class="w-full justify-center"
                        @click="connectEvm">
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
                            <!-- icon -->
                            <span>Settings</span>
                        </Link>
                    </li>
                    <li class="rounded">
                        <button
                            class="hover:bg-[#262626] text-white active:text-primary px-4 py-2 w-full text-left flex items-center space-x-2 transition-all"
                            @click="logout"
                        >
                            <!-- icon -->
                            <span>Logout</span>
                        </button>
                    </li>
                </ul>
            </div>
        </div>
    </div>
</template>

<style scoped></style>
