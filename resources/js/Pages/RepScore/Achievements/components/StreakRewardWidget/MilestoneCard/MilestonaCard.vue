<script setup>

const props = defineProps({
    milestone: {
        type: Object,
        required: true
    },
    daysDone: {
        type: Number,
        required: true
    }
});

</script>
<template>
    <div class="bg-zinc-800 rounded-lg border border-neutral-700 p-[12px]">
        <div class="flex justify-between items-center">
            <div class="bg-red-500/10 rounded border border-red-500 text-xs inline-block px-2 py-1 text-[#F25041]">{{ props.milestone.days_required }} days</div>
            <div class="text-[#F25041] text-sm">+{{ props.milestone.points }}</div>
        </div>

        <div class="flex justify-between items-center py-[8px]">
            <span>{{ props.milestone.title }}</span>
            <span>{{ Math.min(props.daysDone, props.milestone.days_required) }}/{{ props.milestone.days_required }}</span>
        </div>

        
        <div class="w-full h-2 bg-red-500/20 rounded">
            <div class="h-2 bg-red-500 rounded" :style="{ width: (Math.min(props.daysDone, props.milestone.days_required) / props.milestone.days_required) * 100 + '%' }"></div>
        </div>
        
    </div>
</template>