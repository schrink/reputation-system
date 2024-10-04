<script setup>
import {onMounted} from 'vue';
import {Head} from '@inertiajs/vue3';
import RepScoreLayout from "@/Layouts/RepScoreLayout.vue";

onMounted(() => {
    window.dispatchEvent(new CustomEvent('open-modal', {
        detail: {
            hasOverlay: false // Only controlling overlay here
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
            <h2 class="text-2xl font-bold">Custom Title from Afns.vue</h2>
            <p>Dynamic content inside the modal from Afns.vue page.</p>
        </template>
    </rep-score-layout>
</template>
