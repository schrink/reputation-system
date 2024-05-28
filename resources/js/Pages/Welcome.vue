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
        </div>
        <div class=" mt-10">


            <Faucet/>
        </div>
    </div>
    <div class="flex text-sm justify-between mx-10 mt-20">
        <div class="justify-between flex gap-x-3 ">
            <div>Privacy policy</div>
            <div> Terms of service</div>
        </div>
        <div>2024 Apex Fusion. All rights reserved.</div>
    </div>
    </AppLayout>
</template>
