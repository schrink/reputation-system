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
    <div class="w-full bg-[#1B1B1B] border-[#353535] border p-4 sm:p-6 lg:p-8">
        <div class="w-full mx-auto text-sm rounded-lg">
            <h2 class="text-white text-lg mb-4">Live Quest Activity</h2>
            <!-- Table Header -->
            <!-- tablea header only shown on screens above md: size -->
            <div class="hidden md:grid grid-cols-12 text-gray-400 text-xs py-2 border-b border-gray-700">
                <span class="col-span-1">#</span>
                <span class="col-span-3">Quest</span>
                <span class="col-span-4">User</span>
                <span class="col-span-4">Points</span>
            </div>

            <div v-for="(recentAction, index) in recentActions" :key="index" class="grid grid-cols-12 py-3 border-b border-gray-700 gap-y-2">
                <span class="text-white col-span-1 md:col-span-1 pr-3 pt-[5px] leading-1">0{{ index + 1 }}</span>
                <span class="text-white col-span-11 md:col-span-3 pr-3 pt-[5px] leading-1">
                    {{ recentAction.questName }}
                </span>
                <span class="text-[#F5841F] col-span-11 sm:col-span-6 col-start-2 md:col-span-4 md:col-start-auto" :style="{color: getCategoryColors(recentAction.preferredRole).color}">
                    <div class="flex items-center">
                        <Avatar :category-id="recentAction.preferredRole" :score="recentAction.totalScore" :size="30" class="mr-3"/>
                        <Link class="break-all pr-3 leading-none hover:underline" :href="`/profile/${recentAction.userAfns}`">{{ recentAction.userAfns }}.apex</Link>
                    </div>
                </span>
                <div class="col-span-11 col-start-2 sm:col-span-3 sm:col-start-auto md:col-span-4 text-white flex items-center space-y-2">
                    <span class="flex items-center mr-3" v-for="(point, idx) in recentAction.points"
                        :key="idx">
                        <Avatar :category-id="point.reputation_score_category_id" :score="recentAction.totalScore"
                                :size="30"
                                class="mr-2"/>
                        <div>
                            {{ point.points }}pt
                        </div>
                    </span>
                </div>
            </div>
        </div>
    </div>
</template>
