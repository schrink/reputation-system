<script setup>
import Avatar from '@/Components/RepScore/Avatar.vue';
import useCategoryColors from '@/Composables/useCategoryColors';
import {Link} from '@inertiajs/vue3';
import useDimension from '@/Composables/useDimension';

const {width} = useDimension();

const props = defineProps({
    recentActions: Array
});

const {getCategoryColors} = useCategoryColors();

</script>

<template>
    <div class="w-full bg-[#1B1B1B] border-[#353535] rounded-md border p-4 sm:p-6">
        <div class="w-full mx-auto text-sm">
            <h2 class="text-white text-lg mb-4">Live Quest Activity</h2>

            <div v-for="(recentAction, index) in recentActions" :key="index" class="grid grid-cols-12 py-3 border-b border-gray-700 gap-y-3 md:gap-y-2">
                <!-- <span class="text-white col-span-1 md:col-span-1 pr-3 flex items-center">0{{ index + 1 }}</span> -->
                <span class="text-white col-span-12 md:col-span-3 pr-3">
                    <div class="flex items-center"  :style="{color: getCategoryColors(recentAction.preferredRole).color}">
                        <Avatar :category-id="recentAction.preferredRole" :preferred-gender="recentAction.preferredGender" :score="recentAction.totalScore" :size="146" :override-size="30" class="mr-3 hidden md:block"/>
                        <Link class="break-all pr-3 leading-none underline sm:no-underline hover:underline" :href="`/profile/${recentAction.userAfns}`">{{ recentAction.userAfns }}{{ '.apex' }}</Link>
                    </div>
                </span>
                <span class="col-span-12 md:col-span-5 flex items-center pr-3">
                    {{ recentAction.questName }}
                </span>
                <div class="col-span-12 md:col-span-4 text-white flex items-start">
                    <span class="flex items-center mr-3" v-for="(point, idx) in recentAction.points"
                        :key="idx">
                        <Avatar :category-id="point.reputation_score_category_id" :score="recentAction.totalScore"
                                :size="width < 768 ? 20: 30"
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
