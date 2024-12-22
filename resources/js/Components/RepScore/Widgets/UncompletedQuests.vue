<script setup>
import { usePage } from '@inertiajs/vue3';
import useCategoryColors from '@/Composables/useCategoryColors';
import Avatar from '@/Components/RepScore/Avatar.vue';
import RepButton from "@/Components/RepButton.vue";

const page = usePage();
const props = defineProps({
   quests: Array,
});

const {getCategoryColors} = useCategoryColors();
</script>

<template>
      <div class="mt-8 w-full">
            <div class="flex justify-between items-center mb-4">
                <h2 class="text-white text-lg font-bold">Quests</h2>
                <Link href="/quests" class="text-[#F5841F] text-sm" >See All</Link>
            </div>
            <div class="flex flex-col md:flex-row w-full space-y-5 md:space-y-0 md:space-x-4">
                <div
                    v-for="(quest, index) in props.quests.slice(0, 3)"
                    :key="index"
                    class="w-full md:w-1/3 border border-[#353535] rounded-lg p-6"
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
                            <div class="text-sm text-[#00B875] space-x-4 flex">
                                #{{ index + 1}}
                            </div>
                        </div>
                        <h3 class="text-white text-2xl font-semibold">{{ quest.questName }}</h3>
                    </div>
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
                                    :size="30"
                                    class="mr-2"
                                />
                                <p class="text-white">{{ point.points }}pt</p>
                            </div>
                        </div>
                        <p class="text-white text-sm">
                            {{ quest.steps }} step<span v-if="quest.steps > 1"></span>
                        </p>
                    </div>

                    <div>
                        <RepButton link="/quests" text="Start Quest" />
                    </div>
                </div>
            </div>
        </div>
</template>
