<script setup>
import {ref, provide, reactive} from 'vue';
import {Head, usePage} from '@inertiajs/vue3';
import RepScoreLayout from "@/Layouts/RepScoreLayout.vue";

const {props} = usePage();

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
</script>

<template>
    <rep-score-layout>
        <Head>
<!--            <title>Reputation Score</title>-->
        </Head>

        <div class="space-y-8 mt-12 pb-[200px] lg:pb-12" >
            <h2 class="text-4xl font-secondary">Select Your Preferred Role</h2>

            <p class="font-secondary">Choosing your role helps customize your experience,<br> ensuring you receive
                quests that are more relevant to your interests and skills.</p>

            <div class="grid grid-cols-4 justify-center gap-4">


                <RoleCard
                    v-for="(card, index) in cards"
                    :key="index"
                    :cardData="card"
                    v-model="form.selectedCard"
                    class="col-span-4 sm:col-span-2 lg:col-span-1"
                />
            </div>

            <div class="flex justify-end">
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
