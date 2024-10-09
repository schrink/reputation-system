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
Apex username</h2>
            <AfnsInput class="mt-8"/>
        </template>
    </rep-score-layout>
</template>
