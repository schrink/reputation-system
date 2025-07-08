<script setup ts>
import Avatar from '@/Components/RepScore/Avatar.vue';
import { formatDate } from '@/utils/formatTimestamp';
import { defineProps, computed } from 'vue';

const props = defineProps({
    quest: {
        type: Object,
        required: true,
    },
});

const isPartnerQuest = false; 
const partnerName = undefined; 
const imageSrc = props.quest.badge ? props.quest.badge.image_urls.medium : '';

</script>
<template>
    <div>
        <div class="grid grid-cols-12 items-center bg-[#1B1B1B] text-white">
            <!-- Badge ID -->
            <div class="col-span-2 flex items-center px-4 pl-0 py-[12px] border-r border-[#303030]">
                <!-- @todo handle badge image -->
                <a :href="`/quests/${quest.quest_id}`">
                    <img 
                        :src="imageSrc" 
                        :class="[
                            'w-[80px] h-[80px] mr-4',
                            isPartnerQuest ? 'rounded-sm' : 'rounded-full'
                        ]"  
                    >
                </a>
                <div class="flex flex-col">
                    <span v-if="isPartnerQuest && partnerName" class="text-[#F25041]">{{ partnerName }}</span>
                    <a :href="`/quests/${quest.quest_id}`">#{{ quest.quest_id }}</a>
                </div>
            </div>
            
            <!-- Badge Type -->
            <div class="col-span-2 px-4 h-full flex items-center border-r border-[#303030]">
                <span class="px-3 py-1 bg-[#313131] rounded-md text-[9px] uppercase">{{ quest.badge_type }}</span>
            </div>
            
            <!-- Category Points -->
            <div class="col-span-2 px-4 h-full flex flex-col justify-center border-r border-[#303030]">
                <div v-for="(activityOverview, index) in quest.activities_overview" :key="index + 'a'" class="flex justify-between items-center mb-1">
                    <div class="flex items-center">
                        <Avatar :categoryId="activityOverview.reputation_score_category_id" :size="24"/>
                        <span class="ml-1 text-[12px] mr-2">{{ activityOverview.reputation_score_category_name }}</span>
                    </div>
                    <div class="flex items-center justify-end space-x-1">
                        <span v-if="activityOverview.times_completed > 1" class="text-[#A1B3A0] text-[12px] font-600">
                            {{ activityOverview.times_completed }} x
                        </span>
                        <span class="text-[#A1B3A0] text-[12px] bg-[#313131] rounded-sm font-600 px-3 py-1">
                            {{ activityOverview.points_per_activity }}
                        </span>
                    </div>
                </div>
            </div>
            
            <!-- Activity Multiplier -->
            <div class="col-span-2 px-4 h-full flex flex-col justify-center border-r border-[#303030]">
                <div v-for="(activityOverview, index) in quest.activities_overview" :key="index + 'b'" class="flex justify-between items-center mb-1">
                    <span class="text-[12px]">{{ activityOverview.quest_activity_name }}</span>
                    <span class="text-[#A1B3A0] text-[12px] font-600 py-1">x {{ Number(activityOverview.weight).toFixed(2) }}</span>
                </div>
            </div>

            <!-- Completed On -->
            <div class="col-span-2 px-4 h-full flex items-center justify-center border-r border-[#303030] relative">
                <div class="text-[12px]">
                    <span>{{ formatDate(quest.latest_activity_created_at) }}</span>
                    <!-- only show additional text if some elements of the achievements (at least one) has been completed more than once -->
                    <div v-if="props.quest.activities_overview.some(item => item.times_completed > 1)" class="absolute left-0 bottom-[30px] text-[10px] text-center w-full">*most recent date</div>
                </div>
            </div>
            
            <!-- Total Points -->
            <div class="col-span-2 flex flex-col items-center justify-center space-y-1 px-4">
                <span 
                    v-for="(activityOverview, index) in quest.activities_overview" :key="index + 'c'"
                    class="text-[#A1B3A0] px-3 py-1 bg-[#313131] rounded-md text-[12px] mb-1"
                >
                    {{ activityOverview.total_points }} pt
                </span>
            </div>
        </div>
        <div class="w-full h-[10px] border-b border-[#303030] mb-[10px]"></div>
    </div>
</template>