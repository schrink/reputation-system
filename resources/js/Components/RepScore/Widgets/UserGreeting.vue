<script setup>
import {computed} from 'vue';
import Avatar from '@/Components/RepScore/Avatar.vue';
import ProgressBar from '@/Components/ProgressBar.vue';
import ProfileButton from "@/Components/RepButton.vue";
import RepQuestProgressChart from "@/Components/RepQuestProgressChart.vue";
import RepPrimaryButton from "@/Components/RepPrimaryButton.vue";
import useDimension from '@/Composables/useDimension';
import { Link } from '@inertiajs/vue3';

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
            class="overflow-x-hidden sm:overflow-visible col-span-12 lg:col-span-8 md:bg-[#1B1B1B] border-[#353535] md:border lg:mb-0 p-4 sm:p-6 relative welcome1 rounded-sm mx-0 md:mx-4 lg:mx-0" 
            :style="width >= 768 && {boxShadow: `0 -34px 54px -26px rgba(${preferredCategory.color_rgb}, 0.49)`}"
        >
            
            <h1 class="max-w-full sm:max-w-[60%] lg:max-w-full text-2xl relative z-10 w-full">Hi, {{preferredCategory.name}} {{ user.name }}!</h1>

            <p class="max-w-[60%] sm:max-w-[360px] mt-6 text-xl z-10 relative mb-[48px]">
                <span v-if="weeklyQuestsCompleted === 0">Let's complete your first quest this week!</span>
                <span v-else>You have completed <span class="font-semibold" :style="{color: preferredCategory.color}">{{
                        weeklyQuestsCompleted
                    }} quests</span> this week!</span>
            </p>

            <div v-if="quests.length > 0" class="max-w-[60%] sm:max-w-full flex ml-[20px] items-center">
                <div
                    class="w-[66px] h-[66px] border border-[#1B1B1B] rounded-full bg-black ml-[-25px] flex justify-center items-center"
                    v-for="(quest, index) in quests.slice(0, 4)" :key="index">
                    <img :src="quest.badge?.image_urls['small']" alt="">
                </div>
                <div v-if="quests.length > 4" class="ml-4 text-xs">+ {{ quests.length - 4 }} more</div>
            </div>

            <div class="max-w-[60%] sm:max-w-[300px] z-10 relative mt-[50px] text-base">
                <div class="flex justify-between mb-2">
                    <span>{{ preferredCategory.name }}</span>
                    <span class="">Level {{ level }}<span class="opacity-50">/5</span></span>
                </div>
                <ProgressBar :level="level" :maxLevel="5" :color="preferredCategory.color"/>
            </div>
            

            <!-- Avatar image - shown on the right, always absolute -->
            <div class="absolute right-[-50px] sm:right-0 bottom-0 z-0 w-[210px] min-[460px]:w-[240px] sm:w-[290px] md:w-[350px] lg:w-[422px]">
                <Avatar fetchpriority="high" :category-id="preferredCategory.id" :size="422" :score="preferredCategoryScore"/>
            </div>
            
        </div>

        <div class="col-span-12 lg:col-span-4 bg-[#1B1B1B] border-[#353535] border welcome2 rounded-sm mx-4 md:mx-4 lg:mx-0"
             :style="{ boxShadow: `0 -34px 54px -26px rgba(${preferredCategory.color_rgb}, 0.49)` }">
            <div class="flex items-start justify-between p-4 sm:p-6  text-white w-full">
                <div>
                    <p class="text-lg font-light flex items-center space-x-2">
                        <span>
                            Total Score
                        </span>

                        <!-- tooltip url -->
                        <Link :href="route('rep.score-calculation')" class="text-[#5F6368] hover:text-opacity-70 transition duration-150 ease-in-out">
                            <svg width="20" height="20" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg">
                                <path d="M9 15H11V9H9V15ZM10 7C10.2833 7 10.5208 6.90417 10.7125 6.7125C10.9042 6.52083 11 6.28333 11 6C11 5.71667 10.9042 5.47917 10.7125 5.2875C10.5208 5.09583 10.2833 5 10 5C9.71667 5 9.47917 5.09583 9.2875 5.2875C9.09583 5.47917 9 5.71667 9 6C9 6.28333 9.09583 6.52083 9.2875 6.7125C9.47917 6.90417 9.71667 7 10 7ZM10 20C8.61667 20 7.31667 19.7375 6.1 19.2125C4.88333 18.6875 3.825 17.975 2.925 17.075C2.025 16.175 1.3125 15.1167 0.7875 13.9C0.2625 12.6833 0 11.3833 0 10C0 8.61667 0.2625 7.31667 0.7875 6.1C1.3125 4.88333 2.025 3.825 2.925 2.925C3.825 2.025 4.88333 1.3125 6.1 0.7875C7.31667 0.2625 8.61667 0 10 0C11.3833 0 12.6833 0.2625 13.9 0.7875C15.1167 1.3125 16.175 2.025 17.075 2.925C17.975 3.825 18.6875 4.88333 19.2125 6.1C19.7375 7.31667 20 8.61667 20 10C20 11.3833 19.7375 12.6833 19.2125 13.9C18.6875 15.1167 17.975 16.175 17.075 17.075C16.175 17.975 15.1167 18.6875 13.9 19.2125C12.6833 19.7375 11.3833 20 10 20ZM10 18C12.2333 18 14.125 17.225 15.675 15.675C17.225 14.125 18 12.2333 18 10C18 7.76667 17.225 5.875 15.675 4.325C14.125 2.775 12.2333 2 10 2C7.76667 2 5.875 2.775 4.325 4.325C2.775 5.875 2 7.76667 2 10C2 12.2333 2.775 14.125 4.325 15.675C5.875 17.225 7.76667 18 10 18Z" fill="currentColor"/>
                            </svg>
                        </Link>
                        
                    </p>
                    <p class="text-6xl font-bold">{{ averageScore.toFixed(1) }}</p>
                </div>
                <ProfileButton :color="preferredCategory.color" link="/profile">
                    Visit Profile
                </ProfileButton>
            </div>

            <!-- Quest Progress Chart -->
            <div class="p-4 sm:p-6">
                <RepQuestProgressChart v-if="weeklyQuestsCompleted" :chartData="questsByDay" :color="preferredCategory.color"/>
                
                <div v-else class="h-[200px] border border-[#353535] text-[#A4A4A4] flex justify-center items-center font-mono text-sm text-center">
                    <ProfileButton :color="preferredCategory.color" link="/quests">Start some quests</ProfileButton>
                </div>
            </div>
        </div>
    </div>
</template>
