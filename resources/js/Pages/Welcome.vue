<script setup>
import {Head, Link} from '@inertiajs/vue3';
import { computed } from 'vue';
import Faucet from "@/Components/Faucet.vue";
import AppLayout from "@/Layouts/AppLayout.vue";

const title = computed(() => {
    const isLocal = import.meta.env.VITE_APP_ENV === 'local';
    return isLocal ? '🧪 Apex Fusion - Developer Portal' : 'Apex Fusion - Developer Portal';
});
</script>

<template>
    <AppLayout>
    <Head :title="title"/>
    <div class="text-white ">
        <div class="hero h-[400px] text-center pt-40">
            <h1 class="font-bold font-brand text-primary text-6xl ">Welcome to apex fusion</h1>
            <p class="text-xl mt-4 ">Build scalable dApps on a UTXO-based, EVM-compatible platform. <br>Explore comprehensive docs, tools, APIs, and resources. Join the Apex Fusion developer community.</p>
        </div>
        <div class=" my-10">


            <Faucet/>
        </div>
    </div>
    </AppLayout>
</template>
