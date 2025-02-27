<script setup>
import {ref, provide, reactive, onMounted} from 'vue';
import {Head, usePage} from '@inertiajs/vue3';
import RepScoreLayout from "@/Layouts/RepScoreLayout.vue";

const {props} = usePage();

/* const pr = defineProps({
    removeContainer: {
        type: Boolean
    },
}); */

import backgroundImage from '../../../assets/rep-score/afns-bg.webp';
import RoleCard from "@/Components/RoleCard.vue";

provide('backgroundImage', backgroundImage);


const cards = ref(props.cards)

import {router} from '@inertiajs/vue3'

const form = reactive({
    selectedCard: ''
})

function submit() {
    router.post('/select-role', form) // Adjust the route and field accordingly
}

onMounted(()=>{
    const selectRolesSliderEl = document.querySelector('#select-roles-slider-container');
    // swiper parameters
    const swiperParams = {
        slidesPerView: 1.3,
        breakpoints: {
            580: {
                slidesPerView: 1.3
            },
            640: {
                slidesPerView: 2.3,
            },
            1024: {
                slidesPerView: 4,
            },
        },
        // This could be used to have slider scroll as user scrolls down, and release when all slides end
        /* mousewheel: { enabled: true, releaseOnEdges: true }, */
    };

    Object.assign(selectRolesSliderEl, swiperParams);
    selectRolesSliderEl.initialize();
})
</script>

<template>
    <rep-score-layout :removeContainerPadding="true">
        <Head>
<!--            <title>Reputation Score</title>-->
        </Head>

        <div class="space-y-8 mt-12 pb-[200px] lg:pb-12" >
            <h2 class="text-4xl font-secondary px-6 lg:px-8">Select Your Preferred Role</h2>

            <p class="font-secondary px-6 lg:px-8">Choosing your role helps customize your experience,<br> ensuring you receive
                quests that are more relevant to your interests and skills.</p>

            <!-- role swiper -->
            <swiper-container init="false" class="mt-16 lg:px-3" id="select-roles-slider-container">
                <swiper-slide
                    v-for="(card, index) in cards"
                    :key="index"
                    class="px-3"
                >
                    <RoleCard :cardData="card" v-model="form.selectedCard"/>
                </swiper-slide>
            </swiper-container>

            <div class="flex justify-end px-6 lg:px-8">
                <button
                    @click="submit"
                    v-if="form.selectedCard"
                    :disabled="!form.selectedCard"
                    class="px-6 py-2 text-white bg-red-500 rounded-md shadow-md hover:bg-red-600 focus:outline-none focus:ring-0"
                    v-text="form.selectedCard ? 'Continue' : 'Skip'"
                >

                </button>
            </div>
        </div>
    </rep-score-layout>
</template>