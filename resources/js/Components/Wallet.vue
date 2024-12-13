<script setup>
import {Head, Link, usePage} from '@inertiajs/vue3';
import Jazzicon from 'vue3-jazzicon/src/components';
import { useAppKit} from "@reown/appkit/vue";

const appkit = useAppKit();

const page = usePage();

let formattedAddress = '';

if (page.props.auth.user) {
    const address = page.props.auth.user.afns ?? page.props.auth.user.wallet_address;
    if (page.props.auth.user.afns) {
        formattedAddress = address + '.apex';
    } else {
        formattedAddress = address?.slice(0, 6) + '...' + address?.slice(-6);
        // formattedAddress = address;
    }

}


const openModal = () => {
    appkit.open()
}
</script>


<template>
    <div class="flex items-center bg-gray-800 text-white px-4 py-2 rounded-full relative"
         style="border: 2px solid transparent;
            border-radius: 9999px;
            background-clip: padding-box;
            position: relative;">

        <!-- Pseudo-element for the gradient border -->
        <div class="absolute inset-0 rounded-full pointer-events-none"
             style="border: 2px solid transparent;
                background: linear-gradient(180deg, #524D4D, rgba(105, 67, 68, 0.1)) border-box;
                mask-image: radial-gradient(white, black);
                border-radius: inherit;
                z-index: 0;">

            <!-- Inner layer to mask background -->
            <div class="absolute inset-0 rounded-full bg-gray-800 pointer-events-none"
                 style="border-radius: inherit;
                    z-index: -1;">

            </div>
        </div>

        <!-- Content inside -->
        <div class="flex justify-between z-10 items-center" @click="openModal">
            <Jazzicon :address="page.props.auth.user.wallet_address" :diameter="24" class="mr-2 flex justify-center items-center"/>
            <span>{{ formattedAddress }}</span>
        </div>
    </div>

</template>

<style scoped>

</style>
