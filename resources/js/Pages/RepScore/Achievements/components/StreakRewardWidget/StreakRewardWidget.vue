<script setup>
import { ref, computed } from 'vue';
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
    }
]

const steakDays = 5 // @todo from database

const completedDaysInARow = ref(Math.min(steakDays, 30)); // @todo see how this is calculated

// based on the completed days in a row, find the next streak milestone
const nextMilestone = computed(() => {
    if(completedDaysInARow.value >= milestones[milestones.length - 1].days_required) return milestones[milestones.length - 1];
    
    return milestones.find(milestone => completedDaysInARow.value < milestone.days_required);
});

// based on the next streak milestone index, calculate the days left to the next reward
const daysLeftToNextMilestone = computed(() => {
    if(completedDaysInARow.value >= milestones[milestones.length - 1].days_required) return 0;
    return nextMilestone.value.days_required - completedDaysInARow.value;
});
</script>

<template>
  <div class="col-span-2 grid grid-cols-12 gap-2 bg-zinc-800/30 rounded-lg border border-neutral-700 p-[24px]">
    <div class="col-span-7 flex flex-col justify-between">
        <div>
            <h2>Current Streak</h2>
        
            <!-- Conditional message if the last day of the last milestone is reached -->
            <p v-if="daysLeftToNextMilestone > 0" class="text-sm text-neutral-400">Only {{ daysLeftToNextMilestone }} more days to unlock the {{ nextMilestone.title }} reward!</p>
            <p v-else class="text-sm text-neutral-400">You have unlocked the {{ nextMilestone.title }} reward!</p>
        </div>

        <div>
            <div class="text-center justify-start text-white text-5xl font-semibold font-['Geist'] leading-9">{{ completedDaysInARow }}</div>
            <p class="text-sm text-neutral-400 text-center">Days in a row</p>
        </div>

        
        <ProgressCircles :completedDaysInARow="completedDaysInARow" />
        
    </div>
    <div class="col-span-5 flex flex-col gap-y-[10px]">
        <MilestoneCard
            v-for="milestone in milestones"
            :key="milestone.days_required"
            :milestone="milestone"
            :daysDone="completedDaysInARow"
        />
    </div>
  </div>
</template>



<style scoped>

</style>