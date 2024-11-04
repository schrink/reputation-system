<script setup>
import {ref, provide, computed} from 'vue';
import {Head, usePage} from '@inertiajs/vue3';
import RepScoreLayoutFullMenu from "@/Layouts/RepScoreLayoutFullMenu.vue";

import backgroundImage from '../../../assets/rep-score/afns-bg.webp';

provide('backgroundImage', backgroundImage);

import useCategoryColors from '@/Composables/useCategoryColors';
const { getCategoryColors } = useCategoryColors();

const page = usePage();
const reputationScoreCategory = computed(() => page.props.repScoreCategories[page.props.auth.user.profile['preferredRole'] -1 ]);


// Array of data to populate the rows
const rows = ref([
    {rank: 1, username: 'john.apex', score: 9.8, role: 'Citizen'},
    {rank: 2, username: 'jane.apex', score: 9.5, role: 'Sentinel'},
    {rank: 3, username: 'alice.apex', score: 9.2, role: 'Mason'},
    {rank: 4, username: 'bob.apex', score: 8.9, role: 'Senator'},
    {rank: 5, username: 'charlie.apex', score: 8.7, role: 'Citizen'},
    {rank: 6, username: 'dave.apex', score: 8.5, role: 'Sentinel'},
    {rank: 7, username: 'eve.apex', score: 8.3, role: 'Mason'},
    {rank: 8, username: 'frank.apex', score: 8.1, role: 'Senator'},
    {rank: 9, username: 'grace.apex', score: 7.9, role: 'Citizen'},
    {rank: 10, username: 'heidi.apex', score: 7.7, role: 'Sentinel'},
]);


</script>

<template>
    <rep-score-layout-full-menu>
        <Head>
            <title>Reputation Score</title>
        </Head>
        <div class="flex justify-start items-end ml-1 mb-6">
            <h2 class="mt-[130px] text-xl font-semibold mr-2">Leaderboard:</h2>
            <!-- Info Icon -->
            <svg
                xmlns="http://www.w3.org/2000/svg"
                fill="none"
                viewBox="0 0 24 24"
                stroke-width="1.5"
                stroke="currentColor"
                class="size-6 text-[#5F6368] hover:text-white cursor-pointer transition-all relative z-10"
            >
                <path
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    d="m11.25 11.25.041-.02a.75.75 0 0 1 1.063.852l-.708 2.836a.75.75 0 0 0 1.063.853l.041-.021M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9-3.75h.008v.008H12V8.25Z"
                />
            </svg>
        </div>

        <div
            class="relative rounded-lg overflow-hidden pb-12"
            :style="{
        boxShadow: `0 -24px 54px -16px rgba(${reputationScoreCategory.color_rgb}, 0.49)`,
        borderColor: reputationScoreCategory.color,
      }"
        >
            <!-- Header Row -->
            <div
                class="grid grid-cols-7 pt-3 pb-1 text-xs uppercase font-medium text-white bg-[rgba(27,27,27,0.2)] font-mono"
                style="grid-template-columns: 70px 2fr repeat(5, 1fr);"
            >
                <div class="px-6 py-3">#</div>
                <div class="px-6 py-3 ml-12">Username</div>
                <div class="px-6 py-3">Role</div>
                <div class="px-6 py-3">Score</div>
                <div class="px-6 py-3"></div>
                <div class="px-6 py-3"></div>
                <div class="px-6 py-3"></div>
            </div>

            <!-- Data Rows -->
            <div v-for="(row, index) in rows" :key="row.rank">
                <div
                    class="grid grid-cols-7 items-center text-white my-1 font-mono border border-[#524D4D] bg-[#1B1B1B] rounded-md"
                    style="grid-template-columns: 70px 2fr repeat(5, 1fr);"
                >
                    <!-- Rank -->
                    <div class="px-6 py-4">{{ row.rank }}</div>

                    <!-- Username -->
                    <div class="px-6 py-4 flex items-center">
                        <img
                            src="../../../assets/rep-score/sample-profile.png"
                            alt="Profile Picture"
                            class="w-8 h-8 rounded-full"
                        />
                        <span class="ml-4">{{ row.username }}</span>
                    </div>

                    <!-- Role -->
                    <div class="px-6 py-4">{{ row.role }}</div>

                     <!-- Score -->
                    <div class="px-6 py-4">{{ row.score.toFixed(1) }}</div>

                    <!-- Twitter and Discord Icons -->
                    <div class="px-6 py-4 flex space-x-2">
                        <a
                            href="#"
                            class="w-8 h-8 flex items-center justify-center bg-gray-700 rounded-full hover:bg-gray-600"
                        >
                            <!-- Twitter Icon -->
                            <svg xmlns="http://www.w3.org/2000/svg" width="32" height="32" viewBox="0 0 32 32"
                                 fill="none">
                                <circle cx="16" cy="16" r="15.6141" fill="#222222" stroke="url(#paint0_linear_72_7572)"
                                        stroke-width="0.771739"/>
                                <path fill-rule="evenodd" clip-rule="evenodd"
                                      d="M13.4935 10.1619H9.22266L14.2864 16.8155L9.54659 22.3972H11.7365L15.3215 18.1756L18.5047 22.3584H22.7756L17.5647 15.5113L17.5739 15.5231L22.0606 10.2396H19.8706L16.5387 14.1632L13.4935 10.1619ZM11.5801 11.3271H12.9097L20.4181 21.193H19.0886L11.5801 11.3271Z"
                                      fill="white"/>
                                <defs>
                                    <linearGradient id="paint0_linear_72_7572" x1="16" y1="0" x2="16" y2="32"
                                                    gradientUnits="userSpaceOnUse">
                                        <stop stop-color="#524D4D"/>
                                        <stop offset="1" stop-color="#694344" stop-opacity="0.2"/>
                                    </linearGradient>
                                </defs>
                            </svg>
                        </a>
                        <a
                            href="#"
                            class="w-8 h-8 flex items-center justify-center bg-gray-700 rounded-full hover:bg-gray-600"
                        >
                            <!-- Discord Icon -->
                            <svg xmlns="http://www.w3.org/2000/svg" width="33" height="32" viewBox="0 0 33 32"
                                 fill="none">
                                <circle cx="16.1289" cy="16" r="15.6141" fill="#222222"
                                        stroke="url(#paint0_linear_72_7575)" stroke-width="0.771739"/>
                                <path
                                    d="M21.68 10.8162C20.6444 10.3317 19.5372 9.97955 18.3796 9.77905C18.2375 10.0361 18.0714 10.3818 17.9569 10.6568C16.7263 10.4717 15.5071 10.4717 14.2992 10.6568C14.1847 10.3818 14.0149 10.0361 13.8714 9.77905C12.7126 9.97955 11.6041 10.333 10.5686 10.8187C8.47994 13.9749 7.91374 17.0528 8.19684 20.0869C9.58214 21.1214 10.9247 21.7499 12.2445 22.1611C12.5704 21.7126 12.8611 21.2358 13.1115 20.7333C12.6346 20.5521 12.1779 20.3285 11.7463 20.0689C11.8608 19.9841 11.9728 19.8954 12.081 19.8042C14.7132 21.0353 17.5731 21.0353 20.1739 19.8042C20.2833 19.8954 20.3953 19.9841 20.5086 20.0689C20.0757 20.3298 19.6177 20.5534 19.1409 20.7346C19.3913 21.2358 19.6807 21.7139 20.0078 22.1624C21.3289 21.7511 22.6727 21.1227 24.058 20.0869C24.3902 16.5696 23.4906 13.52 21.68 10.8162ZM13.4701 18.221C12.6799 18.221 12.0319 17.4833 12.0319 16.585C12.0319 15.6867 12.6661 14.9478 13.4701 14.9478C14.2741 14.9478 14.922 15.6854 14.9082 16.585C14.9095 17.4833 14.2741 18.221 13.4701 18.221ZM18.7848 18.221C17.9946 18.221 17.3466 17.4833 17.3466 16.585C17.3466 15.6867 17.9808 14.9478 18.7848 14.9478C19.5888 14.9478 20.2368 15.6854 20.223 16.585C20.223 17.4833 19.5888 18.221 18.7848 18.221Z"
                                    fill="white"/>
                                <defs>
                                    <linearGradient id="paint0_linear_72_7575" x1="16.1289" y1="0" x2="16.1289" y2="32"
                                                    gradientUnits="userSpaceOnUse">
                                        <stop stop-color="#524D4D"/>
                                        <stop offset="1" stop-color="#694344" stop-opacity="0.2"/>
                                    </linearGradient>
                                </defs>
                            </svg>
                        </a>
                    </div>

                    <!-- View Profile Link -->
                    <div class="px-6 py-4">
                        <a
                            href="#"
                            class="hover:underline font-mono text-sm text-rep_primary"
                        >View Profile</a
                        >
                    </div>

                    <!-- Follow Button -->
                    <div class="px-6 py-4">
                        <button
                            class="px-4 py-1 border rounded font-mono text-sm border-rep_primary hover:bg-rep_primary hover:text-white transition-colors"
                        >
                            Follow
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </rep-score-layout-full-menu>
</template>
