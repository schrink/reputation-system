<script setup>
import { ref, provide, computed, onMounted, watch } from 'vue';
import { Head, usePage, router } from '@inertiajs/vue3';
import RepScoreLayoutFullMenu from "@/Layouts/RepScoreLayoutFullMenu.vue";
import useCategoryColors from '@/Composables/useCategoryColors';
import backgroundImage from '../../../assets/rep-score/bg-lines.png';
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

// Get the 'category' query parameter from the URL, default to 'all' if not present
const urlParams = new URLSearchParams(window.location.search);
const selectedCategory = ref(urlParams.get('category') || 'all');

watch(selectedCategory, (newVal, oldVal) => {
    const params = new URLSearchParams(window.location.search);

    if (newVal === 'all') {
        params.delete('category');
    } else {
        params.set('category', newVal);
    }

    const newUrl = window.location.pathname + (params.toString() ? `?${params.toString()}` : '');

    router.visit(newUrl, {
        preserveScroll: true,
        preserveState: true,
    });
});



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
        <div class="flex justify-between items-center ml-1 mb-6 mt-[40px]">
            <h2 class="text-xl font-semibold mr-2">Leaderboard</h2>
        
            <!-- INSERT_YOUR_CODE -->
            <div class="flex items-center space-x-2 mb-2">
                <label for="category-filter" class="text-sm font-medium text-gray-300">Category</label>
                <select
                    id="category-filter"
                    class="bg-background_rep text-white rounded p-2 w-[105px]"
                    v-model="selectedCategory"
                    @change="onCategoryChange"
                >
                    <option value="all" :selected="selectedCategory === 'all'">All</option>
                    <option value="citizen" :selected="selectedCategory === 'citizen'">Citizen</option>
                    <option value="mason" :selected="selectedCategory === 'mason'">Mason</option>
                    <option value="sentinel" :selected="selectedCategory === 'sentinel'">Sentinel</option>
                </select>
            </div>
        </div>

        <!-- Leaderboard Table -->
        <div
            class="relative rounded-sm overflow-hidden pb-12"
            :style="{
                boxShadow: `0px -15px 20px -12px rgba(${reputationScoreCategory.color_rgb}, 0.49)`,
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
