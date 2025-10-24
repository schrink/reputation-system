<script setup>
import { computed } from 'vue';
import CompletedCircle from './CompletedCircle.vue';
import IncompleteCircle from './IncompleteCircle.vue';

const props = defineProps({
    completedDaysInARow: { type: Number, required: true }
});

/** 
 * based on the completed days in a row, calculate the days offset
 * this is because we want to display max 7 circles (completed and uncompleted)
 * so if the completed days in a row is 10, we want to display 3 completed circles and 4 incomplete circles
 * so the days offset is 3
 * if the completed days in a row is 20, we want to display 7 completed circles and 7 incomplete circles
 * so the days offset is 7
 * if the completed days in a row is 30, we want to display 7 completed circles and 7 incomplete circles
 * so the days offset is 7
*/
const daysOffset = computed(() => {
    const daysComplete = props.completedDaysInARow;
    if(daysComplete < 7) return 0;
    if(daysComplete >= 7 && daysComplete < 14) return 7;
    if(daysComplete >= 14 && daysComplete < 21) return 14;
    if(daysComplete >= 21 && daysComplete < 28) return 21;
    if(daysComplete >= 28 && daysComplete <= 30) return 28;
    return 28;
});
</script>

<template>
    <div class="grid grid-cols-7 gap-2 max-w-[330px] mx-auto">
        <CompletedCircle v-for="i in props.completedDaysInARow - daysOffset" :key="'complete-' + i" />
        <IncompleteCircle v-for="i in (props.completedDaysInARow >= 28 ? 2 : 7) + daysOffset - props.completedDaysInARow" :key="'incomplete-' + i" />
    </div>
</template>
