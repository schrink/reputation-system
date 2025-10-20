<script setup>
import { computed, ref, onMounted } from 'vue';
import Avatar from '@/Components/RepScore/Avatar.vue';
import ProgressBar from '@/Components/ProgressBar.vue';
import useCategoryColors from '@/Composables/useCategoryColors';

const { getCategoryColors } = useCategoryColors();

const props = defineProps({
    // User ID of the user whose profile is being viewed
    userId: {
        type: Number,
        required: true
    },
    // User ID of the authenticated user
    authUserId: {
        type: Number,
        required: true
    },
    // Scores of the user being viewed
    scores: {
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
const rankLoaded = ref(false)

const categoryOptions = {
  citizen: { id: 1, name: 'citizen' },
  mason: { id: 2, name: 'mason' },
  sentinel: { id: 3, name: 'sentinel' },
  senator: { id: 4, name: 'senator' },
};

const selectedDateOptions = {
  october: { month: 10, datePeriod: '2025-10', name: 'October' },
  november: { month: 11, datePeriod: '2025-11', name: 'November' },
  december: { month: 12, datePeriod: '2025-12', name: 'December' },
};

const selectedCategory = categoryOptions.citizen // @todo UPDATE THIS TO DIFFERENT CATEGORY WHEN NEEDED
const selectedDate = selectedDateOptions.october // @todo UPDATE THIS TO DIFFERENT MONTH WHEN NEEDED

onMounted(async () => {
    // API call to fetch rank data for this component
    try {
        const params = new URLSearchParams({
            userId: props.userId,
            datePeriod: selectedDate.datePeriod,
            categoryId: selectedCategory.id
        });
        const response = await fetch(`/api/rank-info?${params.toString()}`);
        if (!response.ok) {
            throw new Error('Failed to fetch /api/rank-info');
        }
        const data = await response.json();

        monthlyCategoryRank.value = data.monthly_category_rank;
        allTimeCategoryRank.value = data.all_time_category_rank;
        allTimeCategoryTotalUsers.value = data.all_time_category_total_users;
        rankLoaded.value = true;
    } catch (error) {
        console.error('Error fetching rank data:', error);
        rankLoaded.value = true;
    }
});

// Level calculation
const level = computed(() => {
    const score = props.scores[selectedCategory.id] || 0;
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
            <Avatar :size="240" :override-size="180" :category-id="selectedCategory.id" :score="scores[selectedCategory.id]" :background="false"/>
        </div>
        
        <div id="profile-section-stats" class="relative z-10 p-4 sm:p-6">
            <div>
                {{ props.authUserId === props.userId ? 'Your' : '' }}
                <span class="capitalize">{{ selectedCategory.name }}</span> 
                rank
            </div>
            <div>
                <span class="text-[#A1B3A0] mr-2">
                    {{ new Date().getMonth() === selectedDate.month - 1 ?
                         'This month' 
                         : selectedDate.name 
                    }}:
                </span>
                <template v-if="!monthlyCategoryRank || !allTimeCategoryRank || !allTimeCategoryTotalUsers">
                    <span :class="['text-gray-400',{ 'animate-pulse': !rankLoaded }]">-/-</span>
                </template>
                <template v-else>
                    <span 
                        data-matomo-mask="true" 
                        :style="{ color: getCategoryColors(selectedCategory.id).color }"
                    >
                        #{{ monthlyCategoryRank || 0 }}
                    </span>
                </template>
            </div>
            <div>
                <span class="text-[#A1B3A0] mr-2">All-time:</span>
                <template v-if="!allTimeCategoryRank || !allTimeCategoryTotalUsers">
                    <span :class="['text-gray-400', { 'animate-pulse': !rankLoaded }]">-/-</span>
                </template>
                <template v-else>
                    <span 
                        data-matomo-mask="true" 
                        :style="{ color: getCategoryColors(selectedCategory.id).color }"
                    >
                        #{{ allTimeCategoryRank || 0 }}
                    </span>
                    <span class="text-[#A1B3A0]"> of {{ allTimeCategoryTotalUsers || 0 }}</span>
                </template>
            </div>
        </div>
        
        <div class="z-10 relative bottom-0 mt-[80px] text-base p-4 sm:p-6 ">
            <div class="flex justify-between mb-2">
                <span class="capitalize">{{ selectedCategory.name }}</span>
                <span>Level {{ level }}<span class="opacity-50">/5</span></span>
            </div>
            <ProgressBar
            :level="level"
            :maxLevel="5"
            :color="getCategoryColors(selectedCategory.id).color"
            />
        </div>
    </div>
</template>