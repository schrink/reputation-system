<script setup ts>
import { formatDate } from '@/utils/formatTimestamp';
import { defineProps } from 'vue';

const props = defineProps({
    quest: {
        type: Object,
        required: true,
    },
});

const isPartnerQuest = false; 
const partnerName = undefined; 
// @todo handle badgeInfo and image 
const badgeType = 'todo - add this'
const imageSrc = ''


// const activitiesOverview = []
</script>
<template>
    <div>
        <div class="grid grid-cols-12 items-center bg-[#1B1B1B] text-white">
            <!-- Badge ID -->
            <div class="col-span-2 flex items-center px-4 pl-0 py-[12px] border-r border-[#303030]">
                <!-- @todo handle badge image -->
                <img :src="imageSrc" :class="[
                'w-[80px] h-[80px] mr-4',
                isPartnerQuest ? 'rounded-sm' : 'rounded-full'
                ]">
                <div class="flex flex-col">
                    <span v-if="isPartnerQuest && partnerName" class="text-[#F25041]">{{ partnerName }}</span>
                    <span>#{{ quest.quest_id }}</span>
                </div>
            </div>
            
            <!-- Badge Type -->
            <div class="col-span-2 px-4 h-full flex items-center border-r border-[#303030]">
                <!-- @todo handle badge type -->
                <span class="px-3 py-1 bg-[#313131] rounded-md text-[9px] uppercase">{{ badgeType }}</span>
            </div>
            
            <!-- Activity Points -->
            <div class="col-span-2 px-4 h-full flex flex-col justify-center border-r border-[#303030]">
                <div v-for="(activityOverview, index) in quest.activities_overview" :key="index" class="flex justify-between items-center mb-1">
                    <span class="text-[12px]">{{ activityOverview.quest_activity_name }}</span>
                    <span class="text-[#A1B3A0] text-[12px] bg-[#313131] rounded-sm font-600 px-3 py-1">x{{ Number(activityOverview.weight) }}</span>
                </div>
            </div>
            
            <!-- Category Points -->
            <div class="col-span-2 px-4 h-full flex flex-col justify-center border-r border-[#303030]">
                <div v-for="(activityOverview, index) in quest.activities_overview" :key="index" class="flex justify-between items-center mb-1">
                    <div class="flex items-center">
                        <img :src="''" alt="Category Image" class="w-6 h-6 rounded-full mr-2">
                        <span class="text-[12px] mr-2">{{ activityOverview.reputation_score_category_name }}</span>
                    </div>
                    <span class="text-[#A1B3A0] text-[12px] font-600">
                        {{ activityOverview.times_completed }} x
                    </span>
                    <span class="text-[#A1B3A0] text-[12px] bg-[#313131] rounded-sm font-600 px-3 py-1">
                        {{ activityOverview.points_per_activity }}
                    </span>
                </div>
            </div>
            
            <!-- Completed On -->
            <div class="col-span-2 px-4 h-full flex items-center justify-center border-r border-[#303030]">
                <span class="text-[12px]">{{ formatDate(quest.latest_activity_created_at) }}</span>
            </div>
            
            <!-- Total Points -->
            <div class="col-span-2 flex flex-col items-center justify-center space-y-1 px-4">
                <span 
                    v-for="(activityOverview, index) in quest.activities_overview" :key="index"
                    class="text-[#A1B3A0] px-3 py-1 bg-[#313131] rounded-md text-[12px] mb-1"
                >
                    {{ activityOverview.total_points }} pt
                </span>
            </div>
        </div>
        <div class="w-full h-[10px] border-b border-[#303030] mb-[10px]"></div>
    </div>
</template>