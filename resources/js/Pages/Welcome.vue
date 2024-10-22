<script setup>
import {Head, Link} from '@inertiajs/vue3';
import Faucet from "@/Components/Faucet.vue";
import AppLayout from "@/Layouts/AppLayout.vue";
</script>

<template>
    <AppLayout>
    <Head title="Apex Fusion - Developer Portal"/>
    <div class="text-white ">
        <div class="hero h-[400px] text-center pt-40">
            <h1 class="font-bold font-brand text-primary text-6xl ">Welcome to apex fusion</h1>
            <p class="text-xl mt-4 ">The developer portal for Apex Fusion</p>
            <p class="text-xs mt-2">Build scalable dApps on a UTXO-based, EVM-compatible platform. Explore comprehensive docs, tools, APIs, and resources. Join the Apex Fusion developer community today.</p>
        </div>
        <div class=" my-10">


            <Faucet/>
        </div>
    </div>
    </AppLayout>
</template>
