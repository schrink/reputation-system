<template>
    <div>
        <div class="grid grid-cols-12 items-center bg-[#1B1B1B] text-white">
            <!-- Badge ID -->
            <div class="col-span-2 flex items-center px-4 pl-0 py-[12px] border-r border-[#303030]">
                <img :src="imageSrc" :class="[
                'w-[80px] h-[80px] mr-4',
                isPartnerQuest ? 'rounded-sm' : 'rounded-full'
                ]">
                <div class="flex flex-col">
                    <span v-if="props.isPartnerQuest && props.partnerName" class="text-[#F25041]">{{ props.partnerName }}</span>
                    <span>#{{ id }}</span>
                </div>
            </div>
            
            <!-- Badge Type -->
            <div class="col-span-2 px-4 h-full flex items-center border-r border-[#303030]">
                <span class="px-3 py-1 bg-[#313131] rounded-md text-[9px] uppercase">{{ badgeType }}</span>
            </div>
            
            <!-- Activity Points -->
            <div class="col-span-2 px-4 h-full flex flex-col justify-center border-r border-[#303030]">
                <div v-for="(activity, index) in activityPoints" :key="index" class="flex justify-between items-center mb-1">
                    <span class="text-[12px]">{{ activity.name }}</span>
                    <span class="text-[#A1B3A0] text-[12px] bg-[#313131] rounded-sm font-600 px-3 py-1">x{{ activity.multiplier }}</span>
                </div>
            </div>
            
            <!-- Category Points -->
            <div class="col-span-2 px-4 h-full flex flex-col justify-center border-r border-[#303030]">
                <div v-for="(category, index) in categoryPoints" :key="index" class="flex justify-between items-center mb-1">
                    <div class="flex items-center">
                        <img :src="category.image" alt="Category Image" class="w-6 h-6 rounded-full mr-2">
                        <span class="text-[12px] mr-2">{{ category.name }}</span>
                    </div>
                    <span class="text-[#A1B3A0] text-[12px] bg-[#313131] rounded-sm font-600 px-3 py-1">{{ category.points }}</span>
                </div>
            </div>
            
            <!-- Completed On -->
            <div class="col-span-2 px-4 h-full flex items-center justify-center border-r border-[#303030]">
                <span class="text-[12px]">{{ completedOn }}</span>
            </div>
            
            <!-- Total Points -->
            <div class="col-span-2 flex justify-center px-4">
                <span class="text-[#A1B3A0] px-3 py-1 bg-[#313131] rounded-md text-[12px]">{{ totalPoints }} pt</span>
            </div>
        </div>
        <div class="w-full h-[10px] border-b border-[#303030] mb-[10px]"></div>
    </div>
</template>

<script setup>
import { defineProps } from 'vue';

const props = defineProps({
    imageSrc: {
        type: String,
        required: true,
    },
    isPartnerQuest: {
        type: Boolean,
        default: false,
    },
    partnerName: {
        type: String,
        default: undefined,
    },
    id: {
        type: [String, Number],
        required: true,
    },
    badgeType: {
        type: String,
        required: true,
    },
    activityPoints: {
        type: Array,
        required: true,
        default: () => [],
    },
    categoryPoints: {
        type: Array,
        required: true,
        default: () => [],
    },
    completedOn: {
        type: String,
        required: true,
    },
    totalPoints: {
        type: [String, Number],
        required: true,
    },
});
</script>

<style scoped>
/* No additional scoped styles needed as Tailwind is used for styling */
</style> 