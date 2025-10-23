<script setup>
import { Head } from '@inertiajs/vue3';
import RepScoreLayoutFullMenu from "@/Layouts/RepScoreLayoutFullMenu.vue";

import RepScoreCalculation from "@/Components/RepScoreCalculation.vue";

defineProps({
    preferredRole: {
        type: [Number, String],
        required: false,
        default:1
    },
    backUrl: {
        type: String,
        required: false,
        default: route('rep.dashboard')
    }
});

</script>

<template>
    <rep-score-layout-full-menu :removeContainerPadding="true" :removeContainerMaxWidth="true">

        <Head>
            <title>Reputation Score</title>
        </Head>

        <rep-score-calculation :preferredRole="preferredRole" :backUrl="backUrl"/>

    </rep-score-layout-full-menu>
</template>
