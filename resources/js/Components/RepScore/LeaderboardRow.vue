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
</script>

<template>
    <div class="col-span-5 grid grid-cols-6 items-center text-white my-1 font-mono border-b border-[#524D4D] bg-[#1B1B1B]">
        <!-- Rank -->
        <div class="px-6 py-2 text-center">{{ index + 1 }}</div>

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
                  class="hover:underline font-mono text-sm text-rep_primary">
                View Profile
            </Link>
        </div>

        <!-- Follow Button -->
        <div class="px-6 py-0 text-center">
            <FollowButton v-if="loggedInUserId !== user.id" :userId="user.id" :initialIsFollowed="user.isFollowed" />
        </div>
    </div>
</template>
