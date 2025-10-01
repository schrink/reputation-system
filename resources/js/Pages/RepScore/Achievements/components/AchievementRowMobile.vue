<script setup>
import Avatar from '@/Components/RepScore/Avatar.vue';
import { formatDate } from '@/utils/formatTimestamp';
import { ref, defineProps } from 'vue';
import { Link } from '@inertiajs/vue3';

const isOpen = ref(false);

const props = defineProps({
    quest: {
        type: Object,
        required: true,
    },
});

const isPartnerQuest = props.quest.is_partner_quest;
const partnerName = isPartnerQuest ? props.quest.partner_data.partner_name : undefined; 

// if partner quest, show the partner_logo_image, otherwise default to the badge image
const imageSrc = isPartnerQuest ? 
    '/storage/'+ props.quest.partner_data.partner_logo_image
    :
    props.quest.badge ? props.quest.badge.image_urls.medium : '';

</script>
<template>
    <div class="border-b border-[#303030]">
        <div
            class="bg-[#1B1B1B] text-white cursor-pointer select-none relative px-6 py-6 flex items-center justify-between bg-color-transition"
            :class="isOpen && 'bg-[#262626]'"
            @click="isOpen = !isOpen"
        >
            <!-- Left: Badge, ID, Badge Type -->
            <div class="flex items-start sm:items-center">
                <img :src="imageSrc" alt="Badge Image" :class="[
                'w-[80px] h-[80px] mr-4',
                isPartnerQuest ? 'rounded-sm' : 'rounded-full'
                ]">
                <div class="flex flex-col justify-center">  
                    <span v-if="isPartnerQuest && partnerName" class="text-[#F25041]">{{ partnerName }}</span>
                    <span class="text-[20px] font-normal">#{{ quest.quest_id }}</span>
                    <span class="px-3 py-1 bg-[#313131] rounded-md text-[10px] mt-2 w-max uppercase">{{ quest.badge_type }}</span>
                </div>
            </div>
            <!-- Right: Chevron -->
            <div class="flex items-center justify-end space-x-2">
                <svg :class="['w-7 h-7 transition-transform', isOpen ? 'rotate-180' : '']" fill="none" stroke="#A1B3A0" stroke-width="3" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                </svg>
            </div>
        </div>
        <!-- Expanded details -->
        <transition name="fade">
            <div v-if="isOpen" class="bg-[#262626] p-6">
                <div class="mt-4">
                    <div v-for="(activityOverview, index) in quest.activities_overview" :key="'c'+index" class="mb-4 pb-4 last:pb-0 border-b border-[#313131] last:border-none">
                        <div class="flex items-center justify-between w-full mb-1">
                            <div class="flex items-center justify-start">
                                <span class="text-[13px] mr-2 text-[#A1B3A0]">Category points</span>
                                <Avatar :category-id="activityOverview.reputation_score_category_id" :size="24"/>
                                <span class="ml-1 text-[13px] mr-2">{{ activityOverview.reputation_score_category_name }}</span>
                            </div>
                            <div class="text-[13px] font-600">
                                <span class="text-[#A1B3A0] px-4 py-2 bg-[#313131] rounded-md">
                                    {{ activityOverview.points_per_activity }}
                                </span>
                            </div>
                        </div>
                        <div class="flex items-center justify-between w-full mb-1">
                            <div>
                                <span class="text-[13px] mr-2 text-[#A1B3A0]">Activity multiplier</span>
                                <span class="text-[13px] mr-2">{{ activityOverview.quest_activity_name }}</span>
                            </div>
                            <div class="text-[#A1B3A0] text-[13px] px-4 py-2 font-600">x {{ Number(activityOverview.weight) }}</div>
                        </div>
                        <div class="flex items-center justify-between w-full mb-1" v-if="activityOverview.times_completed > 1">
                            <span class="text-[13px] mr-2 text-[#A1B3A0]">Times completed</span>
                            <div class="text-[#A1B3A0] px-4 py-2 rounded-md text-[13px] font-600">{{ activityOverview.times_completed }}</div>
                        </div>
                        <div class="flex items-center justify-between w-full mb-1">
                            <span class="text-[13px] mr-2 text-[#A1B3A0]">Total Points</span>
                            <div class="text-[#A1B3A0] px-4 py-2 bg-[#313131] rounded-md text-[13px] font-600">{{ activityOverview.total_points }}</div>
                        </div>
                    </div>

                    <div class="flex items-center justify-between w-full mb-1">
                        <div>
                            <!-- if at least one achievement was completed twice -->
                            <span v-if="quest.activities_overview.some(item => item.times_completed > 1)">Last completed on</span>
                            <span v-else>Completed on</span>
                        </div>
                        <span class="px-4">{{ formatDate(quest.latest_activity_created_at) }}</span>
                    </div>
                </div>

                <Link :href="`/quests/${quest.quest_id}`" class="w-full block text-center mt-8 border border-[#F25041] text-white py-3 rounded-md text-lg hover:bg-[#F25041] transition-colors">See quest details</Link>
            </div>
        </transition>
    </div>
</template>

<style scoped>
.fade-enter-active, .fade-leave-active {
    transition: opacity 0.3s;
}

.fade-enter-from, .fade-leave-to {
    opacity: 0;
}

.bg-color-transition {
    transition: background-color 0.3s;
}
</style> 