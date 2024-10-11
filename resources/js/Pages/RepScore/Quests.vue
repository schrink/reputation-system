<script setup>
import {onMounted, provide, ref} from 'vue';
import {Head, usePage} from '@inertiajs/vue3';
import RepScoreLayoutFullMenu from "@/Layouts/RepScoreLayoutFullMenu.vue";

import backgroundImage from '../../../assets/rep-score/afns-bg.webp';

provide('backgroundImage', backgroundImage);

const page = usePage();
const reputationScoreCategory = ref(page.props.reputationScoreCategory);

import RepQuestRow from "@/Components/RepQuestRow.vue";

const quests = ref(page.props.quests);

</script>

<template>
    <rep-score-layout-full-menu>
        <Head>
            <title>Reputation Score</title>
        </Head>
        <div class="flex justify-start items-end ml-1 mb-6">
            <h2 class="mt-[130px] text-xl font-semibold mr-2">All Quests:</h2>

            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5"
                 stroke="currentColor"
                 class="size-6 text-[#5F6368] hover:text-white cursor-pointer transition-all relative z-10">
                <path stroke-linecap="round" stroke-linejoin="round"
                      d="m11.25 11.25.041-.02a.75.75 0 0 1 1.063.852l-.708 2.836a.75.75 0 0 0 1.063.853l.041-.021M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9-3.75h.008v.008H12V8.25Z"/>
            </svg>
        </div>
        <div class="relative  rounded-sm "
             :style="{
          boxShadow: `0 -24px 54px -16px rgba(${reputationScoreCategory.color_rgb}, 0.49)`,
          borderColor: reputationScoreCategory.color,

        }"
        >


            <div v-for="(quest, index) in quests" :key="index">
                <RepQuestRow :quest="quest" :index="index"/>
            </div>

        </div>


    </rep-score-layout-full-menu>
</template>
