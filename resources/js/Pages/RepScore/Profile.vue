<script setup>
import {Head} from '@inertiajs/vue3';
import RepScoreLayoutFullMenu from "@/Layouts/RepScoreLayoutFullMenu.vue";

import RepProfile from "@/Components/RepProfile.vue";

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
