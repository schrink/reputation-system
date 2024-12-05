<script setup>
import { Head } from '@inertiajs/vue3';
import RepScoreLayout from '@/Layouts/RepScoreLayout.vue';
import imageUrl from '../../../assets/rep-score/login.webp';

</script>
<template>
    <rep-score-layout title="">
        <Head>
            <title>Reputation Score</title>
        </Head>
        <div class="min-h-screen text-white flex items-center justify-center">
            <div class="flex justify-center items-center">
                <div class="w-1/2 flex justify-center image-container">
                    <img :src="imageUrl" alt="Cyberpunk Scene" class="object-cover"/>
                </div>
                <div class="w-1/2">
                    <h1 class="text-6xl text-left font-brand ml-[-4px]">Activity brings credibility</h1>
                    <p class="mt-8 mb-4 text-white font-secondary">Don't let yours go unnoticed.</p>
                    <!-- Account button (shows info if connected) -->
<!--                    <appkit-account-button />-->

                    <!-- Wallet connection button -->
                    <appkit-connect-button label="Connect Wallet"/>



                </div>
            </div>
        </div>
    </rep-score-layout>
</template>

<style scoped>
.image-container {
    position: relative;
}

.image-container::after {
    content: "";
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: linear-gradient(to right, transparent, rgb(22, 22, 22) 85%);
}


</style>
