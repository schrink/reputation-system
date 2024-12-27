<script setup>
import { computed } from 'vue';
import { Link } from '@inertiajs/vue3';
import Avatar from "@/Components/RepScore/Avatar.vue";
import FollowButton from "@/Components/RepScore/FollowButton.vue";

const props = defineProps({
    user: Object, // User data for the row
    index: Number, // User's rank in the leaderboard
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
    const category = props.repScoreCategories[props.user.preferredRole - 1];
    return category ? category.color : "#1B1B1B"; // Default to dark background if no color
});

// Check if the current user is the logged-in user
const isLoggedInUser = computed(() => props.loggedInUserId === props.user.id);
</script>

<template>
    <div
        class="col-span-5 grid grid-cols-6 items-center my-1 font-mono border-b border-[#524D4D]"
        :class="{'text-black': isLoggedInUser}"
        :style="{
            backgroundColor: isLoggedInUser ? backgroundColor : '#1B1B1B', // Default dark background
        }"
    >
        <!-- Rank -->
        <div class="px-6 py-2 text-center">{{ user.rank }}</div>

        <!-- Username with Avatar -->
        <div class="px-6 py-2 flex items-center space-x-4">
            <Avatar :size="40" :categoryId="user.preferredRole" />
            <span>{{ user.afns }}</span>
        </div>

        <!-- Role -->
        <div class="px-6 py-2 text-center">{{ roleName }}</div>

        <!-- Score -->
        <div class="px-6 py-2 text-center">{{ user.totalScore.toFixed(1) }}</div>

        <!-- View Profile Link -->
        <div class="px-6 py-2 text-center">
            <Link :href="loggedInUserId === user.id ? '/profile' : `/profile/${user.afns}`"
                  class="hover:underline font-mono text-sm"  :class=" isLoggedInUser ? 'text-black' : 'text-rep_primary'">
                View Profile
            </Link>
        </div>

        <!-- Follow Button -->
        <div class="px-6 py-0 text-center">
            <FollowButton v-if="loggedInUserId !== user.id" :userId="user.id" :initialIsFollowed="user.isFollowed" />
        </div>
    </div>
</template>
