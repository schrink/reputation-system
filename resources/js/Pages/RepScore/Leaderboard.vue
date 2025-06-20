<script setup>
import { ref, provide, computed, onMounted } from 'vue';
import { Head, usePage, router } from '@inertiajs/vue3';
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

// Lazy loading
const isLoaded = ref(false);

const loadLeaderboardData = () => {
    if (isLoaded.value) return;
    
    isLoaded.value = true;
    router.reload({ 
        only: ['topUsers', 'middleUsers', 'lastUsers', 'hasMoreBeforeMiddle', 'hasMoreAfterMiddle']
    });
};

onMounted(() => {
    // Load data immediately if not already loaded
    if (topUsers.value.length === 0) {
        loadLeaderboardData();
    }
});
</script>

<template>
    <rep-score-layout-full-menu>
        <Head>
            <title>Reputation Score</title>
        </Head>

        <!-- Leaderboard Header -->
        <div class="flex justify-start items-end ml-1 mb-6">
            <h2 class="mt-[40px] text-xl font-semibold mr-2">Leaderboard</h2>
            <!-- <svg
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
            </svg> -->
        </div>

        <!-- Leaderboard Table -->
        <div
            class="relative rounded-sm overflow-hidden pb-12"
            :style="{
                boxShadow: `0 -24px 54px -16px rgba(${reputationScoreCategory.color_rgb}, 0.49)`,
                borderColor: reputationScoreCategory.color,
            }"
        >
            <!-- Table Grid Container -->
            <div class="grid grid-cols-12">
                <!-- Table Header Row -->
                <div
                    class="col-span-12 grid grid-cols-12 pt-3 pb-1 text-xs uppercase font-medium text-white bg-[rgba(27,27,27,0.2)] font-mono border-b border-[#524D4D]"
                >
                    <div class="col-span-2 lg:col-span-1 py-3 text-center">#</div>
                    <div class="col-span-8 py-3">Username</div>
                    <div class="col-span-2 lg:col-span-3 py-3 text-center">Score</div>
                </div>

                <!-- Loading state -->
                <template v-if="topUsers.length === 0">
                    <div class="col-span-12 flex justify-center p-8">
                        <div class="animate-pulse text-gray-400">Loading leaderboard...</div>
                    </div>
                </template>

                <!-- Leaderboard data -->
                <template v-else>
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
                    <div v-if="hasMoreBeforeMiddle" class="col-span-12 text-center text-gray-400 dashed-indicator-container"><div class="dashed-indicator"></div></div>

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
                    <div v-if="hasMoreAfterMiddle" class="col-span-12 text-center text-gray-400 dashed-indicator-container"><div class="dashed-indicator"></div></div>

                    <!-- Last Users -->
                    <LeaderboardRow
                        v-for="(user, index) in lastUsers"
                        :key="user.id"
                        :user="user"
                        :index="index + topUsers.length + (middleUsers.length || 0)"
                        :loggedInUserId="loggedInUserId"
                        :repScoreCategories="repScoreCategories"
                    />
                </template>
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
    border-top: 1px dashed #A1B3A0; /* Creates the dashed effect */
    width: 100%; /* Makes it span the full width of the container */
}
</style>
