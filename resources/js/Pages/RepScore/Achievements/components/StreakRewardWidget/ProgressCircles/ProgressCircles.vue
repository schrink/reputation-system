<script setup>
import { computed } from 'vue';
import CompletedCircle from './CompletedCircle.vue';
import IncompleteCircle from './IncompleteCircle.vue';

const props = defineProps({
    streakDays: { type: Number, required: true },
    maxStreakDays: { type: Number, required: true }
});

const completedDaysToShow = computed(() => {
    return Math.min(props.streakDays, props.maxStreakDays) % 7;
});

const incompleteDaysToShow = computed(() => {
    if(props.maxStreakDays === props.streakDays){
        return 0;
    }

    if(props.maxStreakDays - props.streakDays < 2){
        return 1;
    }
    
    return 7 - completedDaysToShow.value;
});

</script>

<template>
    <div class="grid grid-cols-7 gap-2 max-w-[330px] mx-auto">
        <CompletedCircle v-for="i in completedDaysToShow" :key="'complete-' + i" />
        <IncompleteCircle v-for="i in incompleteDaysToShow" :key="'incomplete-' + i" />
    </div>
</template>
