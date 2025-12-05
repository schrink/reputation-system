<script setup>
import {usePage} from '@inertiajs/vue3';
import useCategoryColors from '@/Composables/useCategoryColors';
import Avatar from '@/Components/RepScore/Avatar.vue';
import RepButton from "@/Components/RepButton.vue";
import { onMounted } from 'vue';


const page = usePage();
const props = defineProps({
    quests: Array,
    preferredGender: String,
});

const {getCategoryColors} = useCategoryColors();

onMounted(()=>{
    const questsSliderEl = document.querySelector('#quests-swiper-container');

    const swiperParams = {
        slidesPerView: 1.1,
        spaceBetween:20,
        breakpoints: {
            580: {
                slidesPerView: 1.2,
                spaceBetween:20
            },
            750: {
                slidesPerView: 2.2,
                spaceBetween:20
            },
            1024: {
                slidesPerView: 3,
                spaceBetween:20
            },
        },
        pagination:true,
        injectStyles:[`.swiper-pagination-bullet {background-color:rgb(79,78,78)}`]
    };
    Object.assign(questsSliderEl, swiperParams);
    questsSliderEl.initialize();
})
</script>

<template>
    <div class="w-full">
        <div class="flex justify-between items-center mb-4">
            <h2 class="text-white text-lg font-bold px-4 sm:px-6 lg:px-0">Quests</h2>
        </div>
        <!-- <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 w-full justify-between gap-4"> -->
        <swiper-container init="false" class="mt-6" id="quests-swiper-container">
            <swiper-slide v-for="(quest, index) in props.quests.slice(0, 3)" :key="index" class="first:pl-4 sm:first:pl-6 lg:first:pl-0 last:pr-4 sm:last:pr-6 lg:last:pr-0 mb-10" style="height: auto;">
                <div
                    class="w-full h-full border border-[#353535] rounded-sm p-6 flex flex-col justify-between"
                    :style="{
                background: `linear-gradient(to bottom, #1B1B1B, rgba(${getCategoryColors(quest.points[0].reputation_score_category_id).color_rgb}, 0.5))`,
            }"
                >
                    <div class="flex flex-col justify-center mb-8">
                        <div class="flex justify-between">
                            <img
                                :src="quest.badgeUrl"
                                alt="Badge Icon"
                                class="w-24 h-24 mr-4 bg-background rounded-full mb-8"
                            />
                            <div
                                class="text-sm space-x-4 flex"
                                :style="{ color: getCategoryColors(quest.preferredRole).color }"
                            >
                                #{{ (quest.questId > 0 && quest.questId < 10) ? `0${quest.questId}` : quest.questId }}
                            </div>
                        </div>
                        <h3 class="text-white text-2xl font-semibold min-h-14">{{ quest.questName }} </h3>
                    </div>
                    
                    <div>
                        <div
                            class="flex items-center justify-between mb-8 p-3 rounded text-sm"
                            style="background: rgba(0, 0, 0, 0.4)"
                        >
                            <div class="flex space-x-2">
                                <div
                                    class="flex items-center"
                                    v-for="(point, ind) in quest.points"
                                    :key="ind"
                                >
                                    <Avatar
                                        :category-id="point.reputation_score_category_id"
                                        :size="146"
                                        :override-size="30"
                                        class="mr-2"
                                        :preferred-gender="preferredGender"
                                    />
                                    <p class="text-white">{{ point.points }}pt</p>
                                </div>
                            </div>
                            <p class="text-white text-sm">
                                {{ quest.steps }} step<span v-if="quest.steps > 1"></span>
                            </p>
                        </div>

                        <div class="">
                            <RepButton :link="`/quests/${quest.questId}`" text="Start Quest" borderRadius="0.2rem" class="w-full" :color="getCategoryColors(quest.points[0].reputation_score_category_id).color"/>
                        </div>
                    </div>

                </div>
            </swiper-slide>
        </swiper-container>
        <!-- </div> -->
    </div>
</template>
