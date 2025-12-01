<script setup>
import { computed } from 'vue';
import Avatar from '@/Components/RepScore/Avatar.vue';
import ProgressBar from '@/Components/ProgressBar.vue';
import useCategoryColors from '@/Composables/useCategoryColors';

const { getCategoryColors } = useCategoryColors();

const props = defineProps({
    preferredRole: {
        type: Number,
        required: true
    },
    preferredGender: {
        type: String,
        required: false,
        default: 'masculine'
    },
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

// Level calculation
const level = computed(() => {
    const score = props.scores[props.preferredRole] || 0;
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
        <div class="absolute bottom-0 z-0">
            <Avatar :size="240" :override-size="180" :category-id="preferredRole" :preferred-gender="preferredGender" :score="scores[preferredRole]" :background="false"/>
        </div>
        
        <div id="profile-section-stats" class="relative z-10 p-4 sm:p-6  flex justify-end">
            <div>
                <span class="text-[#A1B3A0] mr-2">Rank</span>
                <template v-if="isLoadingProfileData && (!profileData.userRank || !profileData.totalUsers)">
                    <span class="animate-pulse text-gray-400">#-/-</span>
                </template>
                <template v-else>
                    <span data-matomo-mask="true">#{{ profileData.userRank || 0 }}</span>
                    <span class="text-[#A1B3A0]">/{{ profileData.totalUsers || 0 }}</span>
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