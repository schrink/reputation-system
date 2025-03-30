<script setup>
import {computed} from 'vue';
import Avatar from '@/Components/RepScore/Avatar.vue';
import ProgressBar from '@/Components/ProgressBar.vue';
import ProfileButton from "@/Components/RepButton.vue";
import RepQuestProgressChart from "@/Components/RepQuestProgressChart.vue";
import RepPrimaryButton from "@/Components/RepPrimaryButton.vue";
import RadarWidget from "@/Components/RepScore/Widgets/RadarWidget.vue";
import useDimension from '@/Composables/useDimension';

const {width} = useDimension();

const props = defineProps({
    user: Object,
    preferredCategory: Object,
    preferredCategoryScore: Number,
    level: Number,
    quests: Array,
    weeklyQuestsCompleted: Number,
    averageScore: Number,
    questsByDay: Array
});


</script>

<template>
    <!-- User Greeting Section -->
    <div class="grid grid-cols-12 gap-4 font-secondary mt-[65px] md:mt-[160px] lg:px-8">
        <div 
            class="col-span-12 lg:col-span-8 md:bg-[#1B1B1B] border-[#353535] md:border lg:mb-0 p-4 sm:p-6 relative welcome1 rounded-sm mx-0 md:mx-4 lg:mx-0" 
            :style="width >= 768 && {boxShadow: `0 -34px 54px -26px rgba(${preferredCategory.color_rgb}, 0.49)`}"
        >
            <h1 class="text-2xl relative z-10 w-full">Hi, {{preferredCategory.name}} {{ user.name }}!</h1>

            <p class="mt-6 text-xl max-w-[360px] z-10 relative mb-[48px]">
                <span v-if="weeklyQuestsCompleted === 0">Let's complete your first quest this week!</span>
                <span v-else>You have completed <span class="font-semibold" :style="{color: preferredCategory.color}">{{
                        weeklyQuestsCompleted
                    }} quests</span> this week!</span>
            </p>


            <div class="absolute right-0 bottom-0 z-0 w-[290px] md:w-[350px] lg:w-[422px]">
                <Avatar fetchpriority="high" :category-id="preferredCategory.id" :size="422" :score="preferredCategoryScore"/>
            </div>


            <div v-if="quests.length > 0" class="flex ml-[20px] items-center">
                <div
                    class="w-[66px] h-[66px] border border-[#1B1B1B] rounded-full bg-black ml-[-25px] flex justify-center items-center"
                    v-for="(quest, index) in quests.slice(0, 4)" :key="index">
                    <img :src="quest.badge?.image_urls['small']" alt="">
                </div>
                <div v-if="quests.length > 4" class="ml-4 text-xs">+ {{ quests.length - 4 }} more</div>
            </div>

            <div class="z-10 relative max-w-[300px] mt-[50px] text-base">
                <div class="flex justify-between mb-2">
                    <span>{{ preferredCategory.name }}</span>
                    <span class="">Level {{ level }}<span class="opacity-50">/5</span></span>
                </div>
                <ProgressBar :level="level" :maxLevel="5" :color="preferredCategory.color"/>
            </div>
        </div>

        <div class="col-span-12 lg:col-span-4 bg-[#1B1B1B] border-[#353535] border welcome2 rounded-sm mx-4 md:mx-4 lg:mx-0"
             :style="{ boxShadow: `0 -34px 54px -26px rgba(${preferredCategory.color_rgb}, 0.49)` }">
            <div class="flex items-start justify-between p-4 sm:p-6  text-white w-full">
                <div>
                    <p class="text-lg font-light">Total Score</p>
                    <p class="text-6xl font-bold">{{ averageScore.toFixed(1) }}</p>
                </div>
                <ProfileButton :color="preferredCategory.color" link="/profile">
                    Visit Profile
                </ProfileButton>
            </div>

            <!-- Quest Progress Chart -->
            <!-- <div class="p-4 sm:p-6">
                <RepQuestProgressChart v-if="weeklyQuestsCompleted" :chartData="questsByDay" :color="preferredCategory.color"/>
                
                <div v-else class="h-[200px] border border-[#353535] text-[#A4A4A4] flex justify-center items-center font-mono text-sm text-center">
                    <ProfileButton :color="preferredCategory.color" link="/quests">Start some quests</ProfileButton>
                </div>
            </div> -->

            <!-- Radar Widget -->
            <div class="p-4 sm:p-6">
                <RadarWidget />
            </div>
        </div>
    </div>
</template>
