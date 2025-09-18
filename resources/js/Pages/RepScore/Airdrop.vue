<script setup>
import { Head } from '@inertiajs/vue3';
import RepScoreLayoutFullMenu from "@/Layouts/RepScoreLayoutFullMenu.vue";
import AirdropContent from "@/Components/RepScore/Airdrop/AirdropContent.vue";

defineProps({
    backUrl: {
        type: String,
        required: false,
        default: route('rep.dashboard')
    },
});

</script>

<template>
    <!-- <rep-score-layout-full-menu style="background-color: #000;" :removeContainerPadding="true" :removeContainerMaxWidth="true"> -->
    <div style="background-color: #000;">
        <Head>
            <title>Reputation Score</title>
        </Head>

        <airdrop-content :backUrl="backUrl"/>
    </div>
    <!-- </rep-score-layout-full-menu> -->
</template>
