<script setup>
import Avatar from '@/Components/RepScore/Avatar.vue';
import ProfileButton from "@/Components/RepButton.vue";
import { Link } from '@inertiajs/vue3';

const props = defineProps({
    uncompletedQuests: Array,
    preferredCategory: Object,
});

const claim = (stepIndex) => {
    emit('openModal', props.quest, stepIndex);
};
</script>

<template>
    <div class="w-2/3 mr-8">
        <div class="flex justify-between items-center mb-4">
            <h2 class="text-white text-lg">Quests</h2>
            <Link href="/quests" class="text-[#F5841F] text-sm">See All</Link>
        </div>
        <div class="flex space-x-10">
            <!-- First Quest Block with unique structure -->
            <div
                v-if="uncompletedQuests.length > 0"
                class="w-[45%] border border-[#353535] rounded-lg p-6"
                :style="{
                    background: `linear-gradient(to bottom, #1B1B1B, rgba(${preferredCategory.color_rgb}, 0.5))`
                }"
            >
                <div class="flex flex-col justify-center mb-8">
                    <img :src="uncompletedQuests[0].badge" alt="Badge Icon"
                         class="w-24 h-24 mr-4 bg-background rounded-full mb-8"/>
                    <h3 class="text-white text-2xl font-semibold">{{ uncompletedQuests[0].name }}</h3>
                </div>
                <div
                    class="flex items-center justify-between mb-8 p-3 rounded text-sm"
                    style="background: rgba(0, 0, 0, 0.4)"
                >
                    <div class="flex items-center">
                        <Avatar :category-id="uncompletedQuests[0].categoryId"
                                :size="30"
                                class="mr-2"/>
                        <p class="text-white">{{ uncompletedQuests[0].points }}pt</p>
                    </div>
                    <p class="text-white text-sm">{{ uncompletedQuests[0].canAccess ? 'UNLOCKED' : 'LOCKED' }}</p>
                </div>
                <div class="flex space-x-4 justify-center">
<!--                    <ProfileButton :color="preferredCategory.color" :link="`/quest/${uncompletedQuests[0].id}`">-->
<!--                        Details-->
<!--                    </ProfileButton>-->
                    <ProfileButton
                        v-if="uncompletedQuests[0].canAccess"
                        :color="preferredCategory.color"
                        :link="`/quests/${uncompletedQuests[0].id}`"
                    >
                        Start
                    </ProfileButton>
                </div>
            </div>

            <!-- Remaining Quests Block with standard structure -->
            <div class="w-[55%] flex flex-col space-y-4">
                <div
                    v-for="(quest, index) in uncompletedQuests.slice(1)"
                    :key="quest.id"
                    class="flex flex-col bg-[#1B1B1B] border border-[#353535] rounded-lg p-4 relative"
                >
                    <div class="flex justify-center absolute left-[-45px] top-[5px] h-full items-center">
                        <span class="text-white">
                            <!-- Include SVG here -->
                            <svg width="50" height="11" viewBox="0 0 50 11" fill="none" xmlns="http://www.w3.org/2000/svg">
                                <path d="M0 5.35693L50 5.35693" stroke="white" stroke-opacity="0.2" stroke-width="0.446429"/>
                                <path
                                    d="M20.9805 5.35721L12.9448 0.717792L12.9448 9.99664L20.9805 5.35721Z"
                                    fill="#F25041"
                                    fill-opacity="0.1"
                                />
                                <path
                                    d="M29.4648 5.35721L21.4291 0.717792L21.4291 9.99664L29.4648 5.35721Z"
                                    fill="white"
                                    fill-opacity="0.6"
                                />
                                <path d="M37.9453 5.35721L29.9096 0.717792L29.9096 9.99664L37.9453 5.35721Z" fill="white"/>
                            </svg>
                        </span>
                    </div>
                    <div class="flex justify-between mb-4">
                        <div class="w-10 h-10 flex items-center justify-center bg-[#353535] rounded-full mr-4">
                            <img :src="quest.badge" alt="Unlock" class="w-5 h-5"/>
                        </div>
                        <p class="text-[#A1B3A0] text-xs font-bold">{{ quest.canAccess ? 'UNLOCKED' : 'LOCKED' }}</p>
                    </div>
                    <div class="flex-1 space-y-2">
                        <p class="text-white">{{ quest.name }}</p>
                        <p class="text-[#A1B3A0] text-xs">{{ quest.points }}pts</p>
                    </div>

                    <div class="absolute right-[5px] bottom-[10px]">
                        <svg
                            width="24"
                            height="24"
                            viewBox="0 0 24 24"
                            fill="none"
                            xmlns="http://www.w3.org/2000/svg"
                        >
                            <path d="M12.6 12L8 7.4L9.4 6L15.4 12L9.4 18L8 16.6L12.6 12Z" fill="#5F6368"/>
                        </svg>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
