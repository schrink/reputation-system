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
            <div class="flex items-center">
                <span class="text-[#A1B3A0] mr-2 flex items-center gap-x-1">
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 16 16" :color="getCategoryColors(selectedCategory.id).color">
                        <path d="M3.33333 14.6663C2.96667 14.6663 2.65278 14.5358 2.39167 14.2747C2.13056 14.0136 2 13.6997 2 13.333V3.99967C2 3.63301 2.13056 3.31912 2.39167 3.05801C2.65278 2.7969 2.96667 2.66634 3.33333 2.66634H4V1.33301H5.33333V2.66634H10.6667V1.33301H12V2.66634H12.6667C13.0333 2.66634 13.3472 2.7969 13.6083 3.05801C13.8694 3.31912 14 3.63301 14 3.99967V13.333C14 13.6997 13.8694 14.0136 13.6083 14.2747C13.3472 14.5358 13.0333 14.6663 12.6667 14.6663H3.33333ZM3.33333 13.333H12.6667V6.66634H3.33333V13.333ZM3.33333 5.33301H12.6667V3.99967H3.33333V5.33301ZM8 9.33301C7.81111 9.33301 7.65278 9.26912 7.525 9.14134C7.39722 9.01356 7.33333 8.85523 7.33333 8.66634C7.33333 8.47745 7.39722 8.31912 7.525 8.19134C7.65278 8.06356 7.81111 7.99967 8 7.99967C8.18889 7.99967 8.34722 8.06356 8.475 8.19134C8.60278 8.31912 8.66667 8.47745 8.66667 8.66634C8.66667 8.85523 8.60278 9.01356 8.475 9.14134C8.34722 9.26912 8.18889 9.33301 8 9.33301ZM5.33333 9.33301C5.14444 9.33301 4.98611 9.26912 4.85833 9.14134C4.73056 9.01356 4.66667 8.85523 4.66667 8.66634C4.66667 8.47745 4.73056 8.31912 4.85833 8.19134C4.98611 8.06356 5.14444 7.99967 5.33333 7.99967C5.52222 7.99967 5.68056 8.06356 5.80833 8.19134C5.93611 8.31912 6 8.47745 6 8.66634C6 8.85523 5.93611 9.01356 5.80833 9.14134C5.68056 9.26912 5.52222 9.33301 5.33333 9.33301ZM10.6667 9.33301C10.4778 9.33301 10.3194 9.26912 10.1917 9.14134C10.0639 9.01356 10 8.85523 10 8.66634C10 8.47745 10.0639 8.31912 10.1917 8.19134C10.3194 8.06356 10.4778 7.99967 10.6667 7.99967C10.8556 7.99967 11.0139 8.06356 11.1417 8.19134C11.2694 8.31912 11.3333 8.47745 11.3333 8.66634C11.3333 8.85523 11.2694 9.01356 11.1417 9.14134C11.0139 9.26912 10.8556 9.33301 10.6667 9.33301ZM8 11.9997C7.81111 11.9997 7.65278 11.9358 7.525 11.808C7.39722 11.6802 7.33333 11.5219 7.33333 11.333C7.33333 11.1441 7.39722 10.9858 7.525 10.858C7.65278 10.7302 7.81111 10.6663 8 10.6663C8.18889 10.6663 8.34722 10.7302 8.475 10.858C8.60278 10.9858 8.66667 11.1441 8.66667 11.333C8.66667 11.5219 8.60278 11.6802 8.475 11.808C8.34722 11.9358 8.18889 11.9997 8 11.9997ZM5.33333 11.9997C5.14444 11.9997 4.98611 11.9358 4.85833 11.808C4.73056 11.6802 4.66667 11.5219 4.66667 11.333C4.66667 11.1441 4.73056 10.9858 4.85833 10.858C4.98611 10.7302 5.14444 10.6663 5.33333 10.6663C5.52222 10.6663 5.68056 10.7302 5.80833 10.858C5.93611 10.9858 6 11.1441 6 11.333C6 11.5219 5.93611 11.6802 5.80833 11.808C5.68056 11.9358 5.52222 11.9997 5.33333 11.9997ZM10.6667 11.9997C10.4778 11.9997 10.3194 11.9358 10.1917 11.808C10.0639 11.6802 10 11.5219 10 11.333C10 11.1441 10.0639 10.9858 10.1917 10.858C10.3194 10.7302 10.4778 10.6663 10.6667 10.6663C10.8556 10.6663 11.0139 10.7302 11.1417 10.858C11.2694 10.9858 11.3333 11.1441 11.3333 11.333C11.3333 11.5219 11.2694 11.6802 11.1417 11.808C11.0139 11.9358 10.8556 11.9997 10.6667 11.9997Z" fill="currentColor"/>
                    </svg>
                    {{ new Date().getMonth() === selectedDate.month - 1 ?
                         'This month' 
                         : selectedDate.name 
                    }}:
                </span>
                <div v-if="!monthlyCategoryRank || !allTimeCategoryRank || !allTimeCategoryTotalUsers">
                    <span :class="['text-gray-400',{ 'animate-pulse': !rankLoaded }]">-/-</span>
                </div>
                <div v-else>
                    <span 
                        data-matomo-mask="true" 
                        :style="{ color: getCategoryColors(selectedCategory.id).color }"
                    >
                        #{{ monthlyCategoryRank || 0 }}
                    </span>
                </div>
            </div>
            <div class="flex items-center">
                <div class="flex items-center gap-x-1">
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 16 16" :color="getCategoryColors(selectedCategory.id).color">
                        <g clip-path="url(#clip0_3567_29703)">
                            <path d="M5.33329 16.6673L5.99996 12.0007H2.66663L8.66663 3.33398H9.99996L9.33329 8.66732H13.3333L6.66663 16.6673H5.33329Z" fill="currentColor"/>
                        </g>
                        <defs>
                            <clipPath id="clip0_3567_29703">
                            <rect width="16" height="16" fill="white"/>
                            </clipPath>
                        </defs>
                    </svg>
                <span class="text-[#A1B3A0] mr-2">All-time:</span>
                </div>
                <div v-if="!allTimeCategoryRank || !allTimeCategoryTotalUsers">
                    <span :class="['text-gray-400', { 'animate-pulse': !rankLoaded }]">-/-</span>
                </div>
                <div v-else>
                    <span 
                        data-matomo-mask="true" 
                        :style="{ color: getCategoryColors(selectedCategory.id).color }"
                    >
                        #{{ allTimeCategoryRank || 0 }}
                    </span>
                    <span class="text-[#A1B3A0]"> of {{ allTimeCategoryTotalUsers || 0 }}</span>
                </div>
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