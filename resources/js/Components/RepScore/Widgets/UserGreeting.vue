<script setup>
import Avatar from '@/Components/RepScore/Avatar.vue';
import ProgressBar from '@/Components/ProgressBar.vue';
import ProfileButton from "@/Components/RepButton.vue";
import RepQuestProgressChart from "@/Components/RepQuestProgressChart.vue";
import useDimension from '@/Composables/useDimension';
import { Link } from '@inertiajs/vue3';
// import useCategoryColors from '@/Composables/useCategoryColors';
// const {getCategoryColors} = useCategoryColors()

const { width } = useDimension();

const props = defineProps({
    user: Object,
    preferredCategory: Object,
    preferredGender: String,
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
            class="overflow-x-hidden sm:overflow-visible col-span-12 lg:col-span-8 md:bg-[#1B1B1B] border-[#353535] md:border lg:mb-0 p-4 sm:p-6 relative welcome1 rounded-md mx-0 md:mx-4 lg:mx-0" 
            :style="width >= 768 && {boxShadow: `0px -10px 20px -12px rgba(${preferredCategory.color_rgb}, 0.49)`}"
        >
            
            <h1 class="max-w-full sm:max-w-[60%] lg:max-w-full text-2xl relative z-10 w-full">Hi, {{preferredCategory.name}} <span data-matomo-mask="true">{{ user.name }}</span>!</h1>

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
                <Avatar 
                    fetchpriority="high" 
                    :category-id="preferredCategory.id" 
                    :preferred-gender="preferredGender" 
                    :size="424" 
                    :variant="'default'" 
                    :score="preferredCategoryScore"
                />
            </div>
            
        </div>

        <div class="col-span-12 lg:col-span-4 bg-[#1B1B1B] border-[#353535] border welcome2 rounded-md mx-4 md:mx-4 lg:mx-0">
            <div class="flex items-start justify-between p-4 sm:p-6  text-white w-full">
                <div>
                    <p class="text-lg font-light flex items-center space-x-2">
                        Total Score
                    </p>
                    <p class="text-6xl font-bold">{{ averageScore.toFixed(1) }}</p>
                </div>
                <Link :href="route('rep.score-calculation')" class="hover:opacity-80 flex gap-2 items-center"  :style="`color:${preferredCategory.color}`">
                    <span>
                        How it's calculated
                    </span>
                    <svg xmlns="http://www.w3.org/2000/svg" width="10" height="10" viewBox="0 0 10 10" fill="currentColor">
                        <path d="M5.50195 9.5L4.45195 8.4125L7.11445 5.75H0.251953V4.25H7.11445L4.45195 1.5875L5.50195 0.5L10.002 5L5.50195 9.5Z"/>
                    </svg>
                </Link>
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
