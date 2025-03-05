<script setup>
import {onMounted, provide, ref} from 'vue';
import {Head} from '@inertiajs/vue3';
import RepScoreLayoutFullMenu from "@/Layouts/RepScoreLayoutFullMenu.vue";

import backgroundImage from '../../../assets/rep-score/afns-bg.webp';
import RepProfile from "@/Components/RepProfile.vue";
provide('backgroundImage', backgroundImage);

defineProps({
    user: Object,
    scores: Object,
    profileData: Object,

});

</script>

<template>
    <rep-score-layout-full-menu :removeContainerPadding="true">
        <Head>
            <title>Reputation Score</title>
        </Head>

        <rep-profile :user="user" :scores="scores" :profileData="profileData"/>

    </rep-score-layout-full-menu>
</template>
