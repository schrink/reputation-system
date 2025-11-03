<script setup>
import { computed } from 'vue';
import { usePage } from '@inertiajs/vue3';
import ProgressCircles from './ProgressCircles/ProgressCircles.vue';
import MilestoneCard from './MilestoneCard/MilestonaCard.vue';

const milestones = [
    {
        title: 'Weekly Warrior',
        days_required: 7,
        points: 200
    },
    {
        title: 'Fortnight Champion',
        days_required: 14,
        points: 500
    },
    {
        title: 'Monthly Master',
        days_required: 30,
        points: 1500
    },
    {
        title: 'Two Month Titan',
        days_required: 60,
        points: 3200
    },
    {
        title: 'Quarter Champion',
        days_required: 90,
        points: 4800
    },
    {
        title: 'Four Month Force',
        days_required: 120,
        points: 7100
    },
    {
        title: 'Five Month Fighter',
        days_required: 150,
        points: 9400
    },
    {
        title: 'Six Month Sage',
        days_required: 180,
        points: 11700
    },
    {
        title: 'Seven Month Sovereign',
        days_required: 210,
        points: 14000
    },
    {
        title: 'Yearly Legend',
        days_required: 365,
        points: 20000
    }
]

const page = usePage();
/* const rawCurrStreakDays = 179 // @todo get from database
const lastAwardedMilestoneDays = 7; // @todo get from database */

const rawCurrStreakDays = page.props.currentLoginStreak;
const lastAwardedMilestoneDays = page.props.lastMilestoneAwardedCount;

// Limit completed days to the maximum possible milestone days
const lastMilestoneDays = milestones[milestones.length - 1].days_required;
const currStreakDays = Math.min(rawCurrStreakDays, lastMilestoneDays)


// based on the completed days in a row, find the next streak milestone
const indexOfCurrMilestone = computed(() => {
    if(currStreakDays >= lastMilestoneDays){
        return milestones.length - 1;
    }
    return milestones.findIndex(milestone => currStreakDays < milestone.days_required);
});


const currMilestone = computed(() => {
    return milestones[indexOfCurrMilestone.value];
});


// based on the next streak milestone index, calculate the days left to the next reward
const daysLeftToCurrMilestone = computed(() => {
    if(currStreakDays >= lastMilestoneDays){
        return 0
    };
    return currMilestone.value.days_required - currStreakDays;
});


// always show 3 milestones
const milestonesToDisplay = computed(() => {
    // return milestones;
    if(indexOfCurrMilestone.value >= milestones.length - 3){
        return milestones.slice(milestones.length - 3, milestones.length);
    }
    return milestones.slice(indexOfCurrMilestone.value, indexOfCurrMilestone.value + 3);
});

</script>

<template>
  <div class="col-span-3 md:col-span-2 grid grid-cols-12 gap-2 bg-zinc-800/30 rounded-lg border border-neutral-700 p-[24px]">
    <div class="col-span-12 sm:col-span-7 flex flex-col justify-between">
        <div>
            <h2>Current Streak</h2>
        
            <!-- Conditional message if the last day of the last milestone is reached -->
            <p v-if="daysLeftToCurrMilestone > 0" class="text-sm text-neutral-400">Only {{ daysLeftToCurrMilestone }} more days to unlock the {{ currMilestone.title }} reward!</p>
            <p v-else class="text-sm text-neutral-400">You have unlocked the {{ currMilestone.title }} reward!</p>
        </div>

        <div>
            <div class="text-center justify-start text-white text-5xl font-semibold font-['Geist'] leading-9 relative mb-3">
                <span class="relative z-10">{{ currStreakDays }}</span>
                <img src="/fire-icon.svg" alt="Days in a row" class="w-30 absolute top-[-60px] left-[50%] translate-x-[-50%]">
            </div>
            <p class="text-sm text-neutral-400 text-center">Days in a row</p>
        </div>

        
        <ProgressCircles :streakDays="currStreakDays" :maxStreakDays="lastMilestoneDays" />
        
    </div>
    <div class="hidden sm:grid sm:col-span-5 flex flex-col gap-y-[10px]">
        <MilestoneCard
            v-for="milestone in milestonesToDisplay"
            :key="milestone.days_required"
            :milestone="milestone"
            :daysDone="currStreakDays"
            :lastAwardedMilestoneDays="lastAwardedMilestoneDays"
        />
    </div>
  </div>
</template>



<style scoped>

</style>