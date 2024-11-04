<script setup>
import {ref, provide, computed} from 'vue';
import {Head, usePage, Link} from '@inertiajs/vue3';
import RepScoreLayoutFullMenu from "@/Layouts/RepScoreLayoutFullMenu.vue";
import FollowButton from "@/Components/RepScore/FollowButton.vue";
import useCategoryColors from '@/Composables/useCategoryColors';

import backgroundImage from '../../../assets/rep-score/afns-bg.webp';
import Avatar from "@/Components/RepScore/Avatar.vue";

provide('backgroundImage', backgroundImage);

const page = usePage();
const users = computed(() => page.props.users);
const loggedInUserId = computed(() => page.props.auth.user.id); // Get the logged-in user's ID
const reputationScoreCategory = computed(() => page.props.repScoreCategories[page.props.auth.user.profile['preferredRole'] - 1]);
const repScoreCategories = ref(page.props.repScoreCategories);
const {getCategoryColors} = useCategoryColors();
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

            <div v-for="(user, index) in users" :key="user.id">
                <div
                    class="grid grid-cols-7 items-center text-white my-1 font-mono border border-[#524D4D] bg-[#1B1B1B] rounded-md"
                    style="grid-template-columns: 70px 2fr repeat(5, 1fr);"
                >
                    <!-- Rank -->
                    <div class="px-6 py-4">{{ index + 1 }}</div>

                    <!-- Username -->
                    <div class="px-6 py-4 flex items-center">
                        <Avatar :size="40" :categoryId="user.preferredRole"/>
                        <span class="ml-4">{{ user.afns }}</span>
                    </div>

                    <!-- Role -->
                    <div class="px-6 py-4">{{ repScoreCategories[user.preferredRole - 1].name }}</div>

                    <!-- Score -->
                    <div class="px-6 py-4">{{ user.totalScore.toFixed(1) }}</div>

                    <!-- Social Icons (Twitter and Discord) -->
                    <div class="px-6 py-4 flex space-x-2">
                        <div v-for="(account, index) in user.socialAccounts" :key="index">
                            <a v-if="account.provider === 'twitter'" href="#"
                               class="w-8 h-8 flex items-center justify-center bg-gray-700 rounded-full hover:bg-gray-600">
                                <svg width="32" height="32" viewBox="0 0 32 32" fill="none"
                                     xmlns="http://www.w3.org/2000/svg">
                                    <circle cx="16" cy="16" r="15.6141" fill="#222222"
                                            stroke="url(#paint0_linear_72_7642)" stroke-width="0.771739"/>
                                    <path fill-rule="evenodd" clip-rule="evenodd"
                                          d="M13.4935 10.1619H9.22266L14.2864 16.8155L9.54659 22.3972H11.7365L15.3215 18.1756L18.5047 22.3584H22.7756L17.5647 15.5113L17.5739 15.5231L22.0606 10.2396H19.8706L16.5387 14.1632L13.4935 10.1619ZM11.5801 11.3271H12.9097L20.4181 21.193H19.0886L11.5801 11.3271Z"
                                          fill="white"/>
                                    <defs>
                                        <linearGradient id="paint0_linear_72_7642" x1="16" y1="0" x2="16" y2="32"
                                                        gradientUnits="userSpaceOnUse">
                                            <stop stop-color="#524D4D"/>
                                            <stop offset="1" stop-color="#694344" stop-opacity="0.2"/>
                                        </linearGradient>
                                    </defs>
                                </svg>

                            </a>
                            <a v-if="account.provider === 'discord'" href="#"
                               class="w-8 h-8 flex items-center justify-center bg-gray-700 rounded-full hover:bg-gray-600">
                                <svg width="33" height="32" viewBox="0 0 33 32" fill="none"
                                     xmlns="http://www.w3.org/2000/svg">
                                    <circle cx="16.1289" cy="16" r="15.6141" fill="#222222"
                                            stroke="url(#paint0_linear_72_7645)" stroke-width="0.771739"/>
                                    <path
                                        d="M21.68 10.8162C20.6444 10.3317 19.5372 9.97955 18.3796 9.77905C18.2375 10.0361 18.0714 10.3818 17.9569 10.6568C16.7263 10.4717 15.5071 10.4717 14.2992 10.6568C14.1847 10.3818 14.0149 10.0361 13.8714 9.77905C12.7126 9.97955 11.6041 10.333 10.5686 10.8187C8.47994 13.9749 7.91374 17.0528 8.19684 20.0869C9.58214 21.1214 10.9247 21.7499 12.2445 22.1611C12.5704 21.7126 12.8611 21.2358 13.1115 20.7333C12.6346 20.5521 12.1779 20.3285 11.7463 20.0689C11.8608 19.9841 11.9728 19.8954 12.081 19.8042C14.7132 21.0353 17.5731 21.0353 20.1739 19.8042C20.2833 19.8954 20.3953 19.9841 20.5086 20.0689C20.0757 20.3298 19.6177 20.5534 19.1409 20.7346C19.3913 21.2358 19.6807 21.7139 20.0078 22.1624C21.3289 21.7511 22.6727 21.1227 24.058 20.0869C24.3902 16.5696 23.4906 13.52 21.68 10.8162ZM13.4701 18.221C12.6799 18.221 12.0319 17.4833 12.0319 16.585C12.0319 15.6867 12.6661 14.9478 13.4701 14.9478C14.2741 14.9478 14.922 15.6854 14.9082 16.585C14.9095 17.4833 14.2741 18.221 13.4701 18.221ZM18.7848 18.221C17.9946 18.221 17.3466 17.4833 17.3466 16.585C17.3466 15.6867 17.9808 14.9478 18.7848 14.9478C19.5888 14.9478 20.2368 15.6854 20.223 16.585C20.223 17.4833 19.5888 18.221 18.7848 18.221Z"
                                        fill="white"/>
                                    <defs>
                                        <linearGradient id="paint0_linear_72_7645" x1="16.1289" y1="0" x2="16.1289"
                                                        y2="32" gradientUnits="userSpaceOnUse">
                                            <stop stop-color="#524D4D"/>
                                            <stop offset="1" stop-color="#694344" stop-opacity="0.2"/>
                                        </linearGradient>
                                    </defs>
                                </svg>

                            </a>
                            <a v-if="account.provider === 'telegram'" href="#"
                               class="w-8 h-8 flex items-center justify-center bg-gray-700 rounded-full hover:bg-gray-600">
                                <svg width="32" height="32" viewBox="0 0 32 32" fill="none"
                                     xmlns="http://www.w3.org/2000/svg">
                                    <circle cx="16" cy="16" r="15.5" fill="#222222"
                                            stroke="url(#paint0_linear_676_2282)"/>
                                    <path fill-rule="evenodd" clip-rule="evenodd"
                                          d="M21.0113 10.0783C21.176 10.009 21.3563 9.98506 21.5335 10.0091C21.7106 10.0331 21.878 10.1041 22.0184 10.2148C22.1587 10.3254 22.2669 10.4717 22.3315 10.6384C22.3961 10.805 22.4149 10.9859 22.3859 11.1623L20.8739 20.3336C20.7273 21.2183 19.7566 21.7256 18.9453 21.285C18.2666 20.9163 17.2586 20.3483 16.3519 19.7556C15.8986 19.459 14.5099 18.509 14.6806 17.833C14.8273 17.255 17.1606 15.083 18.4939 13.7916C19.0173 13.2843 18.7786 12.9916 18.1606 13.4583C16.6259 14.617 14.1619 16.379 13.3473 16.875C12.6286 17.3123 12.2539 17.387 11.8059 17.3123C10.9886 17.1763 10.2306 16.9656 9.61193 16.709C8.77593 16.3623 8.81659 15.213 9.61126 14.8783L21.0113 10.0783Z"
                                          fill="white"/>
                                    <defs>
                                        <linearGradient id="paint0_linear_676_2282" x1="16" y1="0" x2="16" y2="32"
                                                        gradientUnits="userSpaceOnUse">
                                            <stop stop-color="#524D4D"/>
                                            <stop offset="1" stop-color="#694344" stop-opacity="0.2"/>
                                        </linearGradient>
                                    </defs>
                                </svg>


                            </a>

                            <a v-if="account.provider === 'linkedin'" href="#"
                               class="w-8 h-8 flex items-center justify-center bg-gray-700 rounded-full hover:bg-gray-600">
                                <svg width="32" height="32" viewBox="0 0 32 32" fill="none"
                                     xmlns="http://www.w3.org/2000/svg">
                                    <circle cx="16" cy="16" r="15.5" fill="#222222"
                                            stroke="url(#paint0_linear_887_3205)"/>
                                    <path
                                        d="M20.6667 10C21.0203 10 21.3594 10.1405 21.6095 10.3905C21.8595 10.6406 22 10.9797 22 11.3333V20.6667C22 21.0203 21.8595 21.3594 21.6095 21.6095C21.3594 21.8595 21.0203 22 20.6667 22H11.3333C10.9797 22 10.6406 21.8595 10.3905 21.6095C10.1405 21.3594 10 21.0203 10 20.6667V11.3333C10 10.9797 10.1405 10.6406 10.3905 10.3905C10.6406 10.1405 10.9797 10 11.3333 10H20.6667ZM20.3333 20.3333V16.8C20.3333 16.2236 20.1044 15.6708 19.6968 15.2632C19.2892 14.8556 18.7364 14.6267 18.16 14.6267C17.5933 14.6267 16.9333 14.9733 16.6133 15.4933V14.7533H14.7533V20.3333H16.6133V17.0467C16.6133 16.5333 17.0267 16.1133 17.54 16.1133C17.7875 16.1133 18.0249 16.2117 18.2 16.3867C18.375 16.5617 18.4733 16.7991 18.4733 17.0467V20.3333H20.3333ZM12.5867 13.7067C12.8837 13.7067 13.1686 13.5887 13.3786 13.3786C13.5887 13.1686 13.7067 12.8837 13.7067 12.5867C13.7067 11.9667 13.2067 11.46 12.5867 11.46C12.2879 11.46 12.0013 11.5787 11.79 11.79C11.5787 12.0013 11.46 12.2879 11.46 12.5867C11.46 13.2067 11.9667 13.7067 12.5867 13.7067ZM13.5133 20.3333V14.7533H11.6667V20.3333H13.5133Z"
                                        fill="white"/>
                                    <defs>
                                        <linearGradient id="paint0_linear_887_3205" x1="16" y1="0" x2="16" y2="32"
                                                        gradientUnits="userSpaceOnUse">
                                            <stop stop-color="#524D4D"/>
                                            <stop offset="1" stop-color="#694344" stop-opacity="0.2"/>
                                        </linearGradient>
                                    </defs>
                                </svg>


                            </a>
                        </div>
                    </div>

                    <!-- View Profile Link -->
                    <div class="px-6 py-4">
                        <Link
                            :href="loggedInUserId === user.id ? '/profile' : `/profile/${user.id}`"
                            class="hover:underline font-mono text-sm text-rep_primary"
                        >View Profile
                        </Link>
                    </div>

                    <div class="px-6 py-4">
                        <FollowButton v-if="loggedInUserId !== user.id" :userId="user.id"
                                      :initialIsFollowed="user.isFollowed"/>
                        <div v-else style="visibility: hidden;"
                             class="px-6 py-4 border rounded font-mono text-sm border-rep_primary">
                            <div class="px-4 py-1 ">Follow</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </rep-score-layout-full-menu>
</template>
