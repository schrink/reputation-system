<script setup>
import Avatar from '@/Components/RepScore/Avatar.vue';
import useCategoryColors from '@/Composables/useCategoryColors';
import {Link} from '@inertiajs/vue3';

const props = defineProps({
    recentActions: Array
});

const { getCategoryColors } = useCategoryColors();
</script>

<template>
    <div class="w-2/3 bg-[#1B1B1B] border-[#353535] border mr-10 p-8">
        <div class="w-full mx-auto text-sm rounded-lg">
            <h2 class="text-white text-lg mb-4">Recent Activities</h2>
            <!-- Table Header -->
            <div class="flex items-center text-gray-400 text-xs py-2 border-b border-gray-700">
                <span class="w-1/12">#</span>
                <span class="w-5/12">Quest</span>
                <span class="w-4/12">User</span>
                <span class="w-2/12">Points</span>
            </div>

            <div v-for="(recentAction, index) in recentActions" :key="index" class="flex items-center py-3 border-b border-gray-700">
                <span class="text-white w-1/12">0{{ index + 1 }}</span>
                <span class="text-white w-5/12">{{ recentAction.questName }}</span>
                <span class="text-[#F5841F] w-4/12 flex justify-start items-center" :style="{color: getCategoryColors(recentAction.preferredRole).color}">
                    <Avatar :category-id="recentAction.preferredRole" :score="recentAction.totalScore" :size="30" class="mr-3"/>
                    <Link :href="`/profile/${recentAction.userId}`">{{ recentAction.userAfns }}.apex</Link>
                </span>
                <span class="text-white w-2/12 flex items-center" v-for="(point, idx) in recentAction.points" :key="idx">
                    <Avatar :category-id="point.reputation_score_category_id" :score="recentAction.totalScore" :size="30" class="mr-2"/>
                    {{ point.points }}pt
                </span>
            </div>
        </div>
    </div>
</template>
