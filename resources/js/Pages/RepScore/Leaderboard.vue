<script setup>
import { ref, provide, computed } from 'vue';
import { Head, usePage } from '@inertiajs/vue3';
import RepScoreLayoutFullMenu from "@/Layouts/RepScoreLayoutFullMenu.vue";
import useCategoryColors from '@/Composables/useCategoryColors';
import backgroundImage from '../../../assets/rep-score/afns-bg.webp';
import LeaderboardRow from "@/Components/RepScore/LeaderboardRow.vue";

provide('backgroundImage', backgroundImage);

const page = usePage();

// Data from the backend
const topUsers = computed(() => page.props.topUsers);
const middleUsers = computed(() => page.props.middleUsers);
const lastUsers = computed(() => page.props.lastUsers);
const hasMoreBeforeMiddle = computed(() => page.props.hasMoreBeforeMiddle);
const hasMoreAfterMiddle = computed(() => page.props.hasMoreAfterMiddle);

// User-specific data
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
            <div class="grid grid-cols-12">
                <!-- Table Header Row -->
                <div
                    class="col-span-12 grid grid-cols-6 pt-3 pb-1 text-xs uppercase font-medium text-white bg-[rgba(27,27,27,0.2)] font-mono border-b border-[#524D4D]"
                >
                    <div class="px-6 py-3 col-span-1 text-center">#</div>
                    <div class="px-6 py-3 col-span-2 ml-12">Username</div>
                    <!-- <div class="px-6 py-3 col-span-2 text-center">Role</div> -->
                    <div class="px-6 py-3 col-span-1 text-center">Score</div>
                    <!-- <div class="px-6 py-3 col-span-2 text-center">Profile</div> -->
                </div>

                <!-- Top Users -->
                <LeaderboardRow
                    v-for="(user, index) in topUsers"
                    :key="user.id"
                    :user="user"
                    :index="index"
                    :loggedInUserId="loggedInUserId"
                    :repScoreCategories="repScoreCategories"
                />

                
                <!-- More Indicator Before Middle -->
                <div v-if="hasMoreBeforeMiddle" class="col-span-5 text-center text-gray-400 my-3 dashed-indicator-container"><div class="dashed-indicator"></div></div>

                <!-- Middle Users -->
                <LeaderboardRow
                    v-for="(user, index) in middleUsers"
                    :key="user.id"
                    :user="user"
                    :index="index + topUsers.length"
                    :loggedInUserId="loggedInUserId"
                    :repScoreCategories="repScoreCategories"
                />

                <!-- More Indicator After Middle -->
                <div v-if="hasMoreAfterMiddle" class="col-span-5 text-center text-gray-400 my-3 dashed-indicator-container"><div class="dashed-indicator"></div></div>

                <!-- Last Users -->
                <LeaderboardRow
                    v-for="(user, index) in lastUsers"
                    :key="user.id"
                    :user="user"
                    :index="index + topUsers.length + (middleUsers.length || 0)"
                    :loggedInUserId="loggedInUserId"
                    :repScoreCategories="repScoreCategories"
                />
            </div>
        </div>
    </rep-score-layout-full-menu>
</template>
<style scoped>
.dashed-indicator-container {
    display: flex;
    justify-content: center; /* Horizontally centers the content */
    align-items: center; /* Vertically centers the content */
    height: 50px; /* Adjust height as needed for your design */
}

.dashed-indicator {
    border-top: 2px dashed red; /* Creates the dashed effect */
    width: 100%; /* Makes it span the full width of the container */
}
</style>
