<script setup>
import {onMounted, provide} from 'vue';
import {Head} from '@inertiajs/vue3';
import RepScoreLayout from "@/Layouts/RepScoreLayout.vue";
import AfnsInput from "@/Components/AfnsInput.vue";

import backgroundImage from '../../../assets/rep-score/afns-bg.webp';
provide('backgroundImage', backgroundImage);

onMounted(() => {
    window.dispatchEvent(new CustomEvent('open-modal', {
        detail: {
            hasOverlay: false,
            hasClose: false,
        },
    }));
});



</script>

<template>
    <rep-score-layout title="Reputation Score">
        <Head>
            <title>Reputation Score</title>
        </Head>

        <!-- Modal content defined here -->
        <template v-slot:modal-content>
            <h2 class="text-3xl font-secondary">Create your<br>
Apex domain</h2>
            <p class="text-sm text-gray-300 mt-4 max-w-[700px]">
                Your Apex domain is your unique identity on the Apex Fusion Ecosystem.
                It will be used to identify you and your reputation score.
                You can also use it for receiving tokens and other assets instead of your wallet address.
                It can't be changed once set, so choose wisely.
            </p>
            <AfnsInput class="mt-8"/>
        </template>
    </rep-score-layout>
</template>
