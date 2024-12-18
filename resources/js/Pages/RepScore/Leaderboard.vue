<script setup>
import { ref, provide, computed } from 'vue';
import { Head, usePage, Link } from '@inertiajs/vue3';
import RepScoreLayoutFullMenu from "@/Layouts/RepScoreLayoutFullMenu.vue";
import FollowButton from "@/Components/RepScore/FollowButton.vue";
import useCategoryColors from '@/Composables/useCategoryColors';
import backgroundImage from '../../../assets/rep-score/afns-bg.webp';
import Avatar from "@/Components/RepScore/Avatar.vue";

provide('backgroundImage', backgroundImage);

const page = usePage();
const users = computed(() => page.props.users);
const loggedInUserId = computed(() => page.props.auth.user.id);
const reputationScoreCategory = computed(() => page.props.repScoreCategories[page.props.auth.user.profile['preferredRole'] - 1]);
const repScoreCategories = ref(page.props.repScoreCategories);
const { getCategoryColors } = useCategoryColors();
</script>

<template>
    <rep-score-layout-full-menu>
        <Head>
            <title>Reputation Score</title>
        </Head>

        <!-- Leaderboard Header -->
        <div class="flex justify-start items-end ml-1 mb-6">
            <h2 class="mt-[130px] text-xl font-semibold mr-2">Leaderboard:</h2>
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

        <!-- Leaderboard Table -->
        <div
            class="relative rounded-lg overflow-hidden pb-12"
            :style="{
                boxShadow: `0 -24px 54px -16px rgba(${reputationScoreCategory.color_rgb}, 0.49)`,
                borderColor: reputationScoreCategory.color,
            }"
        >
            <!-- Table Grid Container -->
            <div class="grid" style="grid-template-columns: 35px 2.5fr 1fr 1fr 1fr;">
                <!-- Table Header Row -->
                <div
                    class="col-span-5 grid grid-cols-6 pt-3 pb-1 text-xs uppercase font-medium text-white bg-[rgba(27,27,27,0.2)] font-mono border-b border-[#524D4D]"
                >
                    <div class="px-6 py-3 text-center">#</div>
                    <div class="px-6 py-3 ml-12">Username</div>
                    <div class="px-6 py-3 text-center">Role</div>
                    <div class="px-6 py-3 text-center">Score</div>
                    <div class="px-6 py-3 text-center">Profile</div>
                </div>

                <!-- User Rows -->
                <div v-for="(user, index) in users" :key="user.id" class="col-span-5 grid grid-cols-6 items-center text-white my-1 font-mono border-b border-[#524D4D] bg-[#1B1B1B]">
                    <!-- Rank -->
                    <div class="px-6 py-2 text-center">{{ index + 1 }}</div>

                    <!-- Username with Avatar -->
                    <div class="px-6 py-2 flex items-center space-x-4">
                        <Avatar :size="40" :categoryId="user.preferredRole"/>
                        <span>{{ user.afns }}</span>
                    </div>

                    <!-- Role -->
                    <div class="px-6 py-2 text-center">{{ repScoreCategories[user.preferredRole - 1].name }}</div>

                    <!-- Score -->
                    <div class="px-6 py-2 text-center">{{ user.totalScore.toFixed(1) }}</div>

                    <!-- View Profile Link -->
                    <div class="px-6 py-2 text-center">
                        <Link :href="loggedInUserId === user.id ? '/profile' : `/profile/${user.afns}`"
                              class="hover:underline font-mono text-sm text-rep_primary">
                            View Profile
                        </Link>
                    </div>

                    <!-- Follow Button -->
                    <div class="px-6 py-0 text-center">
                        <FollowButton v-if="loggedInUserId !== user.id" :userId="user.id" :initialIsFollowed="user.isFollowed"/>
                    </div>
                </div>
            </div>
        </div>
    </rep-score-layout-full-menu>
</template>
