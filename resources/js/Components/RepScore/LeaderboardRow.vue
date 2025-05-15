<script setup>
import { computed } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import Avatar from "@/Components/RepScore/Avatar.vue";
import FollowButton from "@/Components/RepScore/FollowButton.vue";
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
const roleName = computed(() => {
    const category = props.repScoreCategories[props.user.preferredRole - 1];
    return category ? category.name : "Unknown";
});

// Computed property to get the background color for the user's role
const backgroundColor = computed(() => {
    const selectedCategory = page.props.repScoreCategories[page.props.auth.user.profile['preferredRole'] - 1 ]
    return selectedCategory.id === 1 ? '#F25041' : selectedCategory.color;
});


// Check if the current user is the logged-in user
const isLoggedInUser = computed(() => props.loggedInUserId === props.user.id);

const loggedInUserId = computed(()=>{
    const selectedCategory = page.props.repScoreCategories[page.props.auth.user.profile['preferredRole'] - 1 ]
    return selectedCategory.id;
})
</script>

<template>
    <div
        class="col-span-12 grid grid-cols-12 items-center my-1 font-mono border-b border-[#524D4D]"
        :class="{'text-black': isLoggedInUser}"
        :style="{
            // @todo - backgroundColor is not calculated correctly, always defaults to mason
            backgroundColor: isLoggedInUser ? backgroundColor : '#1B1B1B', // Default dark background
        }"
    >
        <!-- Rank -->
        <div class="col-span-2 lg:col-span-1 text-center">{{ props.user.rank }}</div>

        <!-- Username with Avatar -->
        <div class="col-span-8 py-2 flex items-center space-x-4 pr-3">
            <!-- @todo potentially something wrong with img as well-->
            <Avatar :size="40" :categoryId="isLoggedInUser ? loggedInUserId : user.preferredRole" />
            <Link :href="loggedInUserId === user.id ? '/profile' : `/profile/${user.afns}`"
                  class="hover:underline font-mono text-sm break-all"
                  :class="isLoggedInUser ? 'text-black' : ''"
                  :style="!isLoggedInUser && {color: getCategoryColors(user.preferredRole).color}"> <!-- @todo also seems to cause issues-->
                {{user.afns}}
            </Link>
        </div>

        <!-- Role -->
        <!-- <div class="py-2 text-center">{{ roleName }}</div> -->

        <!-- Score -->
        <div class="col-span-2 lg:col-span-3 py-2 text-center">{{ user.totalScore.toFixed(1) }}</div>

        <!-- Follow Button -->
        <!-- <div class="col-span-4 md:col-span-2 py-0 text-center">
            <FollowButton v-if="loggedInUserId !== user.id" :userId="user.id" :initialIsFollowed="user.isFollowed" />
        </div> -->
    </div>
</template>
