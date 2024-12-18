<script setup>
import Avatar from '@/Components/RepScore/Avatar.vue';
import useCategoryColors from '@/Composables/useCategoryColors';
import {Link} from '@inertiajs/vue3';

const props = defineProps({
    recentActions: Array
});

const {getCategoryColors} = useCategoryColors();
</script>

<template>
    <div class="w-2/3 bg-[#1B1B1B] border-[#353535] border mr-10 p-8">
        <div class="w-full mx-auto text-sm rounded-lg">
            <h2 class="text-white text-lg mb-4">Live Quest Activity</h2>
            <!-- Table Header -->
            <div class="grid grid-cols-12 text-gray-400 text-xs py-2 border-b border-gray-700">
                <span class="col-span-1">#</span>
                <span class="col-span-4">Quest</span>
                <span class="col-span-3">User</span>
                <span class="col-span-4">Points</span>
            </div>

            <div v-for="(recentAction, index) in recentActions" :key="index"
                 class="grid grid-cols-12 py-3 border-b border-gray-700">
                <span class="text-white col-span-1">0{{ index + 1 }}</span>
                <span class="text-white col-span-4">{{ recentAction.questName }}</span>
                <span class="text-[#F5841F] col-span-3 flex items-center"
                      :style="{color: getCategoryColors(recentAction.preferredRole).color}">
            <Avatar :category-id="recentAction.preferredRole" :score="recentAction.totalScore" :size="30" class="mr-3"/>
            <Link :href="`/profile/${recentAction.userAfns}`">{{ recentAction.userAfns }}.apex</Link>
                </span>
                <div class="col-span-4 text-white flex items-center ">
                <span class="flex items-center mr-3" v-for="(point, idx) in recentAction.points"
                      :key="idx">
                    <Avatar :category-id="point.reputation_score_category_id" :score="recentAction.totalScore"
                            :size="30"
                            class="mr-2"/>
                    <div>{{ point.points }}pt</div>
                </span>
                    </div>
            </div>
        </div>
    </div>
</template>
