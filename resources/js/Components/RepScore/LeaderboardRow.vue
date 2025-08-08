<script setup>
import { computed } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import Avatar from "@/Components/RepScore/Avatar.vue";
// import FollowButton from "@/Components/RepScore/FollowButton.vue";
import useCategoryColors from '@/Composables/useCategoryColors';

const page = usePage()
const { getCategoryColors } = useCategoryColors();

const props = defineProps({
    user: Object, // User data for the row, including rank
    loggedInUserId: {
        type: Number,
        default: null, // ID of the logged-in user for comparison
    },
    repScoreCategories: {
        type: Array,
        required: true, // Reputation score categories for rendering roles
    },
});

// Computed property to get the user's role name based on the category
/* const roleName = computed(() => {
    const category = props.repScoreCategories[props.user.preferredRole - 1];
    return category ? category.name : "Unknown";
}); */

// Check if the value of user is the logged in user, or another user
const isLoggedInUser = computed(() => props.loggedInUserId === props.user.id);

// Get the preferredCategory for the logged in user. We do this for the object keys of 'id' and 'color'
const loggedInUserCategory = computed(()=>{
    const selectedCategory = page.props.repScoreCategories[page.props.auth.user.profile['preferredRole'] - 1 ]
    return selectedCategory;
})

const formattedScore = computed(() => {
    if (typeof props.user.totalScore === 'number') {
        return props.user.totalScore.toFixed(1);
    }
    return '0.0'; // Or 'N/A' or some other placeholder
});

</script>

<template>
    <div
        class="col-span-12 grid grid-cols-12 items-center my-1 font-mono border-b border-[#524D4D]"
        :class="{'text-black': isLoggedInUser}"
        :style="{
            // if logged in user, show the selected color
            backgroundColor: isLoggedInUser ? loggedInUserCategory.color : '#1B1B1B', // Default dark background
        }"
    >
        <!-- Rank -->
        <div class="col-span-2 lg:col-span-1 text-center">{{ props.user.rank }}</div>

        <!-- Username with Avatar -->
        <div class="col-span-8 py-2 flex items-center space-x-4 pr-3">
            <!-- Avatar and Link have different props/styling/classes based on whether this component is showing the logged in user (isLoggedInUser) -->
            <Avatar :size="146" :override-size="40" :categoryId="isLoggedInUser ? loggedInUserCategory.id : user.preferredRole" />
            <Link :href="isLoggedInUser ? '/profile' : `/profile/${user.afns}`"
                  class="hover:underline font-mono text-sm break-all"
                  :class="isLoggedInUser && 'text-black'"
                  :style="!isLoggedInUser && {color: getCategoryColors(user.preferredRole).color}" data-matomo-mask="true"> <!-- @todo can be replaced with background color-->
                {{user.afns}}{{ user.afns.includes('-unreg') ? '' : '.apex' }}
            </Link>
        </div>

        <!-- Role -->
        <!-- <div class="py-2 text-center">{{ roleName }}</div> -->

        <!-- Score -->
        <div class="col-span-2 lg:col-span-3 py-2 text-center">{{ formattedScore }}</div>

        <!-- Follow Button -->
        <!-- <div class="col-span-4 md:col-span-2 py-0 text-center">
            <FollowButton v-if="loggedInUserId !== user.id" :userId="user.id" :initialIsFollowed="user.isFollowed" />
        </div> -->
    </div>
</template>
