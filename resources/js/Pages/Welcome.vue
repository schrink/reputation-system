<script setup>
import {Head, Link} from '@inertiajs/vue3';
import Faucet from "@/Components/Faucet.vue";
</script>

<template>
    <Head title="Apex Fusion - Developer Portal"/>
    <div class="text-white ">
        <div class="hero h-[400px] text-center pt-40">
            <h1 class="text-4xl font-bold font-brand text-primary text-6xl ">Welcome to apex fusion</h1>
            <p class="text-xl mt-4 ">The developer portal for Apex Fusion</p>
        </div>
        <div class=" mt-10">


            <div class="mt-8 gap-x-6 flex justify-center">
                <Link href="/login" class="text-white bg-primary px-4 py-2 rounded-lg mt-4">Login</Link>
                <Link href="/register" class="text-white bg-primary px-4 py-2 rounded-lg mt-4">Register</Link>
            </div>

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
</template>
