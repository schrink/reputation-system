<script setup ts>
import Avatar from '@/Components/RepScore/Avatar.vue';
import { formatDate } from '@/utils/formatTimestamp';
import { defineProps } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';

const page = usePage()

const props = defineProps({
    quest: {
        type: Object,
        required: true,
    },
});

const repScoreCategories = page.props.repScoreCategories;

const getCategoryColor = (categoryId) => {
    return repScoreCategories[categoryId].color
}

const isPartnerQuest = props.quest.is_partner_quest;
const partnerName = isPartnerQuest ? props.quest.partner_data.partner_name : undefined; 
const partnerWebsite = isPartnerQuest ? props.quest.partner_data.partner_website : undefined; 

// if partner quest, show the partner_logo_image, otherwise default to the badge image
const imageSrc = isPartnerQuest ? 
    '/storage/'+ props.quest.partner_data.partner_logo_image
    :
    props.quest.badge ? props.quest.badge.image_urls.medium : '';

</script>
<template>
    <div>
        <div class="grid grid-cols-12 items-center bg-[#1B1B1B] text-white">
            <!-- Quest ID -->
            <div class="col-span-2 flex items-center px-3 py-[12px] border-r border-[#303030]">
                <Link :href="`/quests/${quest.quest_id}`">
                    <img 
                        :src="imageSrc" 
                        :class="[
                            'object-contain overflow-hidden',
                            isPartnerQuest ? 'rounded-sm' : 'rounded-full'
                        ]"  
                        style="width: 80px;height: 80px;"
                    >
                </Link>
                <div class="flex flex-1 flex-col pl-2">
                    <span class="text-[#F25041]">{{ partnerName }}</span>
                    <!-- <template v-if="isPartnerQuest && partnerName">
                        <a v-if="partnerWebsite" :href="partnerWebsite" target="_blank" class="text-[#F25041] hover:text-[#ed7468]">{{ partnerName }}</a>
                        <span v-else class="text-[#F25041]">{{ partnerName }}</span>
                    </template> -->
                    <Link :href="`/quests/${quest.quest_id}`">#{{ quest.quest_id }}</Link>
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
                        <span class="text-[#A1B3A0] text-[12px] bg-[#313131] rounded-sm font-600 pl-2 pr-3 py-1" :style="`color:${getCategoryColor(activityOverview.reputation_score_category_id - 1)}`">
                            + {{ +activityOverview.points_per_activity }}
                        </span>
                        <span v-if="activityOverview.times_completed > 1" class="text-[#A1B3A0] text-[12px] font-600" :style="`color:${getCategoryColor(activityOverview.reputation_score_category_id - 1)}`">
                            x {{ activityOverview.times_completed }}
                        </span>
                    </div>
                </div>
            </div>
            
            <!-- Activity Multiplier -->
            <div class="col-span-2 px-4 h-full flex flex-col justify-center border-r border-[#303030]">
                <div v-for="(activityOverview, index) in quest.activities_overview" :key="index + 'b'" class="flex justify-between items-center mb-1">
                    <span class="text-[12px]">{{ activityOverview.quest_activity_name }}</span>
                    <span class="text-[#A1B3A0] text-[12px] font-600 py-1" :style="`color:${getCategoryColor(activityOverview.reputation_score_category_id - 1)}`">
                        x {{ Number(activityOverview.weight) }}
                    </span>
                </div>
            </div>

            <!-- Completed On -->
            <div class="col-span-2 px-4 h-full flex items-center justify-center border-r border-[#303030] relative">
                <div class="text-[12px]">
                    <div v-if="props.quest.activities_overview.some(item => item.times_completed > 1)" class="text-center mb-2">Most recent</div>
                    <span>{{ formatDate(quest.latest_activity_created_at) }}</span>
                </div>
            </div>
            
            <!-- Total Points -->
            <div class="col-span-2 flex flex-col items-center justify-center space-y-1 px-4">
                <span 
                    v-for="(activityOverview, index) in quest.activities_overview" :key="index + 'c'"
                    class="text-white px-3 py-1 bg-[#313131] rounded-md text-[12px] mb-1"
                >
                    {{ activityOverview.total_points }} pt
                </span>
            </div>
        </div>
        <div class="w-full h-[10px] border-b border-[#303030] mb-[10px]"></div>
    </div>
</template>