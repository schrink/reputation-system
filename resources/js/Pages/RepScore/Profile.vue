<script setup>
import {onMounted, provide, ref} from 'vue';
import {Head} from '@inertiajs/vue3';
import RepScoreLayoutFullMenu from "@/Layouts/RepScoreLayoutFullMenu.vue";

import backgroundImage from '../../../assets/rep-score/bg-lines.png';
import RepProfile from "@/Components/RepProfile.vue";
provide('backgroundImage', backgroundImage);

defineProps({
    pageData: Object,
});

</script>

<template>
    <rep-score-layout-full-menu :removeContainerPadding="true">
        <Head>
            <title>Reputation Score Profile</title>
        </Head>

        <rep-profile :pageData="pageData"/>

    </rep-score-layout-full-menu>
</template>
