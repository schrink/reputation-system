<script setup>
import { computed, ref, onMounted } from 'vue';
import Avatar from '@/Components/RepScore/Avatar.vue';
import ProgressBar from '@/Components/ProgressBar.vue';
import useCategoryColors from '@/Composables/useCategoryColors';

const { getCategoryColors } = useCategoryColors();

const props = defineProps({
    scores: {
        type: Object,
        required: true
    },
    isLoadingProfileData: {
        type: Boolean,
        default: false
    },
    profileData: {
        type: Object,
        required: true
    },
    reputationScoreCategories: {
        type: Array,
        required: true
    }
});

const monthlyCategoryRank = ref(null)
const allTimeCategoryRank = ref(null)
const allTimeCategoryTotalUsers = ref(null)

const roleOptions = {
  citizen: { id: 1, name: 'citizen' },
  mason: { id: 2, name: 'mason' },
  sentinel: { id: 3, name: 'sentinel' },
  senator: { id: 4, name: 'senator' }
};

// @todo - change this when necessary
const selectedRole = roleOptions.citizen

// @todo - implement API call to fetch this data
onMounted(async () => {
    try {
        /* const response = await fetch('/me/rank-data');
        if (!response.ok) {
            throw new Error('Failed to fetch /me/rank-data');
        }
        const data = await response.json(); */

        // Example structure expected from the API:
        // {
        //    monthlyCategoryRank: ...,
        //    allTimeCategoryRank: ...,
        //    allTimeCategoryTotalUsers: ...
        // }
        
        const monthForMonthRank = 'september_2025' //@todo - use this as argument in api
        const categoryId = selectedRole.id //@todo - use this as argument in api

        monthlyCategoryRank.value = 1;
        allTimeCategoryRank.value = 13;
        allTimeCategoryTotalUsers.value = 10000;
    } catch (error) {
        // Optionally handle the error, e.g., log it
        console.error('Error fetching rank data:', error);
    }
});


const categoryName = selectedRole.name
const preferredRole = selectedRole.id

// Level calculation
const level = computed(() => {
    const score = props.scores[1] || 0;
    if (score < 3) return 1;
    if (score < 5) return 2;
    if (score < 7) return 3;
    if (score < 9) return 4;
    return 5;
});
</script>

<template>
    <!-- Rank Section -->
    <div class="relative bg-[#1b1b1b]  rounded-md w-full col-span-12 md:col-span-4 min-h-60">
        <div class="absolute bottom-0 right-0 z-0">
            <Avatar :size="240" :override-size="180" :category-id="preferredRole" :score="scores[preferredRole]" :background="false"/>
        </div>
        
        <div id="profile-section-stats" class="relative z-10 p-4 sm:p-6">
            Your <span class="capitalize">{{ categoryName }}</span> rank
            <div>
                <span class="text-[#A1B3A0] mr-2">This month:</span>
                <template v-if="isLoadingProfileData && (!monthlyCategoryRank || !allTimeCategoryRank || !allTimeCategoryTotalUsers)">
                    <span class="animate-pulse text-gray-400">#-/-</span>
                </template>
                <template v-else>
                    <span 
                        data-matomo-mask="true" 
                        :style="{ color: getCategoryColors(preferredRole).color }"
                    >
                        #{{ monthlyCategoryRank || 0 }}
                    </span>
                </template>
            </div>
            <div>
                <span class="text-[#A1B3A0] mr-2">All-time:</span>
                <template v-if="isLoadingProfileData && (!allTimeCategoryRank || !allTimeCategoryTotalUsers)">
                    <span class="animate-pulse text-gray-400">#-/-</span>
                </template>
                <template v-else>
                    <span 
                        data-matomo-mask="true" 
                        :style="{ color: getCategoryColors(preferredRole).color }"
                    >
                        #{{ allTimeCategoryRank || 0 }}
                    </span>
                    <span class="text-[#A1B3A0]"> of {{ allTimeCategoryTotalUsers || 0 }}</span>
                </template>
            </div>
        </div>
        
        <div class="z-10 relative bottom-0 mt-[80px] text-base p-4 sm:p-6 ">
            <div class="flex justify-between mb-2">
                <span>{{ reputationScoreCategories[preferredRole - 1].name }}</span>
                <span>Level {{ level }}<span class="opacity-50">/5</span></span>
            </div>
            <ProgressBar
            :level="level"
            :maxLevel="5"
            :color="getCategoryColors(preferredRole).color"
            />
        </div>
    </div>
</template>