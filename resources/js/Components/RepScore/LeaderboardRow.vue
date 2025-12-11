<script setup>
import { computed, ref, onMounted } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import Avatar from "@/Components/RepScore/Avatar.vue";
// import FollowButton from "@/Components/RepScore/FollowButton.vue";
import useCategoryColors from '@/Composables/useCategoryColors';

const page = usePage()
const { getCategoryColors } = useCategoryColors();

const props = defineProps({
    user: Object, // User data for the row, including rank
    repScoreCategories: {
        type: Array,
        required: true, // Reputation score categories for rendering roles
    },
    selectedCategory: {
        type: String,
        default: 'all', // Selected category filter ('all', 'citizen', 'mason', 'sentinel')
    },
    isLoggedInUser: {
        type: Boolean,
        default: false, // Whether this row represents the logged-in user
    },
    shouldHidePoints: {
        type: Boolean,
        default: true, // Whether to hide points (show score instead)
    },
    shouldHideScore: {
        type: Boolean,
        default: false, // Whether to hide the score column
    },
    isTelegramView: {
        type: Boolean,
        default: false,
    },
});


/*
 * Determine the preferred category for styling the leaderboard row.
 *
 * - If `selectedCategory` is not 'all':
 *     Use the preferred role set in `props.user.preferredRole`
 *      - This is not necessarily the logged-in user's preferred role.
 *      - When filtering by category, the leaderboard controller may manually set this.
 *      - This is because the category scores/points being shown may differ from the logged-in user's preferred role.
 * - Otherwise:
 *     Use the logged-in user's preferred role
 *     (`page.props.auth.user.profile['preferredRole']`).
 */
const loggedInUserCategory = computed(()=>{
    const shouldOverride = props.selectedCategory !== 'all';
    const selectedCategory = shouldOverride ? props.repScoreCategories[props.user.preferredRole - 1] : page.props.repScoreCategories[page.props.auth.user.profile['preferredRole'] - 1 ]
    return selectedCategory;
})

// will either be avg (total) rep score or category rep score
const formattedScore = computed(() => {
    if (props.user.totalScore && typeof props.user.totalScore === 'number') {
        return props.user.totalScore.toFixed(1);
    } else if (props.user.categoryScore && typeof props.user.categoryScore === 'number') {
        return props.user.categoryScore.toFixed(1);
    }
    return '1.0'; // Or 'N/A' or some other placeholder. Set to 1.0 since it's the starting point for the score.
});

// Hover state for background color transition on row
const hover = ref(false);

// Simple number formatter with thousands separators
function formatNumber(value) {
    const num = typeof value === 'number' ? value : Number(value || 0);
    if (Number.isNaN(num)) return '0';
    return num.toLocaleString('en-US');
}

</script>

<template>
    <Link :href="isLoggedInUser ? '/profile' : `/profile/${user.afns}`"
            class="leaderboard-row-container inline-block w-full col-span-12 grid grid-cols-12 items-center my-1 font-mono border-b border-[#524D4D] transition-colors duration-150 ease-in-out"
            :class="{'text-black': isLoggedInUser}"
            :style="{
                backgroundColor: hover === true
                    ? (isLoggedInUser ? loggedInUserCategory.color : '#2e2d2d')
                    : (isLoggedInUser ? loggedInUserCategory.color : '#1B1B1B'),
                filter: isLoggedInUser && hover === true ? 'brightness(1.08)' : '',
                transition: 'background-color 0.25s cubic-bezier(0.4,0,0.2,1), filter 0.25s cubic-bezier(0.4,0,0.2,1)'
            }"
            @mouseenter="hover = true"
            @mouseleave="hover = false"
        >
            <!-- Rank -->
            <div class="col-span-2 lg:col-span-1 text-center">{{ props.user.rank }}</div>

            <!-- Username with Avatar -->
            <div class="col-span-6 lg:col-span-7 py-2 flex items-center space-x-4 pr-3" 
                :class="(shouldHideScore || shouldHidePoints) && !isTelegramView ? 'col-span-8 lg:col-span-9' : ''">
                <!-- Avatar and Link have different props/styling/classes based on whether this component is showing the logged in user (isLoggedInUser) -->
                <Avatar 
                    :size="146" 
                    :override-size="40" 
                    :categoryId="isLoggedInUser ? loggedInUserCategory.id : user.preferredRole" 
                    :preferred-gender="user.preferredGender" 
                />
                <span
                    class="font-mono text-sm break-all"
                    :class="isLoggedInUser && 'text-black'"
                    :style="!isLoggedInUser && {color: getCategoryColors(user.preferredRole).color}" data-matomo-mask="true"> <!-- @todo can be replaced with background color-->
                    {{user.afns}}{{ user.afns.includes('-unreg') ? '' : '.apex' }}
                </span>
            </div>

            <!-- Raw TG points from MiniApp (Telegram view only) -->
            <div class="col-span-2 py-3 text-center whitespace-nowrap" :class="isTelegramView ? '' : 'hidden'">
                {{ formatNumber(user.tgPoints ?? 0) }}
            </div>

            <div class="col-span-2 py-3 text-center whitespace-nowrap" :class="shouldHidePoints ? 'hidden' : ''">
                {{ formatNumber(props.user.totalPoints) }}
            </div>

            <!-- Score -->
            <div class="col-span-2 py-2 text-center" :class="shouldHideScore ? 'hidden' : ''">{{ formattedScore }}</div>

            <!-- Follow Button -->
            <!-- <div class="col-span-4 md:col-span-2 py-0 text-center">
                <FollowButton v-if="loggedInUserId !== user.id" :userId="user.id" :initialIsFollowed="user.isFollowed" />
            </div> -->
    </Link>
</template>
