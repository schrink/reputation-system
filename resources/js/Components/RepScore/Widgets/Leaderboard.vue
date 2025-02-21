<script setup>
import Avatar from '@/Components/RepScore/Avatar.vue';
import useCategoryColors from '@/Composables/useCategoryColors';
import {Link} from '@inertiajs/vue3';

const props = defineProps({
    topUsers: Array
});

const { getCategoryColors } = useCategoryColors();
</script>

<template>
    <div class="lg:w-1/3 p-4 sm:p-6 lg:p-8">
        <div class="flex items-center">
            <!-- SVG Icon -->
            <!-- <svg width="24" height="24" viewBox="0 0 24 24" fill="none">
                
            </svg> -->
            <h2 class="ml-2 text-xl">Leaderboard</h2>
        </div>

        <div class="w-full lg:max-w-md mx-auto p-4 pl-0 text-sm">
            <!-- Leaderboard Items -->
            <div v-for="(topUser, index) in topUsers" :key="topUser.id" class="flex items-center py-2 border-b border-gray-700">
                <span class="text-white text-sm w-8">0{{ index + 1 }}</span>
                <Avatar :category-id="topUser.categoryId" :score="topUser.totalScore" :size="30" class="mr-3"/>
                <span class="flex-1" :style="{color: getCategoryColors(topUser.categoryId).color}"><Link :href="`/profile/${topUser.afns}`">{{ topUser.afns }}.apex</Link></span>
                <span class="text-white text-sm">{{ topUser.totalScore.toFixed(1) }}</span>
            </div>
        </div>
    </div>
</template>
