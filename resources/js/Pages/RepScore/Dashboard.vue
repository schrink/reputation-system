<script setup>
import {onMounted, provide, ref} from 'vue';
import {Head, usePage} from '@inertiajs/vue3';
import RepScoreLayoutFullMenu from "@/Layouts/RepScoreLayoutFullMenu.vue";

import backgroundImage from '../../../assets/rep-score/afns-bg.webp';

provide('backgroundImage', backgroundImage);

const page = usePage();

const user = ref(page.props.user);

</script>

<template>
     <rep-score-layout-full-menu>
        <Head>
            <title>Reputation Score</title>
        </Head>

         <div class="flex space-x-2 font-secondary">

             <div class="w-2/3 bg-[#1B1B1B] border-[#353535] border mr-10 p-8">
                 <h1 class="text-4xl">Hi, {{page.props.auth.user.afns}}.apex!</h1>

                 <p class="mt-6 text-xl max-w-[360px]">You have completed <span class="text-[#F25041] font-semibold">12 quests</span> this week!</p>
             </div>

                <div class="w-1/3 bg-[#1B1B1B] border-[#353535] border">
                    {{ user }}
                </div>

         </div>

    </rep-score-layout-full-menu>
</template>
