<script setup>
import { ref, computed, onMounted, watch } from 'vue';
import { Head, usePage, router } from '@inertiajs/vue3';
import RepScoreLayoutFullMenu from "@/Layouts/RepScoreLayoutFullMenu.vue";
import LeaderboardRow from "@/Components/RepScore/LeaderboardRow.vue";


const page = usePage();

// Loading state
const loadingLeaderboard = ref(false);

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

// Lazy loading
const isLoaded = ref(false);

const loadLeaderboardData = () => {
    if (isLoaded.value) return;
    
    isLoaded.value = true;
    router.reload({ 
        only: ['topUsers', 'middleUsers', 'lastUsers', 'hasMoreBeforeMiddle', 'hasMoreAfterMiddle']
    });
};

// Reactive refs for URL parameters
const currentUrl = ref(window.location.search);

// Get the query parameters from the URL. Set defaults if not present.
const selectedCategory = computed(() => {
    const urlParams = new URLSearchParams(currentUrl.value);
    return urlParams.get('category') || 'all';
});
const selectedView = computed(() => {
    const urlParams = new URLSearchParams(currentUrl.value);
    return urlParams.get('view') || 'total_score';
});
const isTelegramView = computed(() => selectedView.value === 'telegram');
const selectedMonth = computed(() => {
    const urlParams = new URLSearchParams(currentUrl.value);
    return urlParams.get('month') || 'all_time';
});

// Visibility rules:
// - Show Score when viewing total_score AND (month is all_time OR category is all)
// - Show Points when view is not total_score OR (month selected AND specific category selected)
const showScore = computed(() => {
    // Score visible only for: All + Total Score (+ implicit All Time)
    return selectedView.value === 'total_score' && selectedCategory.value === 'all';
});

const showPoints = computed(() => {
    // Points visible for all other combinations (including Telegram)
    return !(selectedView.value === 'total_score' && selectedCategory.value === 'all');
});

const shouldHidePoints = computed(() => !showPoints.value);
const shouldHideScore = computed(() => !showScore.value);

function buildUpdatedUrl(paramName, newValue, defaultValue) {
    const params = new URLSearchParams(currentUrl.value);
    if (newValue === defaultValue) {
        params.delete(paramName);
    } else {
        params.set(paramName, newValue);
    }
    return window.location.pathname + (params.toString() ? `?${params.toString()}` : '');
}

function debounceLoading(startTime, callback) {
    const minDelay = 500;
    const elapsed = Date.now() - startTime;
    const delay = Math.max(minDelay - elapsed, 0);
    setTimeout(callback, delay);
}

const updateUrlParameter = (paramName, newValue, defaultValue) => {
    loadingLeaderboard.value = true;
    const startTime = Date.now();
    const newUrl = buildUpdatedUrl(paramName, newValue, defaultValue);

    router.visit(newUrl, {
        preserveScroll: true,
        preserveState: true,
        onFinish: () => {
            debounceLoading(startTime, () => {
                loadingLeaderboard.value = false;
                currentUrl.value = window.location.search;
            });
        }
    });
};

const onCategoryChange = (e) => {
    // if changing category filter to "All", reset month filter
    if(e.target.value === 'all') {
        const params = new URLSearchParams(currentUrl.value);
        params.delete('category');
        params.delete('month');
        const newUrl = window.location.pathname + (params.toString() ? `?${params.toString()}` : '');
        loadingLeaderboard.value = true;
        const startTime = Date.now();
        router.visit(newUrl, {
            preserveScroll: true,
            preserveState: true,
            onFinish: () => {
                debounceLoading(startTime, () => {
                    loadingLeaderboard.value = false;
                    currentUrl.value = window.location.search;
                });
            }
        });
        return
    }

    updateUrlParameter('category', e.target.value, 'all');
};

const onViewChange = (e) => {
    // When switching to telegram, drop category and month from URL
    if (e.target.value === 'telegram') {
        const params = new URLSearchParams(currentUrl.value);
        params.set('view', 'telegram');
        params.delete('category');
        params.delete('month');
        const newUrl = window.location.pathname + (params.toString() ? `?${params.toString()}` : '');
        loadingLeaderboard.value = true;
        const startTime = Date.now();
        router.visit(newUrl, {
            preserveScroll: true,
            preserveState: true,
            onFinish: () => {
                debounceLoading(startTime, () => {
                    loadingLeaderboard.value = false;
                    currentUrl.value = window.location.search;
                });
            }
        });
        return;
    }
    updateUrlParameter('view', e.target.value, 'total_score');
};

const onMonthChange = (e) => {
    updateUrlParameter('month', e.target.value, 'all_time');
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
        <div class="flex justify-between items-center ml-1 mb-6 mt-[40px]">
            <h2 class="text-xl font-semibold mr-2">Leaderboard</h2>
        
            <div class="flex items-center justify-end w-full">
                <!-- Category filter dropdown for the leaderboard -->
                <div class="flex items-center space-x-2 mb-2" :class="selectedView === 'telegram' ? 'hidden' : ''">
                    <label for="category-filter" class="text-sm font-medium text-gray-300">Category</label>
                    <select
                        id="category-filter"
                        class="bg-background_rep text-white rounded p-2 w-[105px]"
                        @change="onCategoryChange"
                    >
                        <option value="all" :selected="selectedCategory === 'all'">All</option>
                        <option value="citizen" :selected="selectedCategory === 'citizen'">Citizen</option>
                        <option value="mason" :selected="selectedCategory === 'mason'">Mason</option>
                        <option value="sentinel" :selected="selectedCategory === 'sentinel'">Sentinel</option>
                    </select>
                </div>

                <!-- View type dropdown for the leaderboard -->
                <div class="flex items-center space-x-2 mb-2 ml-4">
                    <label for="view-filter" class="text-sm font-medium text-gray-300">View</label>
                    <select
                        id="view-filter"
                        class="bg-background_rep text-white rounded p-2 w-[140px]"
                        @change="onViewChange"
                    >
                        <option value="total_score" :selected="selectedView === 'total_score'">Total Score</option>
                        <option value="telegram" :selected="selectedView === 'telegram'">Telegram Points</option>
                    </select>
                </div>

                <!-- Month selector dropdown for the leaderboard -->
                <div class="flex items-center space-x-2 mb-2 ml-4" :class="(selectedView === 'telegram' || (selectedCategory === 'all' && selectedView === 'total_score')) ? 'hidden' : ''">                    
                    <select
                        id="month-filter"
                        class="bg-background_rep text-white rounded p-2 w-[140px]"
                        @change="onMonthChange"
                    >
                        <option value="all_time" :selected="selectedMonth === 'all_time'">All Time</option>
                        <option value="2025-09" :selected="selectedMonth === '2025-09'">September 2025</option>
                        <option value="2025-10" :selected="selectedMonth === '2025-10'">October 2025</option>
                        <option value="2025-11" :selected="selectedMonth === '2025-11'">November 2025</option>
                        <option value="2025-12" :selected="selectedMonth === '2025-12'">December 2025</option>
                    </select>
                </div>
            </div>
        </div>

        <!-- Leaderboard Table -->
        <div
            class="relative rounded-sm overflow-hidden pb-12 overflow-x-scroll"
            :style="{
                boxShadow: `0px -15px 20px -12px rgba(${reputationScoreCategory.color_rgb}, 0.49)`,
                borderColor: reputationScoreCategory.color,
            }"
        >
            <!-- Table Grid Container -->
            <div class="grid grid-cols-12 min-w-[400px]">
                <!-- Table Header Row -->
                <div
                    class="col-span-12 grid grid-cols-12 pt-3 pb-1 text-xs uppercase font-medium text-white bg-[rgba(27,27,27,0.2)] font-mono border-b border-[#524D4D]"
                >
                    <div class="col-span-2 lg:col-span-1 py-3 text-center">#</div>
                    <div class="col-span-6 lg:col-span-7 py-3" :class="(shouldHideScore || shouldHidePoints) && !isTelegramView ? 'col-span-8 lg:col-span-9' : ''">Username</div>
                    <div class="col-span-2 py-3 text-center whitespace-nowrap" :class="isTelegramView ? '' : 'hidden'">TG Points</div>
                    <div class="col-span-2 py-3 text-center whitespace-nowrap" :class="shouldHidePoints ? 'hidden' : ''">Points</div>
                    
                    <div class="col-span-2 py-3 text-center" :class="shouldHideScore ? 'hidden' : ''">
                        {{ selectedCategory === 'all' ? 'AVG score' : 'Category Score' }}
                    </div>
                </div>

                <!-- Loading state -->
                <template v-if="loadingLeaderboard === true">
                    <div class="col-span-12 flex justify-center p-8">
                        <div class="animate-pulse text-gray-400">Loading...</div>
                    </div>
                </template>
                
                <!-- No users available state -->
                <template v-else-if="topUsers.length === 0 && middleUsers.length === 0 && lastUsers.length === 0">
                    <div class="col-span-12 flex justify-center p-8">
                        <div class="text-gray-400">No results found</div>
                    </div>
                </template>

                <!-- Leaderboard data -->
                <template v-else>
                    <!-- Top Users -->
                    <LeaderboardRow
                        v-for="user in topUsers"
                        :key="user.id"
                        :user="user"
                        :repScoreCategories="repScoreCategories"
                        :selectedCategory="selectedCategory"
                        :isLoggedInUser="user.id === loggedInUserId"
                        :shouldHidePoints="shouldHidePoints"
                        :shouldHideScore="shouldHideScore"
                        :isTelegramView="isTelegramView"
                    />

                    
                    <!-- More Indicator Before Middle -->
                    <div v-if="hasMoreBeforeMiddle" class="col-span-12 text-center text-gray-400 dashed-indicator-container"><div class="dashed-indicator"></div></div>

                    <!-- Middle Users -->
                    <LeaderboardRow
                        v-for="user in middleUsers"
                        :key="user.id"
                        :user="user"
                        :repScoreCategories="repScoreCategories"
                        :selectedCategory="selectedCategory"
                        :isLoggedInUser="user.id === loggedInUserId"
                        :shouldHidePoints="shouldHidePoints"
                        :shouldHideScore="shouldHideScore"
                        :isTelegramView="isTelegramView"
                    />

                    <!-- More Indicator After Middle -->
                    <div v-if="hasMoreAfterMiddle" class="col-span-12 text-center text-gray-400 dashed-indicator-container"><div class="dashed-indicator"></div></div>

                    <!-- Last Users -->
                    <LeaderboardRow
                        v-for="user in lastUsers"
                        :key="user.id"
                        :user="user"
                        :repScoreCategories="repScoreCategories"
                        :selectedCategory="selectedCategory"
                        :isLoggedInUser="user.id === loggedInUserId"
                        :shouldHidePoints="shouldHidePoints"
                        :shouldHideScore="shouldHideScore"
                        :isTelegramView="isTelegramView"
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
